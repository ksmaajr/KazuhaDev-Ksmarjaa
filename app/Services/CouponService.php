<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\CouponRedemption;
use App\Models\LicenseProduct;
use App\Models\PurchaseOrder;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Coupon quota lifecycle.
 *
 * - reserve(): called atomically when a payment starts (gateway -> creating).
 *   Only production orders consume quota; sandbox never touches it. The coupon
 *   is revalidated against the current context before reserving.
 * - consume(): marks a reservation used only after verified settlement.
 * - release(): frees a reservation on cancel/failure/expiry.
 *
 * Apply/remove/discover never reserve quota.
 */
class CouponService
{
    public function reserve(PurchaseOrder $order): void
    {
        if (! $order->coupon_id || $order->gateway_mode === 'sandbox') {
            return;
        }
        $coupon = $order->coupon;
        if (! $coupon) {
            return;
        }
        $snapshot = $order->price_snapshot ?? [];
        $subtotal = (int) ($snapshot['subtotal_after_product_discount'] ?? $order->base_amount ?? $order->amount);
        $error = app(PricingService::class)->validateCoupon(
            $coupon,
            $order->currency ?: 'IDR',
            $subtotal,
            $order->purpose,
            $order->license_product_id,
            CarbonImmutable::now(),
            ! empty($snapshot['product_discount_rate'])
        );
        if ($error !== null) {
            throw ValidationException::withMessages(['coupon' => 'Kupon tidak lagi valid sebelum pembayaran: '.$error.' Silakan tinjau total tagihan sebelum melanjutkan.']);
        }

        $active = $coupon->redemptions()
            ->whereIn('status', ['reserved', 'used'])
            ->whereHas('order', fn ($q) => $q->where(fn ($q2) => $q2->whereNull('gateway_mode')->orWhere('gateway_mode', '!=', 'sandbox')))
            ->count();

        if ($coupon->max_uses_total !== null && $active >= $coupon->max_uses_total) {
            throw ValidationException::withMessages(['coupon' => 'Kupon sudah mencapai batas penggunaan.']);
        }

        CouponRedemption::firstOrCreate(
            ['coupon_id' => $coupon->id, 'order_id' => $order->id],
            ['status' => 'reserved', 'reserved_at' => now()]
        );
    }

    public function consume(PurchaseOrder $order): void
    {
        if (! $order->coupon_id) {
            return;
        }
        $redemption = CouponRedemption::where('order_id', $order->id)->where('coupon_id', $order->coupon_id)->where('status', 'reserved')->first();
        if (! $redemption) {
            return;
        }

        DB::transaction(function () use ($redemption, $order): void {
            $coupon = Coupon::whereKey($order->coupon_id)->lockForUpdate()->first();
            $redemption->update(['status' => 'used', 'used_at' => now()]);
            if ($coupon) {
                $coupon->increment('usage_count');
            }
        }, 3);
    }

    public function release(PurchaseOrder $order): void
    {
        CouponRedemption::where('order_id', $order->id)->where('status', 'reserved')
            ->update(['status' => 'released', 'released_at' => now()]);
    }
}
