<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\PasswordChangedNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;

class UserManagementController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $role = $request->query('role');
        $status = $request->query('status');

        $users = User::query()
            ->withCount(['bills', 'pools'])
            ->when($search !== '', function ($query) use ($search) {
                $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search).'%';
                $query->where(fn ($q) => $q->where('name', 'like', $like)->orWhere('email', 'like', $like)->orWhere('phone_number', 'like', $like));
            })
            ->when(in_array($role, ['1', '2'], true), fn ($q) => $q->where('roles', (int) $role))
            ->when($status === 'active', fn ($q) => $q->where('is_active', true))
            ->when($status === 'inactive', fn ($q) => $q->where('is_active', false))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'search' => $search,
            'role' => $role,
            'status' => $status,
            'totals' => [
                'all' => User::count(),
                'active' => User::where('is_active', true)->count(),
                'inactive' => User::where('is_active', false)->count(),
                'admins' => User::where('roles', User::ROLE_ADMIN)->count(),
            ],
        ]);
    }

    public function edit(User $user): View
    {
        $user->loadCount(['bills', 'pools', 'banks', 'qris']);

        return view('admin.users.edit', ['target' => $user]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone_number' => ['nullable', 'string', 'max:30'],
            'roles' => ['required', Rule::in([User::ROLE_ADMIN, User::ROLE_USER])],
        ], [
            'name.required' => 'Nama wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'email.unique' => 'Alamat email ini sudah dipakai pengguna lain.',
        ]);

        $newRole = (int) $validated['roles'];

        if ($newRole !== (int) $user->roles && $this->isSelf($request, $user)) {
            return back()->withInput()->with('error', 'Anda tidak dapat mengubah role akun Anda sendiri.');
        }

        $emailChanged = Str::lower($validated['email']) !== Str::lower($user->email);

        $user->fill([
            'name' => $validated['name'],
            'email' => Str::lower($validated['email']),
            'phone_number' => ($validated['phone_number'] ?? null) ?: null,
            'roles' => $newRole,
        ]);

        if ($emailChanged) {
            $user->email_verified_at = null;
        }

        $user->save();

        if ($emailChanged) {
            $user->sendEmailVerificationNotification();
        }

        $this->audit($request, 'update', $user);

        return back()->with('success', 'Data pengguna berhasil diperbarui.'.($emailChanged ? ' Email verifikasi dikirim ke alamat baru.' : ''));
    }

    public function toggleActive(Request $request, User $user): RedirectResponse
    {
        if ($this->isSelf($request, $user)) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        $user->forceFill(['is_active' => ! $user->is_active]);

        if (! $user->is_active) {
            $user->remember_token = Str::random(60);
        }

        $user->save();

        if (! $user->is_active) {
            $this->revokeSessions($user);
        }

        $this->audit($request, $user->is_active ? 'enable' : 'disable', $user);

        return back()->with('success', $user->is_active ? 'Akun berhasil diaktifkan kembali.' : 'Akun dinonaktifkan dan seluruh sesi login pengguna dikeluarkan.');
    }

    public function sendResetLink(Request $request, User $user): RedirectResponse
    {
        if (! $user->is_active) {
            return back()->with('error', 'Aktifkan akun terlebih dahulu sebelum mengirim tautan reset.');
        }

        $status = Password::sendResetLink(['email' => $user->email]);

        $this->audit($request, 'send_reset_link', $user);

        return $status === Password::RESET_LINK_SENT
            ? back()->with('success', 'Tautan atur ulang kata sandi dikirim ke '.$user->email.'.')
            : back()->with('error', 'Tautan belum dapat dikirim. Coba lagi beberapa saat.');
    }

    public function setPassword(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'password' => ['required', 'string', 'confirmed', PasswordRule::min(8)],
        ], [
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi minimal berisi 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $user->forceFill([
            'password' => $validated['password'],
            'remember_token' => Str::random(60),
        ])->save();

        if (! $this->isSelf($request, $user)) {
            $this->revokeSessions($user);
        }

        $user->notify(new PasswordChangedNotification($request->ip()));

        $this->audit($request, 'set_password', $user);

        return back()->with('success', 'Kata sandi diganti. Pengguna diberi tahu lewat email dan perangkat lain dikeluarkan.');
    }

    public function verifyEmail(Request $request, User $user): RedirectResponse
    {
        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
            $this->audit($request, 'verify_email', $user);
        }

        return back()->with('success', 'Email ditandai sudah terverifikasi.');
    }

    public function resendVerification(Request $request, User $user): RedirectResponse
    {
        if ($user->hasVerifiedEmail()) {
            return back()->with('error', 'Email pengguna sudah terverifikasi.');
        }

        $user->sendEmailVerificationNotification();
        $this->audit($request, 'resend_verification', $user);

        return back()->with('success', 'Email verifikasi dikirim ulang ke '.$user->email.'.');
    }

    private function isSelf(Request $request, User $user): bool
    {
        return $request->user()->is($user);
    }

    /**
     * Drop every stored session of the user (database session driver).
     */
    private function revokeSessions(User $user): void
    {
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
        }
    }

    private function audit(Request $request, string $action, User $target): void
    {
        Log::info('admin.user.'.$action, [
            'admin_id' => $request->user()->id,
            'target_id' => $target->id,
            'ip' => $request->ip(),
        ]);
    }
}
