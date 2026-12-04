<?php

namespace App\Support;

final class Money
{
    /**
     * Format a minor-unit amount for display.
     *
     * IDR is stored as whole rupiah (0 decimals, "." thousands separator).
     * USD is stored as integer cents and rendered with 2 decimals.
     */
    public static function format(int $amount, string $currency = 'IDR'): string
    {
        return match (strtoupper($currency)) {
            'USD' => '$'.number_format($amount / 100, 2, '.', ','),
            default => 'Rp '.number_format($amount, 0, ',', '.'),
        };
    }

    /**
     * Format a minor-unit amount WITHOUT a currency symbol (e.g. "100.000").
     */
    public static function amount(int $amount, string $currency = 'IDR'): string
    {
        return strtoupper($currency) === 'USD'
            ? number_format($amount / 100, 2, '.', ',')
            : number_format($amount, 0, ',', '.');
    }

    /**
     * Whether a product/price offers a given currency.
     */
    public static function minorUnit(string $currency): int
    {
        return strtoupper($currency) === 'USD' ? 100 : 1;
    }

    public static function defaultCurrency(): string
    {
        return 'IDR';
    }

    public static function supportedCurrencies(): array
    {
        return ['IDR', 'USD'];
    }
}
