<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'amount_cents', 'currency', 'method', 'reference', 'note', 'withdrawn_at'])]
class Withdrawal extends Model
{
    protected function casts(): array
    {
        return ['amount_cents' => 'integer', 'withdrawn_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getAmountAttribute(): string
    {
        return Money::format($this->amount_cents, $this->currency);
    }
}
