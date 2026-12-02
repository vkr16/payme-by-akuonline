<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserBank;
use App\Models\UserQris;
use Illuminate\Http\Request;

/**
 * Resolves the payout destination (QRIS + bank accounts) chosen by a host in a
 * create form, and optionally saves new ones to the host's profile.
 *
 * Returns plain arrays so any owner model (Bill, Pool, ...) can persist them.
 */
class PayoutSnapshotService
{
    public function __construct(private QrisService $qrisService) {}

    /**
     * Validation rules shared by every create form that uses this service.
     *
     * @return array<string, array<int, string>>
     */
    public static function rules(): array
    {
        return [
            'qris_choice' => ['required', 'string', 'in:saved,new,none'],
            'saved_qris_id' => ['nullable', 'integer'],
            'new_qris_payload' => ['nullable', 'string'],
            'new_qris_image' => ['nullable', 'image', 'max:10240'],
            'save_new_qris' => ['nullable', 'boolean'],
            'enable_bank' => ['nullable', 'boolean'],
            'selected_bank_ids' => ['nullable', 'array'],
            'selected_bank_ids.*' => ['integer'],
            'new_banks' => ['nullable', 'array'],
            'new_banks.*.bank_name' => ['nullable', 'string', 'max:100'],
            'new_banks.*.account_number' => ['nullable', 'string', 'max:100'],
            'new_banks.*.account_holder' => ['nullable', 'string', 'max:100'],
            'new_banks.*.save_to_profile' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array{qris: array<string, mixed>, banks: array<int, array<string, mixed>>}
     */
    public function resolve(Request $request, User $user, array $validated, string $qrisImageDir): array
    {
        return [
            'qris' => $this->resolveQris($request, $user, $validated, $qrisImageDir),
            'banks' => $this->resolveBanks($request, $user, $validated),
        ];
    }

    private function resolveQris(Request $request, User $user, array $validated, string $dir): array
    {
        $result = [
            'qris_payload' => null,
            'qris_merchant_name' => null,
            'qris_merchant_city' => null,
            'qris_image_path' => null,
        ];

        if ($validated['qris_choice'] === 'saved' && ! empty($validated['saved_qris_id'])) {
            $saved = $user->qris()->find($validated['saved_qris_id']);
            if ($saved) {
                return [
                    'qris_payload' => $saved->payload,
                    'qris_merchant_name' => $saved->merchant_name,
                    'qris_merchant_city' => $saved->merchant_city,
                    'qris_image_path' => $saved->image_path,
                ];
            }
        } elseif ($validated['qris_choice'] === 'new' && ! empty($validated['new_qris_payload'])) {
            $payload = trim($validated['new_qris_payload']);
            if ($this->qrisService->isValidQris($payload)) {
                $info = $this->qrisService->extractMerchantInfo($payload);
                $imagePath = $request->hasFile('new_qris_image')
                    ? $request->file('new_qris_image')->store($dir, 'public')
                    : null;

                if ($request->boolean('save_new_qris')) {
                    UserQris::create([
                        'user_id' => $user->id,
                        'merchant_name' => $info['merchant_name'],
                        'merchant_city' => $info['merchant_city'],
                        'payload' => $payload,
                        'image_path' => $imagePath,
                        'is_default' => ! $user->qris()->where('is_default', true)->exists(),
                    ]);
                }

                return [
                    'qris_payload' => $payload,
                    'qris_merchant_name' => $info['merchant_name'],
                    'qris_merchant_city' => $info['merchant_city'],
                    'qris_image_path' => $imagePath,
                ];
            }
        }

        return $result;
    }

    private function resolveBanks(Request $request, User $user, array $validated): array
    {
        $banks = [];

        if (! $request->boolean('enable_bank')) {
            return $banks;
        }

        if (! empty($validated['selected_bank_ids'])) {
            $selected = $user->banks()->whereIn('id', $validated['selected_bank_ids'])->orderByDesc('is_default')->get();
            foreach ($selected as $bank) {
                $banks[] = [
                    'bank_name' => $bank->bank_name,
                    'account_number' => $bank->account_number,
                    'account_holder' => $bank->account_holder,
                    'is_primary' => (bool) $bank->is_default,
                ];
            }
        }

        if (! empty($validated['new_banks'])) {
            $hasDefault = $user->banks()->where('is_default', true)->exists();

            foreach ($validated['new_banks'] as $new) {
                if (empty($new['bank_name']) || empty($new['account_number'])) {
                    continue;
                }
                $holder = ! empty($new['account_holder']) ? $new['account_holder'] : $user->name;

                $banks[] = [
                    'bank_name' => $new['bank_name'],
                    'account_number' => $new['account_number'],
                    'account_holder' => $holder,
                    'is_primary' => false,
                ];

                if (! empty($new['save_to_profile'])) {
                    UserBank::create([
                        'user_id' => $user->id,
                        'bank_name' => $new['bank_name'],
                        'account_number' => $new['account_number'],
                        'account_holder' => $holder,
                        'is_default' => ! $hasDefault,
                    ]);
                    $hasDefault = true;
                }
            }
        }

        return $banks;
    }
}
