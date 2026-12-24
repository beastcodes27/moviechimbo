<?php

namespace App\Support;

use App\Models\Order;
use App\Models\Withdrawal;

/** The store's money: everything collected from paid orders, and what is left after withdrawals. */
final class Balance
{
    public static function collectedCents(): int
    {
        return (int) Order::where('status', Order::PAID)->sum('total_cents');
    }

    public static function withdrawnCents(): int
    {
        return (int) Withdrawal::sum('amount_cents');
    }

    public static function availableCents(): int
    {
        return self::collectedCents() - self::withdrawnCents();
    }
}
