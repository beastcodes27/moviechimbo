<?php

namespace App\Support;

class Money
{
    /** Display symbol per ISO 4217 code. */
    private const SYMBOLS = ['TZS' => 'TSh', 'USD' => '$', 'EUR' => '€', 'GBP' => '£'];

    /** Currencies shown without a fractional part (amounts are still stored in minor units). */
    private const WHOLE_UNITS = ['TZS'];

    public static function format(int $cents, ?string $currency = null): string
    {
        $currency ??= config('shop.currency');
        $amount = number_format($cents / 100, self::decimals($currency));

        return isset(self::SYMBOLS[$currency]) ? self::SYMBOLS[$currency].' '.$amount : "{$currency} {$amount}";
    }

    /** Decimal places used for display and admin input. */
    public static function decimals(?string $currency = null): int
    {
        return in_array($currency ?? config('shop.currency'), self::WHOLE_UNITS, true) ? 0 : 2;
    }

    /** "12.99" -> 1299 */
    public static function toCents(string|float $amount): int
    {
        return (int) round(((float) $amount) * 100);
    }
}
