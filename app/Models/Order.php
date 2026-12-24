<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

#[Fillable(['user_id', 'reference', 'status', 'total_cents', 'currency', 'payment_gateway', 'gateway_order_id', 'payment_reference', 'paid_at'])]
class Order extends Model
{
    public const PENDING = 'pending';
    public const PAID = 'paid';
    public const FAILED = 'failed';

    protected function casts(): array
    {
        return ['paid_at' => 'datetime', 'total_cents' => 'integer'];
    }

    protected static function booted(): void
    {
        static::creating(function (Order $order) {
            $order->reference ??= 'MC-'.strtoupper(Str::random(10));
        });
    }

    public function getRouteKeyName(): string
    {
        return 'reference';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class)->chaperone();
    }

    public function getTotalAttribute(): string
    {
        return Money::format($this->total_cents, $this->currency);
    }

    public function isPending(): bool
    {
        return $this->status === self::PENDING;
    }

    /** Apply a gateway's answer (from checkout, a status check or a webhook). Paid orders never go back. */
    public function applyPaymentResult(\App\Payments\PaymentResult $result): void
    {
        if ($result->status === \App\Payments\PaymentResult::PAID) {
            $this->markPaid($result->reference);
        } elseif ($result->status === \App\Payments\PaymentResult::FAILED && $this->refresh()->isPending()) {
            $this->markFailed();
        }
    }

    public function isPaid(): bool
    {
        return $this->status === self::PAID;
    }

    /** Mark paid and add every movie to the buyer's library. Safe to call twice. */
    public function markPaid(?string $paymentReference = null): void
    {
        DB::transaction(function () use ($paymentReference) {
            $order = static::whereKey($this->id)->lockForUpdate()->first();
            if ($order->isPaid()) {
                return;
            }

            $order->update([
                'status' => self::PAID,
                'paid_at' => now(),
                'payment_reference' => $paymentReference,
            ]);

            foreach ($order->items()->whereNotNull('movie_id')->pluck('movie_id') as $movieId) {
                Purchase::firstOrCreate(
                    ['user_id' => $order->user_id, 'movie_id' => $movieId],
                    ['order_id' => $order->id],
                );
            }

            $this->setRawAttributes($order->getAttributes(), true);
        });
    }

    public function markFailed(): void
    {
        if (! $this->isPaid()) {
            $this->update(['status' => self::FAILED]);
        }
    }
}
