<?php

namespace App\Services;

use App\Models\FinancialTransaction;
use App\Models\Game;
use App\Models\LicenseEvent;
use App\Models\LicenseKey;
use App\Models\LicenseProduct;
use App\Models\PurchaseOrder;
use App\Support\PaymentSettings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PurchaseService
{
    public function order(LicenseKey $owner, int $productId, string $token, ?string $ip, bool $renewal = false, string $currency = 'IDR'): PurchaseOrder
    {
        return DB::transaction(function () use ($owner, $productId, $token, $ip, $renewal, $currency): PurchaseOrder {
            $locked = LicenseKey::whereKey($owner->id)->lockForUpdate()->firstOrFail();
            if ($locked->revoked_at) {
                throw ValidationException::withMessages(['order' => 'Key Anda sudah dicabut.']);
            }
            $existing = PurchaseOrder::where('idempotency_key', $token)->first();
            if ($existing) {
                abort_unless($existing->owner_license_id === $locked->id && $existing->purpose === ($renewal ? 'renewal' : 'purchase'), 403);

                return $existing;
            }
            if ($pending = PurchaseOrder::where('owner_license_id', $locked->id)->where('license_product_id', $productId)->where('purpose', $renewal ? 'renewal' : 'purchase')->where('status', 'pending')->lockForUpdate()->first()) {
                return $pending;
            }
            $product = LicenseProduct::whereKey($productId)->lockForUpdate()->firstOrFail();
            if (! $product->is_active) {
                throw ValidationException::withMessages(['product' => 'Paket tidak tersedia.']);
            }
            if ($renewal && ($product->is_lifetime || $locked->is_lifetime)) {
                throw ValidationException::withMessages(['product' => 'Paket Lifetime tidak memerlukan perpanjangan.']);
            }
            // Renewal purchases add time only; the existing game entitlements remain unchanged.
            $gameIds = $renewal ? $locked->games()->allRelatedIds()->all() : $product->game_ids;
            $pricing = $this->pricingFor($product, $currency, $renewal ? 'renewal' : 'purchase');
            if ((int) $pricing['base_amount'] < 1) {
                throw ValidationException::withMessages(['product' => 'Paket tidak tersedia dalam mata uang ini.']);
            }
            $order = PurchaseOrder::create(['number' => 'KZ-'.now()->format('ymd').'-'.strtoupper(Str::random(8)), 'idempotency_key' => $token, 'owner_license_id' => $locked->id, 'license_product_id' => $product->id, 'member_name' => $locked->member_name ?: $locked->label, 'product_name' => $product->name, 'days' => $product->days, 'duration_seconds' => $product->duration_seconds ?? $product->days * 86400, 'is_lifetime' => (bool) $product->is_lifetime, 'bonus_days' => $product->is_lifetime ? null : (int) $product->bonus_days, 'currency' => $currency, 'product_description' => $product->description, 'game_snapshot' => Game::whereIn('id', $gameIds)->get(['id', 'name', 'code'])->toArray(), 'game_ids' => $gameIds, 'amount' => $pricing['payable_amount'], 'base_amount' => $pricing['base_amount'], 'product_discount_percent' => $pricing['product_discount_rate'], 'product_discount_amount' => $pricing['product_discount_amount'], 'purpose' => $renewal ? 'renewal' : 'purchase', 'price_snapshot' => $pricing['snapshot']]);
            $order->update(['purpose' => $renewal ? 'renewal' : 'purchase', 'target_license_id' => $renewal ? $locked->id : null, 'target_key_hint' => $locked->key_hint]);
            LicenseEvent::create(['license_key_id' => $locked->id, 'action' => 'order_created', 'ip_address' => $ip, 'metadata' => ['order_number' => $order->number, 'amount' => $order->amount, 'mode' => PaymentSettings::mode()]]);

            return $order;
        }, 3);
    }

    public function guestOrder(array $buyer, int $productId, string $token, string $guestHash, ?string $ip, string $currency = 'IDR'): PurchaseOrder
    {
        return DB::transaction(function () use ($buyer, $productId, $token, $guestHash, $ip, $currency): PurchaseOrder {
            $product = LicenseProduct::whereKey($productId)->where('is_active', true)->lockForUpdate()->firstOrFail();
            if ($existing = PurchaseOrder::where('idempotency_key', $token)->first()) {
                abort_unless($existing->guest_token_hash && hash_equals($existing->guest_token_hash, $guestHash), 403);

                return $existing;
            }
            if ($pending = PurchaseOrder::where('guest_token_hash', $guestHash)->where('license_product_id', $productId)->where('status', 'pending')->lockForUpdate()->first()) {
                return $pending;
            }
            $pricing = $this->pricingFor($product, $currency, 'purchase');
            if ((int) $pricing['base_amount'] < 1) {
                throw ValidationException::withMessages(['product' => 'Paket tidak tersedia dalam mata uang ini.']);
            }
            $order = PurchaseOrder::create(['number' => 'KZ-'.now()->format('ymd').'-'.strtoupper(Str::random(8)), 'idempotency_key' => $token, 'owner_license_id' => null, 'guest_token_hash' => $guestHash, 'license_product_id' => $product->id, 'member_name' => $buyer['member_name'], 'customer_contact' => $buyer['customer_contact'], 'customer_email' => $buyer['customer_email'] ?? null, 'product_name' => $product->name, 'product_description' => $product->description, 'days' => $product->days, 'duration_seconds' => $product->duration_seconds ?? $product->days * 86400, 'is_lifetime' => (bool) $product->is_lifetime, 'bonus_days' => $product->is_lifetime ? null : (int) $product->bonus_days, 'currency' => $currency, 'game_ids' => $product->game_ids, 'game_snapshot' => Game::whereIn('id', $product->game_ids)->get(['id', 'name', 'code'])->toArray(), 'amount' => $pricing['payable_amount'], 'base_amount' => $pricing['base_amount'], 'product_discount_percent' => $pricing['product_discount_rate'], 'product_discount_amount' => $pricing['product_discount_amount'], 'purpose' => 'purchase', 'price_snapshot' => $pricing['snapshot']]);
            LicenseEvent::create(['action' => 'order_created', 'ip_address' => $ip, 'metadata' => ['order_number' => $order->number, 'amount' => $order->amount, 'mode' => PaymentSettings::mode()]]);

            return $order;
        }, 3);
    }

    public function settle(PurchaseOrder $order, ?int $actor, string $reference, ?string $ip, array $payment = []): PurchaseOrder
    {
        return DB::transaction(function () use ($order, $actor, $reference, $ip, $payment): PurchaseOrder {
            $locked = PurchaseOrder::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($locked->status === 'paid') {
                return $locked;
            }
            if ($locked->status !== 'pending') {
                throw ValidationException::withMessages(['order' => 'Pesanan ini tidak menunggu pembayaran.']);
            }
            if (FinancialTransaction::where('source', ! empty($payment['gateway_verified']) ? 'gateway' : 'manual')->where('external_reference', $reference)->exists()) {
                throw ValidationException::withMessages(['payment_reference' => 'Referensi pembayaran sudah dipakai.']);
            }
            if (($locked->gateway_payment_id || $locked->gateway_status) && empty($payment['gateway_verified'])) {
                throw ValidationException::withMessages(['payment_reference' => 'Lewati verifikasi manual: pembayaran ini menunggu webhook gateway terverifikasi.']);
            }
            if ($locked->purpose === 'renewal') {
                $license = $this->applyRenewal($locked, $actor, $ip, false);
            } else {
                $totalSeconds = ($locked->duration_seconds ?? $locked->days * 86400) + (int) $locked->bonus_days * 86400;
                $issueData = ['label' => $locked->product_name.' · '.$locked->number, 'member_name' => $locked->member_name, 'game_ids' => $locked->game_ids];
                if ($locked->is_lifetime) {
                    $issueData['is_lifetime'] = true;
                } else {
                    $issueData['hours'] = intdiv($totalSeconds, 3600);
                    $issueData['minutes'] = intdiv($totalSeconds % 3600, 60);
                }
                [$license] = app(LicenseService::class)->issue($issueData, $actor, $ip);
            }
            $paidAt = isset($payment['gateway_paid_at']) ? CarbonImmutable::parse($payment['gateway_paid_at'])->utc() : (isset($payment['paid_at']) ? CarbonImmutable::createFromFormat('Y-m-d\TH:i', $payment['paid_at'], 'Asia/Jakarta')->utc() : now());
            FinancialTransaction::create(['reference' => $locked->number, 'order_id' => $locked->id, 'created_by' => $actor, 'direction' => 'income', 'source' => ! empty($payment['gateway_verified']) ? 'gateway' : 'manual', 'external_reference' => $reference, 'amount' => $locked->amount, 'fee' => (int) ($payment['fee'] ?? 0), 'description' => ($locked->purpose === 'renewal' ? 'Perpanjangan ' : 'Pembelian ').$locked->product_name, 'paid_at' => $paidAt]);
            $locked->update(['status' => 'paid', 'paid_at' => $paidAt, 'payment_reference' => $reference, 'issued_license_id' => $license->id, 'payment_method' => $payment['payment_method'] ?? 'manual', 'payment_provider' => $payment['payment_provider'] ?? null, 'payer_name' => $payment['payer_name'] ?? null, 'payment_notes' => $payment['payment_notes'] ?? null, 'verified_by' => $actor, 'verified_at' => now()]);
            app(CouponService::class)->consume($locked);
            LicenseEvent::create(['license_key_id' => $locked->owner_license_id, 'user_id' => $actor, 'action' => 'order_paid', 'ip_address' => $ip, 'metadata' => ['order_number' => $locked->number, 'amount' => $locked->amount, 'payment_method' => $locked->payment_method, 'payment_reference' => $reference, 'mode' => $locked->gateway_mode ?? PaymentSettings::mode()]]);

            return $locked;
        }, 3);
    }

    private function pricingFor(LicenseProduct $product, string $currency, string $purpose): array
    {
        $break = app(PricingService::class)->calculate($product, $currency, null, $purpose);
        $break['snapshot'] = [
            'currency' => $currency,
            'pricing_version' => 1,
            'purpose' => $purpose,
            'product_id' => $product->id,
            'base_amount' => $break['base_amount'],
            'product_discount_rate' => $break['product_discount_rate'],
            'product_discount_amount' => $break['product_discount_amount'],
            'subtotal_after_product_discount' => $break['subtotal_after_product_discount'],
            'coupon_code' => null,
            'coupon_id' => null,
            'coupon_discount_amount' => 0,
            'total_discount_amount' => $break['total_discount_amount'],
            'payable_amount' => $break['payable_amount'],
            'description_format' => $product->description_format ?? 'plain',
            'description' => $product->description,
            'is_lifetime' => (bool) $product->is_lifetime,
            'bonus_days' => $product->is_lifetime ? null : (int) $product->bonus_days,
        ];

        return $break;
    }

    /**
     * Apply a coupon to an editable (pending, no gateway started) order.
     * Server-side revalidation only; quota is NOT consumed here.
     */
    public function applyCoupon(PurchaseOrder $order, string $code): PurchaseOrder
    {
        return DB::transaction(function () use ($order, $code): PurchaseOrder {
            $locked = PurchaseOrder::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if (! $locked->isPriceEditable()) {
                throw ValidationException::withMessages(['coupon' => 'Tagihan sudah terkunci karena pembayaran telah dimulai dan tidak dapat diubah lagi.']);
            }
            if (empty($locked->price_snapshot)) {
                throw ValidationException::withMessages(['coupon' => 'Order legacy tidak mendukung kupon.']);
            }
            $break = app(PricingService::class)->applyToSnapshot($locked->price_snapshot, $code);
            if (($break['coupon_error'] ?? null) !== null) {
                throw ValidationException::withMessages(['coupon_code' => $break['coupon_error']]);
            }
            $snapshot = $locked->price_snapshot;
            $snapshot['coupon_code'] = $break['coupon_code'];
            $snapshot['coupon_id'] = $break['coupon_id'];
            $snapshot['coupon_discount_amount'] = $break['coupon_discount_amount'];
            $snapshot['total_discount_amount'] = $break['total_discount_amount'];
            $snapshot['payable_amount'] = $break['payable_amount'];
            $snapshot['coupon_stackable'] = $break['coupon_stackable'];
            $snapshot['coupon_applied_at'] = now()->toIso8601String();
            $locked->update(['amount' => $break['payable_amount'], 'coupon_id' => $break['coupon_id'], 'coupon_code' => $break['coupon_code'], 'coupon_discount_amount' => $break['coupon_discount_amount'], 'price_snapshot' => $snapshot]);

            return $locked;
        }, 3);
    }

    /**
     * Remove the coupon from an editable order, restoring the pre-coupon amount.
     */
    public function removeCoupon(PurchaseOrder $order): PurchaseOrder
    {
        return DB::transaction(function () use ($order): PurchaseOrder {
            $locked = PurchaseOrder::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if (! $locked->isPriceEditable()) {
                throw ValidationException::withMessages(['coupon' => 'Tagihan sudah terkunci karena pembayaran telah dimulai dan tidak dapat diubah lagi.']);
            }
            $snapshot = $locked->price_snapshot ?? [];
            if (! empty($snapshot['coupon_code'])) {
                $snapshot['coupon_code'] = null;
                $snapshot['coupon_id'] = null;
                $snapshot['coupon_discount_amount'] = 0;
                $snapshot['total_discount_amount'] = (int) ($snapshot['product_discount_amount'] ?? 0);
                $snapshot['payable_amount'] = (int) ($snapshot['subtotal_after_product_discount'] ?? $locked->base_amount ?? $locked->amount);
                $snapshot['coupon_removed_at'] = now()->toIso8601String();
            }
            $locked->update(['amount' => (int) ($snapshot['payable_amount'] ?? $locked->amount), 'coupon_id' => null, 'coupon_code' => null, 'coupon_discount_amount' => null, 'price_snapshot' => $snapshot]);

            return $locked;
        }, 3);
    }

    // Called only inside a verified settlement transaction holding the order lock.
    public function applyRenewal(PurchaseOrder $order, ?int $actor, ?string $ip, bool $sandbox): LicenseKey
    {
        abort_unless($order->purpose === 'renewal' && $order->status === 'pending', 409);
        $license = LicenseKey::whereKey($order->target_license_id)->lockForUpdate()->firstOrFail();
        abort_unless($license->id === $order->owner_license_id, 409);
        abort_unless(! $order->is_lifetime && ! $license->is_lifetime, 409, 'Paket Lifetime tidak memerlukan perpanjangan.');
        $demo = PurchaseOrder::where('issued_license_id', $license->id)->where('gateway_mode', 'sandbox')->where('purpose', 'purchase')->where('status', 'paid')->exists();
        abort_unless($demo === $sandbox, 409, 'Renewal payment mode does not match license environment.');
        $seconds = ($order->duration_seconds ?? $order->days * 86400) + (int) $order->bonus_days * 86400;
        abort_unless($seconds > 0, 409, 'Invalid renewal duration.');
        app(LicenseService::class)->extendSeconds($license, $seconds, $actor, $ip);

        return $license->refresh();
    }

    public function deleteUnpaid(PurchaseOrder $order, ?int $actor, ?string $ip, ?CarbonImmutable $olderThan = null): bool
    {
        return DB::transaction(function () use ($order, $actor, $ip, $olderThan): bool {
            $locked = PurchaseOrder::whereKey($order->id)->lockForUpdate()->first();
            if (! $locked || ($olderThan && $locked->created_at->gt($olderThan))) {
                return false;
            }
            if (! $locked->canBeDeleted() || FinancialTransaction::where('order_id', $locked->id)->exists()) {
                if ($olderThan) {
                    return false;
                }
                throw ValidationException::withMessages(['order' => 'Invoice tidak dapat dihapus: pembayaran sudah diproses atau masih menunggu konfirmasi gateway.']);
            }
            app(CouponService::class)->release($locked);
            if ($olderThan === null) {
                LicenseEvent::create(['license_key_id' => $locked->owner_license_id, 'user_id' => $actor, 'action' => 'order_deleted', 'ip_address' => $ip, 'metadata' => ['order_number' => $locked->number]]);
            }
            $locked->delete();

            return true;
        }, 3);
    }

    public function cancel(PurchaseOrder $order, ?int $actor, ?string $ip, ?string $reason = null): void
    {
        DB::transaction(function () use ($order, $actor, $ip, $reason): void {
            $locked = PurchaseOrder::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($locked->status === 'cancelled') {
                return;
            }
            if ($locked->status !== 'pending') {
                throw ValidationException::withMessages(['order' => 'Pesanan lunas tidak dapat dibatalkan melalui menu ini.']);
            }
            if (! $locked->canBeCancelled()) {
                throw ValidationException::withMessages(['order' => 'Invoice gateway masih harus direkonsiliasi. Tunggu status pembayaran atau kedaluwarsa dari gateway.']);
            }
            $locked->update(['status' => 'cancelled', 'cancelled_at' => now(), 'cancelled_by' => $actor, 'cancellation_reason' => $reason]);
            app(CouponService::class)->release($locked);
            LicenseEvent::create(['license_key_id' => $locked->owner_license_id, 'user_id' => $actor, 'action' => 'order_cancelled', 'ip_address' => $ip, 'metadata' => ['order_number' => $locked->number]]);
        });
    }
}
