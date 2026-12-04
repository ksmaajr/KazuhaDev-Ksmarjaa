<?php

namespace App\Support;

use App\Models\LicenseProduct;
use App\Services\PricingService;
use Illuminate\Support\Str;

/**
 * Lightweight display model for a product card price in a given currency.
 * Reuses PricingService (single source of truth) — never recomputes browser-side.
 */
final class CatalogPrice
{
    /**
     * @return array{currency:string,available:bool,base:int,discount_rate:int,discount_amount:int,final:int,has_discount:bool}
     */
    public static function for(LicenseProduct $product, string $currency): array
    {
        $currency = Str::upper($currency);
        $base = app(PricingService::class)->baseAmount($product, $currency);

        if ($base === null || $base <= 0) {
            return ['currency' => $currency, 'available' => false, 'base' => 0, 'discount_rate' => 0, 'discount_amount' => 0, 'final' => 0, 'has_discount' => false];
        }

        $break = app(PricingService::class)->calculate($product, $currency, null, 'purchase');

        return [
            'currency' => $currency,
            'available' => true,
            'base' => $break['base_amount'],
            'discount_rate' => $break['product_discount_rate'],
            'discount_amount' => $break['product_discount_amount'],
            'final' => $break['payable_amount'],
            'has_discount' => $break['product_discount_active'],
        ];
    }
}
