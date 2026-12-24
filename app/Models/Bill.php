<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'user_id',
    'slug',
    'title',
    'qris_payload',
    'qris_merchant_name',
    'qris_merchant_city',
    'qris_image_path',
    'delivery_fee',
    'service_fee',
    'discount',
    'receipt_image_path',
    'receipt_image_paths',
    'status',
])]
class Bill extends Model
{
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'delivery_fee' => 'decimal:2',
            'service_fee' => 'decimal:2',
            'discount' => 'decimal:2',
            'receipt_image_paths' => 'array',
        ];
    }

    /**
     * Get the host user that owns this bill.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the line items for this bill.
     */
    public function items(): HasMany
    {
        return $this->hasMany(BillItem::class);
    }

    /**
     * Get the alternative bank accounts for this bill.
     */
    public function banks(): HasMany
    {
        return $this->hasMany(BillBank::class)->orderByDesc('is_primary')->orderBy('id');
    }

    /**
     * Get all payment claims on this bill.
     */
    public function claims(): HasMany
    {
        return $this->hasMany(BillClaim::class);
    }

    /**
     * Calculate items subtotal.
     */
    public function getItemsSubtotalAttribute(): float
    {
        return (float) round($this->items->sum(function ($item) {
            return round((float) $item->price * (int) $item->qty, 2);
        }), 2);
    }

    /**
     * Net extra fees (delivery + service - discount).
     */
    public function getNetExtraFeesAttribute(): float
    {
        return (float) round((float) $this->delivery_fee + (float) $this->service_fee - (float) $this->discount, 2);
    }

    /**
     * Calculate grand total of the bill.
     */
    public function getGrandTotalAttribute(): float
    {
        return (float) max(0, round($this->items_subtotal + $this->net_extra_fees, 2));
    }

    /**
     * Total principal amount of the bill confirmed paid by host (excluding tips/extra).
     */
    public function getTotalConfirmedPaidAttribute(): float
    {
        $resolveClaimBillAmount = function ($claim): float {
            if ((float) $claim->bill_amount > 0) {
                return (float) $claim->bill_amount;
            }

            $exact = (float) $claim->exact_payable;
            if ($exact > 0) {
                return (float) min($claim->amount, $exact);
            }

            return (float) $claim->amount;
        };

        if ($this->relationLoaded('claims')) {
            $confirmedSum = (float) $this->claims->where('status', 'confirmed')->sum($resolveClaimBillAmount);
        } else {
            $claims = $this->claims()->where('status', 'confirmed')->get();
            $confirmedSum = (float) $claims->sum($resolveClaimBillAmount);
        }

        $confirmedSum = (float) round($confirmedSum, 2);

        // Normalize penny allocation remainder when all items are fully confirmed
        $items = $this->relationLoaded('items') ? $this->items : $this->items()->get();
        $allItemsConfirmed = $items->isNotEmpty();
        foreach ($items as $item) {
            if ($item->confirmed_claimed_qty < $item->qty) {
                $allItemsConfirmed = false;
                break;
            }
        }

        if ($allItemsConfirmed) {
            $diff = abs($this->grand_total - $confirmedSum);
            if ($diff <= 0.05) {
                return (float) $this->grand_total;
            }
        }

        return $confirmedSum;
    }

    /**
     * Total tips/extra confirmed collected by host.
     */
    public function getTotalConfirmedTipsAttribute(): float
    {
        $resolveClaimTipAmount = function ($claim): float {
            if ((float) $claim->tip_amount > 0) {
                return (float) $claim->tip_amount;
            }

            return (float) $claim->surplus;
        };

        if ($this->relationLoaded('claims')) {
            return (float) round($this->claims->where('status', 'confirmed')->sum($resolveClaimTipAmount), 2);
        }

        $claims = $this->claims()->where('status', 'confirmed')->get();

        return (float) round($claims->sum($resolveClaimTipAmount), 2);
    }

    /**
     * Get human-formatted total confirmed tips with decimals only if applicable.
     */
    public function getFormattedTotalConfirmedTipsAttribute(): string
    {
        $val = (float) $this->total_confirmed_tips;
        if (floor($val) == $val) {
            return 'Rp '.number_format($val, 0, ',', '.');
        }

        $formatted = number_format($val, 2, ',', '.');
        $formatted = rtrim(rtrim($formatted, '0'), ',');

        return 'Rp '.$formatted;
    }

    /**
     * Total amount claimed (pending + confirmed).
     */
    public function getTotalClaimedAttribute(): float
    {
        return (float) $this->claims()->whereIn('status', ['confirmed', 'pending'])->sum('amount');
    }

    /**
     * Remaining unpaid amount based on confirmed payments.
     */
    public function getRemainingConfirmedAmountAttribute(): float
    {
        $remaining = (float) max(0, round($this->grand_total - $this->total_confirmed_paid, 2));

        $items = $this->relationLoaded('items') ? $this->items : $this->items()->get();
        $allItemsConfirmed = $items->isNotEmpty();
        foreach ($items as $item) {
            if ($item->confirmed_claimed_qty < $item->qty) {
                $allItemsConfirmed = false;
                break;
            }
        }

        if ($allItemsConfirmed) {
            $totalCollected = $this->relationLoaded('claims')
                ? (float) $this->claims->where('status', 'confirmed')->sum('amount')
                : (float) $this->claims()->where('status', 'confirmed')->sum('amount');

            if ($remaining <= 0.05 || $totalCollected >= $this->grand_total) {
                return 0.0;
            }
        }

        return (float) round($remaining, 2);
    }

    /**
     * Payment progress percentage based on confirmed payments.
     */
    public function getProgressPercentageAttribute(): float
    {
        if ($this->grand_total <= 0) {
            return 100.0;
        }

        return min(100.0, round(($this->total_confirmed_paid / $this->grand_total) * 100, 1));
    }

    /**
     * Check if entire bill is fully settled and verified by host.
     *
     * A bill is ONLY fully settled when:
     * 1. The bill has items ($items->isNotEmpty()).
     * 2. There is at least one confirmed payment (total_confirmed_paid > 0).
     * 3. Every single item in the bill has its required quantity fully confirmed (confirmed_claimed_qty >= qty).
     * 4. There are NO pending claims waiting for host confirmation.
     * 5. The remaining balance to be confirmed is 0 (remaining_confirmed_amount <= 0.05).
     */
    public function isFullySettled(): bool
    {
        $items = $this->relationLoaded('items') ? $this->items : $this->items()->get();
        if ($items->isEmpty()) {
            return false;
        }

        // Must have at least one confirmed payment
        if ($this->total_confirmed_paid <= 0) {
            return false;
        }

        // Every item must be fully confirmed
        foreach ($items as $item) {
            if ($item->confirmed_claimed_qty < $item->qty) {
                return false;
            }
        }

        // Must NOT have pending claims waiting for confirmation
        $hasPendingClaims = $this->relationLoaded('claims')
            ? $this->claims->where('status', 'pending')->count() > 0
            : $this->claims()->where('status', 'pending')->exists();

        if ($hasPendingClaims) {
            return false;
        }

        // Must have 0 remaining unpaid monetary balance (allowing <= 0.05 floating residue)
        if ($this->remaining_confirmed_amount > 0.05) {
            return false;
        }

        return true;
    }

    /**
     * Get summarized progress and confirmed payment status array.
     *
     * @return array{
     *     grand_total: float,
     *     grand_total_formatted: string,
     *     total_confirmed_paid: float,
     *     total_confirmed_paid_formatted: string,
     *     remaining_confirmed_amount: float,
     *     remaining_confirmed_amount_formatted: string,
     *     progress_percentage: float,
     *     is_fully_settled: bool,
     *     total_claims_count: int,
     *     pending_claims_count: int
     * }
     */
    public function getSummaryArray(): array
    {
        return [
            'grand_total' => (float) $this->grand_total,
            'grand_total_formatted' => 'Rp '.number_format($this->grand_total, 0, ',', '.'),
            'total_confirmed_paid' => (float) $this->total_confirmed_paid,
            'total_confirmed_paid_formatted' => 'Rp '.number_format($this->total_confirmed_paid, 0, ',', '.'),
            'total_confirmed_tips' => (float) $this->total_confirmed_tips,
            'total_confirmed_tips_formatted' => $this->formatted_total_confirmed_tips,
            'has_tips' => $this->total_confirmed_tips > 0,
            'remaining_confirmed_amount' => (float) $this->remaining_confirmed_amount,
            'remaining_confirmed_amount_formatted' => 'Rp '.number_format($this->remaining_confirmed_amount, 0, ',', '.'),
            'progress_percentage' => (float) $this->progress_percentage,
            'is_fully_settled' => (bool) $this->isFullySettled(),
            'total_claims_count' => (int) $this->claims()->count(),
            'pending_claims_count' => (int) $this->claims()->where('status', 'pending')->count(),
        ];
    }

    /**
     * Get all receipt image paths as an array.
     *
     * @return array<int, string>
     */
    public function getReceiptImagePaths(): array
    {
        if (! empty($this->receipt_image_paths) && is_array($this->receipt_image_paths)) {
            return array_values(array_filter($this->receipt_image_paths));
        }

        if (! empty($this->receipt_image_path)) {
            return [$this->receipt_image_path];
        }

        return [];
    }

    /**
     * Check if bill was created with receipt image(s).
     */
    public function hasReceiptImages(): bool
    {
        return count($this->getReceiptImagePaths()) > 0;
    }

    /**
     * Get public URLs for receipt images that actually exist on storage disk.
     *
     * @return array<int, string>
     */
    public function getReceiptImageUrls(): array
    {
        $urls = [];
        foreach ($this->getReceiptImagePaths() as $path) {
            if ($path && Storage::disk('public')->exists($path)) {
                // asset() follows the current request host/scheme, unlike the APP_URL-based disk url().
                $urls[] = asset('storage/'.ltrim($path, '/'));
            }
        }

        return $urls;
    }
}
