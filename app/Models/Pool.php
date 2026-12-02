<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'user_id', 'slug', 'title', 'description', 'mode', 'min_amount', 'fixed_amount',
    'target_amount', 'auto_close', 'deadline_at', 'qris_payload', 'qris_merchant_name',
    'qris_merchant_city', 'qris_image_path', 'status',
])]
class Pool extends Model
{
    use HasFactory;

    public const MODE_FREE = 'free';

    public const MODE_FIXED = 'fixed';

    /** Global lower/upper bound for any single contribution. */
    public const MIN_CONTRIBUTION = 1000;

    public const MAX_CONTRIBUTION = 100000000;

    protected function casts(): array
    {
        return [
            'min_amount' => 'decimal:2',
            'fixed_amount' => 'decimal:2',
            'target_amount' => 'decimal:2',
            'auto_close' => 'boolean',
            'deadline_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function banks(): HasMany
    {
        return $this->hasMany(PoolBank::class)->orderByDesc('is_primary')->orderBy('id');
    }

    public function contributions(): HasMany
    {
        return $this->hasMany(PoolContribution::class);
    }

    public function isFixed(): bool
    {
        return $this->mode === self::MODE_FIXED;
    }

    public function getConfirmedTotalAttribute(): float
    {
        return (float) $this->contributions->where('status', 'confirmed')->sum('amount');
    }

    public function getPendingTotalAttribute(): float
    {
        return (float) $this->contributions->where('status', 'pending')->sum('amount');
    }

    public function getProgressPercentageAttribute(): ?float
    {
        if (! $this->target_amount || (float) $this->target_amount <= 0) {
            return null;
        }

        return (float) min(100, round($this->confirmed_total / (float) $this->target_amount * 100, 1));
    }

    public function hasReachedTarget(): bool
    {
        return $this->target_amount && $this->confirmed_total >= (float) $this->target_amount;
    }

    public function isExpired(): bool
    {
        return $this->deadline_at !== null && $this->deadline_at->isPast();
    }

    public function isOpen(): bool
    {
        return $this->status === 'active' && ! $this->isExpired();
    }

    /**
     * Minimum acceptable contribution for the free mode.
     */
    public function effectiveMinimum(): float
    {
        return (float) max(self::MIN_CONTRIBUTION, (float) ($this->min_amount ?? 0));
    }

    /**
     * Validate a proposed amount against this pool's rules.
     * Returns the resolved amount, or an error message string.
     */
    public function resolveAmount(float|int|string|null $requested): float|string
    {
        if ($this->isFixed()) {
            return (float) $this->fixed_amount;
        }

        $amount = (float) round((float) $requested, 2);
        $min = $this->effectiveMinimum();

        if ($amount < $min) {
            return 'Nominal minimal Rp '.number_format($min, 0, ',', '.').'.';
        }

        if ($amount > self::MAX_CONTRIBUTION) {
            return 'Nominal maksimal Rp '.number_format(self::MAX_CONTRIBUTION, 0, ',', '.').'.';
        }

        return $amount;
    }
}
