<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable(['name', 'description', 'price_cents', 'duration_days', 'is_active'])]
class SubscriptionPackage extends Model
{
    protected function casts(): array
    {
        return [
            'price_cents' => 'integer',
            'duration_days' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function getPriceAttribute(): string
    {
        return Money::format($this->price_cents);
    }

    public function getDurationAttribute(): string
    {
        return match ($this->duration_days) {
            1 => '1 day',
            7 => '1 week',
            30 => '1 month',
            90 => '3 months',
            365 => '1 year',
            default => $this->duration_days.' '.Str::plural('day', $this->duration_days),
        };
    }
}
