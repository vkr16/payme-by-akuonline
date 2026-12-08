<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\EmailChangedNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ProfileController extends Controller
{
    public function updateName(Request $request): RedirectResponse
    {
        $validated = $request->validateWithBag('name', [
            'name' => ['required', 'string', 'max:255'],
        ], [
            'name.required' => 'Nama wajib diisi.',
            'name.max' => 'Nama maksimal 255 karakter.',
        ]);

        $request->user()->update(['name' => trim($validated['name'])]);

        return redirect()->route('account.show')->with('success', 'Nama berhasil diperbarui.');
    }

    public function updateEmail(Request $request): RedirectResponse
    {
        $user = $request->user();
        $key = 'change-email:'.$user->id;

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'current_password' => 'Terlalu banyak percobaan. Silakan coba lagi dalam '.RateLimiter::availableIn($key).' detik.',
            ])->errorBag('email');
        }

        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);

        $validated = $request->validateWithBag('email', [
            'email' => ['required', 'string', 'email', 'max:255'],
            'current_password' => ['required', 'string'],
        ], [
            'email.required' => 'Alamat email baru wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'email.max' => 'Alamat email maksimal 255 karakter.',
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
        ]);

        if (! Hash::check($validated['current_password'], $user->password)) {
            RateLimiter::hit($key, 300);

            throw ValidationException::withMessages([
                'current_password' => 'Kata sandi saat ini tidak sesuai.',
            ])->errorBag('email');
        }

        if (Str::lower($user->email) === $validated['email']) {
            throw ValidationException::withMessages([
                'email' => 'Email baru sama dengan email saat ini.',
            ])->errorBag('email');
        }

        $taken = User::whereRaw('LOWER(email) = ?', [$validated['email']])->where('id', '!=', $user->id)->exists();
        if ($taken) {
            throw ValidationException::withMessages([
                'email' => 'Alamat email ini sudah dipakai akun lain.',
            ])->errorBag('email');
        }

        RateLimiter::clear($key);

        $oldEmail = $user->email;

        DB::transaction(function () use ($user, $oldEmail, $validated) {
            $user->update(['email' => $validated['email'], 'email_verified_at' => null]);
            // Reset links issued for the old address must not stay usable.
            DB::table('password_reset_tokens')->where('email', $oldEmail)->delete();
        });

        // Tell the previous address, so an unauthorised change does not go unnoticed.
        Notification::route('mail', $oldEmail)->notify(new EmailChangedNotification($user->name, $validated['email'], $request->ip()));

        $user->sendEmailVerificationNotification();

        return redirect()->route('account.show')->with('success', 'Email diperbarui. Kami mengirim tautan verifikasi ke email baru.');
    }
}
