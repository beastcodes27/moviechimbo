<?php

namespace App\Support;

class Money
{
    public static function format(int $cents, ?string $currency = null): string
    {
        $currency ??= config('shop.currency');
        $symbols = ['USD' => '$', 'EUR' => '€', 'GBP' => '£'];
        $amount = number_format($cents / 100, 2);

        return isset($symbols[$currency]) ? $symbols[$currency].$amount : "{$currency} {$amount}";
    }

    /** "12.99" -> 1299 */
    public static function toCents(string|float $amount): int
    {
        return (int) round(((float) $amount) * 100);
    }
}
