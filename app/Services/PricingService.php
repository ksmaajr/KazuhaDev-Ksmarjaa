<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\LicenseProduct;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

/**
 * Single source of truth for order pricing.
 *
 * All amounts are integers in minor units (IDR rupiah, USD cents). Server-side
 * only; the browser never determines a price. Percentages are applied with
 * fixed precision against integer amounts (no float money math).
 *
 * Stacking (when the coupon allows it): base → product discount → coupon on the
 * remaining subtotal. Coupons are NOT stackable by default.
 */
class PricingService
{
    /**
     * Minimum payable amount per currency in minor units. Orders that would land
     * at or below this are rejected (free/zero orders are out of scope).
     */
    public const MIN_PAYABLE_IDR = 1;
    public const MIN_PAYABLE_USD = 1;

    /**
     * Product-level discount decomposition for a currency.
     *
     * @return array{rate:int,amount:int,subtotal:int}
     */
    public function productDiscount(LicenseProduct $product, string $currency, ?CarbonImmutable $at = null): array
    {
        $base = $this->baseAmount($product, $currency);
        if ($base === null) {
            return ['rate' => 0, 'amount' => 0, 'subtotal' => 0];
        }
        if (! $product->isDiscountActive($at)) {
            return ['rate' => 0, 'amount' => 0, 'subtotal' => $base];
        }
        $rate = (int) $product->discount_percent;
        $amount = $this->percentOf($base, $rate);
        $subtotal = $this->nonNegative($base - $amount);

        return ['rate' => $rate, 'amount' => $amount, 'subtotal' => $subtotal];
    }

    /**
     * Full price breakdown. Throws ValidationException-like structure? No — it
     * returns the breakdown plus an optional coupon error message.
     *
     * @return array{currency:string,base_amount:int,product_discount_rate:int,product_discount_amount:int,subtotal_after_product_discount:int,coupon_code:?string,coupon_discount_amount:int,total_discount_amount:int,payable_amount:int,product_discount_active:bool,coupon_error:?string,coupon_stackable:bool,coupon_id:?int}
     */
    public function calculate(LicenseProduct $product, string $currency, ?string $couponCode = null, string $purpose = 'purchase', ?CarbonImmutable $at = null): array
    {
        $currency = Str::upper($currency);
        $at ??= CarbonImmutable::now();
        $base = $this->baseAmount($product, $currency);

        $result = [
            'currency' => $currency,
            'base_amount' => $base ?? 0,
            'product_discount_rate' => 0,
            'product_discount_amount' => 0,
            'subtotal_after_product_discount' => $base ?? 0,
            'coupon_code' => null,
            'coupon_discount_amount' => 0,
            'total_discount_amount' => 0,
            'payable_amount' => $base ?? 0,
            'product_discount_active' => false,
            'coupon_error' => null,
            'coupon_stackable' => false,
            'coupon_id' => null,
        ];

        if ($base === null) {
            $result['coupon_error'] = 'Produk belum tersedia dalam mata uang '.$currency.'.';

            return $result;
        }

        $discount = $this->productDiscount($product, $currency, $at);
        $result['product_discount_rate'] = $discount['rate'];
        $result['product_discount_amount'] = $discount['amount'];
        $result['subtotal_after_product_discount'] = $discount['subtotal'];
        $result['product_discount_active'] = $discount['rate'] > 0;

        $subtotalAfterProduct = $discount['subtotal'];

        if ($couponCode !== null && trim($couponCode) !== '') {
            $coupon = Coupon::where('code', $this->normalizeCode($couponCode))->first();
            if (! $coupon) {
                $result['coupon_error'] = 'Kupon tidak ditemukan.';
            } elseif (! $coupon->is_active) {
                $result['coupon_error'] = 'Kupon tidak aktif.';
            } else {
                $couponValidation = $this->validateCoupon($coupon, $currency, $subtotalAfterProduct, $purpose, $product->id, $at, $result['product_discount_active']);
                if ($couponValidation !== null) {
                    $result['coupon_error'] = $couponValidation;
                } else {
                    $couponAmount = $this->couponDiscount($coupon, $currency, $subtotalAfterProduct);
                    $result['coupon_code'] = $coupon->code;
                    $result['coupon_id'] = $coupon->id;
                    $result['coupon_stackable'] = (bool) $coupon->stackable_with_product_discount;
                    $result['coupon_discount_amount'] = $couponAmount;
                }
            }
        }

        $totalDiscount = $this->nonNegative($result['product_discount_amount'] + $result['coupon_discount_amount']);
        $payable = $this->nonNegative($base - $totalDiscount);
        $result['total_discount_amount'] = $totalDiscount;
        $result['payable_amount'] = $payable;

        if ($payable < $this->minPayable($currency)) {
            $result['coupon_error'] = 'Hasil perhitungan di bawah minimum pembayaran yang diizinkan. Periksa kembali diskon atau kupon.';
        }

        return $result;
    }

    /**
     * Validate a coupon against context (no quota mutation here).
     */
    public function validateCoupon(Coupon $coupon, string $currency, int $subtotalAfterProduct, string $purpose, ?int $productId = null, ?CarbonImmutable $at = null, bool $productDiscountActive = false): ?string
    {
        $at ??= CarbonImmutable::now();
        if (! $coupon->is_active) {
            return 'Kupon tidak aktif.';
        }
        if ($coupon->starts_at && $coupon->starts_at->gt($at)) {
            return 'Kupon belum berlaku.';
        }
        if ($coupon->ends_at && $coupon->ends_at->lt($at)) {
            return 'Kupon sudah kedaluwarsa.';
        }
        if ($coupon->available_for !== 'both' && $coupon->available_for !== $purpose) {
            return 'Kupon tidak berlaku untuk jenis pembelian ini.';
        }
        if ($coupon->applies_to === 'product' && ! empty($coupon->product_ids) && ($productId === null || ! in_array($productId, $coupon->product_ids, true))) {
            return 'Kupon tidak berlaku untuk produk ini.';
        }
        if (! $this->couponHasValueFor($coupon, $currency)) {
            return 'Kupon tidak memiliki nilai untuk mata uang '.$currency.'.';
        }
        if ($coupon->stackable_with_product_discount !== true && $productDiscountActive) {
            return 'Kupon tidak dapat digabung dengan diskon produk.';
        }

        $min = $currency === 'USD' ? $coupon->min_purchase_usd : $coupon->min_purchase_idr;
        if ($min !== null && $subtotalAfterProduct < $min) {
            return 'Minimum pembelian untuk kupon ini belum terpenuhi.';
        }

        if ($coupon->max_uses_total !== null) {
            $active = $coupon->redemptions()->whereIn('status', ['reserved', 'used'])->count();
            if ($active >= $coupon->max_uses_total) {
                return 'Kupon sudah mencapai batas penggunaan.';
            }
        }

        return null;
    }

    public function couponDiscount(Coupon $coupon, string $currency, int $subtotalAfterProduct): int
    {
        if ($coupon->type === 'fixed') {
            $value = $currency === 'USD' ? $coupon->value_usd : $coupon->value_idr;

            return $this->nonNegative(min($value ?? 0, $subtotalAfterProduct));
        }

        $amount = $this->percentOf($subtotalAfterProduct, (int) $coupon->value_percent);
        $cap = $currency === 'USD' ? $coupon->max_discount_usd : $coupon->max_discount_idr;
        if ($cap !== null) {
            $amount = min($amount, $cap);
        }

        return $this->nonNegative(min($amount, $subtotalAfterProduct));
    }

    /**
     * Apply a coupon against an existing (snapshot) breakdown. The baseline
     * (base_amount, product discount, subtotal after product discount) comes
     * from the snapshot, so later product edits never alter a historical draft.
     */
    public function applyToSnapshot(array $break, ?string $couponCode = null): array
    {
        $currency = $break['currency'] ?? 'IDR';
        $base = (int) ($break['base_amount'] ?? 0);
        $productDisc = (int) ($break['product_discount_amount'] ?? 0);
        $subtotalAfter = (int) ($break['subtotal_after_product_discount'] ?? $base);
        $productActive = ! empty($break['product_discount_rate']);
        $purpose = $break['purpose'] ?? 'purchase';
        $productId = $break['product_id'] ?? null;

        $result = $break;
        $result['coupon_code'] = null;
        $result['coupon_id'] = null;
        $result['coupon_discount_amount'] = 0;
        $result['coupon_error'] = null;
        $result['coupon_stackable'] = false;

        if ($couponCode !== null && trim($couponCode) !== '') {
            $coupon = Coupon::where('code', $this->normalizeCode($couponCode))->first();
            if (! $coupon) {
                $result['coupon_error'] = 'Kupon tidak ditemukan.';
            } elseif (! $coupon->is_active) {
                $result['coupon_error'] = 'Kupon tidak aktif.';
            } else {
                $error = $this->validateCoupon($coupon, $currency, $subtotalAfter, $purpose, $productId, CarbonImmutable::now(), $productActive);
                if ($error !== null) {
                    $result['coupon_error'] = $error;
                } else {
                    $result['coupon_code'] = $coupon->code;
                    $result['coupon_id'] = $coupon->id;
                    $result['coupon_stackable'] = (bool) $coupon->stackable_with_product_discount;
                    $result['coupon_discount_amount'] = $this->couponDiscount($coupon, $currency, $subtotalAfter);
                }
            }
        }

        $totalDiscount = $this->nonNegative($productDisc + $result['coupon_discount_amount']);
        $result['total_discount_amount'] = $totalDiscount;
        $result['payable_amount'] = $this->nonNegative($base - $totalDiscount);

        if ($result['payable_amount'] < $this->minPayable($currency)) {
            $result['coupon_error'] = 'Hasil perhitungan di bawah minimum pembayaran yang diizinkan. Periksa kembali diskon atau kupon.';
        }

        return $result;
    }

    public function normalizeCode(string $code): string
    {
        return Str::upper(trim($code));
    }

    public function generateCode(int $length = 10): string
    {
        return Str::upper(Str::random($length));
    }

    public function baseAmount(LicenseProduct $product, string $currency): ?int
    {
        return match (Str::upper($currency)) {
            'USD' => $product->price_usd,
            default => $product->price,
        };
    }

    public function minPayable(string $currency): int
    {
        return $currency === 'USD' ? self::MIN_PAYABLE_USD : self::MIN_PAYABLE_IDR;
    }

    private function couponHasValueFor(Coupon $coupon, string $currency): bool
    {
        if ($coupon->type === 'fixed') {
            return $currency === 'USD' ? ($coupon->value_usd !== null && $coupon->value_usd > 0) : ($coupon->value_idr !== null && $coupon->value_idr > 0);
        }

        return $coupon->value_percent !== null && $coupon->value_percent > 0 && $coupon->value_percent < 100;
    }

    private function percentOf(int $amount, int $percent): int
    {
        if ($percent <= 0) {
            return 0;
        }

        // Half-away-from-zero on integer math.
        return (int) round($amount * $percent / 100);
    }

    private function nonNegative(int $value): int
    {
        return max(0, $value);
    }
}
