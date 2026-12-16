<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['pool_id', 'payer_name', 'real_name', 'amount', 'payment_method', 'is_anonymous', 'status', 'confirmed_at'])]
class PoolContribution extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'is_anonymous' => 'boolean',
            'confirmed_at' => 'datetime',
        ];
    }

    public function pool(): BelongsTo
    {
        return $this->belongsTo(Pool::class);
    }

    /**
     * Name for the host: the real name when known, otherwise the alias.
     */
    public function getHostNameAttribute(): string
    {
        return $this->real_name ?: $this->payer_name;
    }

    /**
     * Name shown to other participants: the alias (`payer_name`), masked when anonymous.
     */
    public function getPublicNameAttribute(): string
    {
        return $this->is_anonymous ? 'Anonim' : $this->payer_name;
    }
}
