<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['pool_id', 'bank_name', 'account_number', 'account_holder', 'is_primary'])]
class PoolBank extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return ['is_primary' => 'boolean'];
    }

    public function pool(): BelongsTo
    {
        return $this->belongsTo(Pool::class);
    }
}
