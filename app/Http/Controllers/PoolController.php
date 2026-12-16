<?php

namespace App\Http\Controllers;

use App\Models\Pool;
use App\Services\PayoutSnapshotService;
use App\Services\QrisService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PoolController extends Controller
{
    public function create(): View
    {
        $user = Auth::user();

        return view('pools.create', [
            'user' => $user,
            'savedQris' => $user->qris()->orderByDesc('is_default')->latest()->get(),
            'savedBanks' => $user->banks()->orderByDesc('is_default')->latest()->get(),
        ]);
    }

    public function store(Request $request, PayoutSnapshotService $payout): RedirectResponse
    {
        $user = Auth::user();
        $this->normalizeAmounts($request, ['min_amount', 'fixed_amount', 'target_amount']);

        $validated = $request->validate(array_merge(PayoutSnapshotService::rules(), [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'mode' => ['required', Rule::in([Pool::MODE_FREE, Pool::MODE_FIXED])],
            'fixed_amount' => ['required_if:mode,fixed', 'nullable', 'numeric', 'min:'.Pool::MIN_CONTRIBUTION, 'max:'.Pool::MAX_CONTRIBUTION],
            'min_amount' => ['nullable', 'numeric', 'min:'.Pool::MIN_CONTRIBUTION, 'max:'.Pool::MAX_CONTRIBUTION],
            'target_amount' => ['nullable', 'numeric', 'min:'.Pool::MIN_CONTRIBUTION],
            'auto_close' => ['nullable', 'boolean'],
            'deadline_at' => ['nullable', 'date', 'after:now'],
        ], [
            'title.required' => 'Judul kumpul dana wajib diisi.',
            'fixed_amount.required_if' => 'Nominal per orang wajib diisi untuk mode nominal tetap.',
            'deadline_at.after' => 'Batas waktu harus di masa depan.',
        ]));

        $isFixed = $validated['mode'] === Pool::MODE_FIXED;

        return DB::transaction(function () use ($request, $validated, $user, $payout, $isFixed) {
            $destination = $payout->resolve($request, $user, $validated, 'pools/qris');

            $slug = Str::lower(Str::random(10));
            while (Pool::where('slug', $slug)->exists()) {
                $slug = Str::lower(Str::random(10));
            }

            $pool = Pool::create(array_merge($destination['qris'], [
                'user_id' => $user->id,
                'slug' => $slug,
                'title' => $validated['title'],
                'description' => $validated['description'] ?? null,
                'mode' => $validated['mode'],
                'fixed_amount' => $isFixed ? $validated['fixed_amount'] : null,
                'min_amount' => ! $isFixed ? ($validated['min_amount'] ?? null) : null,
                'target_amount' => $validated['target_amount'] ?? null,
                'auto_close' => $request->boolean('auto_close', true),
                'deadline_at' => ! empty($validated['deadline_at']) ? Carbon::parse($validated['deadline_at']) : null,
                'status' => 'active',
            ]));

            foreach ($destination['banks'] as $bank) {
                $pool->banks()->create($bank);
            }

            return redirect()->route('pools.show', $pool->slug)
                ->with('success', 'Kumpul dana berhasil dibuat! Bagikan link ini ke teman-temanmu.');
        });
    }

    public function show(string $slug, QrisService $qrisService): View
    {
        $pool = Pool::with(['user', 'banks', 'contributions'])->where('slug', $slug)->firstOrFail();
        $isHost = Auth::check() && Auth::id() === $pool->user_id;

        return view('pools.show', [
            'pool' => $pool,
            'isHost' => $isHost,
            'developerQrisPayload' => $qrisService->getDeveloperQrisPayload(),
        ]);
    }

    /**
     * Participant submits a contribution ("Saya Sudah Bayar").
     */
    public function contribute(Request $request, string $slug, QrisService $qrisService): JsonResponse
    {
        $this->normalizeAmounts($request, ['amount']);

        $validated = $request->validate([
            'real_name' => ['required', 'string', 'min:2', 'max:100'],
            'payer_name' => ['nullable', 'string', 'max:100'],
            'amount' => ['nullable', 'numeric'],
            'payment_method' => ['nullable', 'string', 'in:qris,bank'],
            'is_anonymous' => ['nullable', 'boolean'],
        ], [
            'real_name.required' => 'Nama pembayar wajib diisi agar host dapat mengenali transfermu.',
            'real_name.min' => 'Nama pembayar minimal 2 karakter.',
        ]);

        $realName = trim($validated['real_name']);
        // Public alias: falls back to the real name when left empty.
        $alias = trim($validated['payer_name'] ?? '') ?: $realName;

        return DB::transaction(function () use ($slug, $validated, $request, $realName, $alias) {
            // Lock the pool row so concurrent submissions see consistent status.
            $pool = Pool::where('slug', $slug)->lockForUpdate()->firstOrFail();
            $pool->load('contributions');

            if (! $pool->isOpen()) {
                return $this->fail('Kumpul dana ini sudah ditutup.');
            }

            if ($pool->hasReachedTarget()) {
                return $this->fail('Target kumpul dana sudah tercapai.');
            }

            $amount = $pool->resolveAmount($validated['amount'] ?? null);
            if (is_string($amount)) {
                return $this->fail($amount);
            }

            $method = $validated['payment_method'] ?? 'qris';

            $contribution = $pool->contributions()->create([
                'payer_name' => $alias,
                'real_name' => $realName,
                'amount' => $amount,
                'payment_method' => $method,
                'is_anonymous' => $request->boolean('is_anonymous'),
                'status' => 'pending',
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Terima kasih! Pembayaranmu dicatat dan menunggu konfirmasi dari host.',
                'amount' => $amount,
                'contribution_id' => $contribution->id,
            ]);
        });
    }

    /**
     * Dynamic QRIS payload for a prospective amount (used before the payer confirms).
     */
    public function calculate(Request $request, string $slug, QrisService $qrisService): JsonResponse
    {
        $pool = Pool::where('slug', $slug)->firstOrFail();
        $this->normalizeAmounts($request, ['amount']);

        $amount = $pool->resolveAmount($request->input('amount'));
        if (is_string($amount)) {
            return $this->fail($amount);
        }

        $payload = '';
        if (! empty($pool->qris_payload)) {
            $payload = $qrisService->convertToDynamic($pool->qris_payload, $amount);
        }

        return response()->json([
            'success' => true,
            'total_payable' => $amount,
            'dynamic_qris_payload' => $payload,
        ]);
    }

    public function confirm(string $slug, int $contributionId): JsonResponse
    {
        $pool = $this->ownedPool($slug);
        $contribution = $pool->contributions()->findOrFail($contributionId);

        $contribution->update(['status' => 'confirmed', 'confirmed_at' => now()]);

        return $this->respondAfterReview($pool, 'Pembayaran dari '.$contribution->host_name.' dikonfirmasi.');
    }

    /**
     * Host revokes a confirmation: the contribution goes back to "pending".
     */
    public function unconfirm(string $slug, int $contributionId): JsonResponse
    {
        $pool = $this->ownedPool($slug);
        $pool->load('contributions');
        $contribution = $pool->contributions->where('status', 'confirmed')->firstWhere('id', $contributionId);
        abort_if($contribution === null, 404);

        // Remember if the pool was auto-closed by hitting its target, so it can reopen.
        $closedByTarget = $pool->status === 'closed' && $pool->auto_close && $pool->hasReachedTarget();

        $contribution->update(['status' => 'pending', 'confirmed_at' => null]);
        $pool->load('contributions');

        $message = 'Konfirmasi dari '.$contribution->host_name.' dibatalkan.';
        if ($closedByTarget && ! $pool->hasReachedTarget() && ! $pool->isExpired()) {
            $pool->update(['status' => 'active']);
            $message .= ' Kumpul dana dibuka kembali karena target belum tercapai.';
        }

        return $this->summaryResponse($pool, $message);
    }

    public function batchConfirm(Request $request, string $slug): JsonResponse
    {
        $pool = $this->ownedPool($slug);

        $ids = $request->validate([
            'contribution_ids' => ['required', 'array', 'min:1'],
            'contribution_ids.*' => ['integer'],
        ])['contribution_ids'];

        $count = $pool->contributions()
            ->whereIn('id', $ids)
            ->where('status', 'pending')
            ->update(['status' => 'confirmed', 'confirmed_at' => now()]);

        return $this->respondAfterReview($pool, "{$count} pembayaran dikonfirmasi.");
    }

    public function reject(string $slug, int $contributionId): JsonResponse
    {
        $pool = $this->ownedPool($slug);
        $contribution = $pool->contributions()->findOrFail($contributionId);
        $contribution->delete();

        return $this->respondAfterReview($pool, 'Klaim dari '.$contribution->host_name.' ditolak.');
    }

    public function close(Request $request, string $slug): RedirectResponse|JsonResponse
    {
        $pool = $this->ownedPool($slug);
        $pool->update(['status' => $pool->status === 'closed' ? 'active' : 'closed']);

        $message = $pool->status === 'closed' ? 'Kumpul dana ditutup.' : 'Kumpul dana dibuka kembali.';

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => $message, 'summary' => ['status' => $pool->status]]);
        }

        return back()->with('success', $message);
    }

    public function destroy(int $id): JsonResponse
    {
        $pool = Auth::user()->pools()->findOrFail($id);
        $pool->delete();

        return response()->json(['success' => true, 'message' => 'Kumpul dana berhasil dihapus.']);
    }

    /**
     * Strip thousand separators (e.g. "1.500.000") from amount fields before validation.
     *
     * @param  array<int, string>  $fields
     */
    private function normalizeAmounts(Request $request, array $fields): void
    {
        foreach ($fields as $field) {
            if ($request->filled($field) && is_string($request->input($field))) {
                $request->merge([$field => preg_replace('/\D/', '', $request->input($field))]);
            }
        }
    }

    private function ownedPool(string $slug): Pool
    {
        return Pool::where('slug', $slug)->where('user_id', Auth::id())->firstOrFail();
    }

    /**
     * Auto-close the pool when the target is met, then return the fresh summary.
     */
    private function respondAfterReview(Pool $pool, string $message): JsonResponse
    {
        $pool->load('contributions');

        if ($pool->status === 'active' && $pool->auto_close && $pool->hasReachedTarget()) {
            $pool->update(['status' => 'closed']);
            $message .= ' Target tercapai, kumpul dana ditutup otomatis.';
        }

        return $this->summaryResponse($pool, $message);
    }

    private function summaryResponse(Pool $pool, string $message): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'summary' => [
                'confirmed_total' => $pool->confirmed_total,
                'pending_total' => $pool->pending_total,
                'progress' => $pool->progress_percentage,
                'status' => $pool->status,
            ],
        ]);
    }

    private function fail(string $message): JsonResponse
    {
        return response()->json(['success' => false, 'message' => $message], 422);
    }
}
