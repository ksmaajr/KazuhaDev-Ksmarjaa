<?php

namespace Tests\Feature;

use App\Models\Coupon;
use App\Models\Game;
use App\Models\LicenseProduct;
use App\Models\PurchaseOrder;
use App\Models\User;
use App\Services\CouponService;
use App\Services\PricingService;
use App\Services\PurchaseService;
use App\Support\DescriptionRenderer;
use App\Support\ProductAppearance;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PricingCouponTest extends TestCase
{
    use RefreshDatabase;

    private function game(): Game
    {
        return Game::where('code', 'rules-of-survival')->first() ?? Game::factory()->create(['code' => 'rules-of-survival']);
    }

    private function product(array $overrides = []): LicenseProduct
    {
        $game = $this->game();

        return LicenseProduct::factory()->create(array_merge(['price' => 100000, 'price_usd' => 1000, 'description_format' => 'plain', 'game_ids' => [$game->id]], $overrides));
    }

    private function snapshot(LicenseProduct $p): array
    {
        $rate = (int) ($p->discount_percent ?? 0);
        $disc = $rate ? (int) round($p->price * $rate / 100) : 0;
        $subtotal = $rate ? (int) round($p->price * (100 - $rate) / 100) : $p->price;

        return ['currency' => 'IDR', 'pricing_version' => 1, 'purpose' => 'purchase', 'product_id' => $p->id, 'base_amount' => $p->price, 'product_discount_rate' => $rate, 'product_discount_amount' => $disc, 'subtotal_after_product_discount' => $subtotal, 'coupon_code' => null, 'coupon_id' => null, 'coupon_discount_amount' => 0, 'total_discount_amount' => $disc, 'payable_amount' => $subtotal, 'description_format' => $p->description_format ?? 'plain', 'description' => $p->description];
    }

    private function order(LicenseProduct $p, array $attrs = []): PurchaseOrder
    {
        $snap = $this->snapshot($p);

        return PurchaseOrder::create(array_merge(['number' => 'KZ-TEST-'.uniqid(), 'idempotency_key' => uniqid(), 'license_product_id' => $p->id, 'member_name' => 'Tester', 'product_name' => $p->name, 'days' => $p->days, 'duration_seconds' => $p->duration_seconds ?? $p->days * 86400, 'amount' => $snap['payable_amount'], 'base_amount' => $snap['base_amount'], 'product_discount_percent' => $snap['product_discount_rate'], 'product_discount_amount' => $snap['product_discount_amount'], 'purpose' => 'purchase', 'currency' => 'IDR', 'status' => 'pending', 'payment_method' => 'manual', 'game_ids' => $p->game_ids, 'price_snapshot' => $snap], $attrs));
    }

    private function coupon(array $overrides = []): Coupon
    {
        return Coupon::create(array_merge(['code' => strtoupper(uniqid('CP')), 'type' => 'percent', 'value_percent' => 10, 'applies_to' => 'all', 'available_for' => 'both', 'is_active' => true], $overrides));
    }

    public function test_product_discount_uses_integer_math_and_reduces_payable(): void
    {
        $p = $this->product(['discount_percent' => 20]);
        $break = app(PricingService::class)->calculate($p, 'IDR');
        $this->assertSame(20, $break['product_discount_rate']);
        $this->assertSame(20000, $break['product_discount_amount']);
        $this->assertSame(80000, $break['subtotal_after_product_discount']);
        $this->assertSame(80000, $break['payable_amount']);
        $this->assertTrue($break['product_discount_active']);
    }

    public function test_no_product_discount_when_zero_or_outside_schedule(): void
    {
        $zero = $this->product(['discount_percent' => 0]);
        $this->assertSame(100000, app(PricingService::class)->calculate($zero, 'IDR')['payable_amount']);
        $future = $this->product(['discount_percent' => 25, 'discount_starts_at' => now()->addDay(), 'discount_ends_at' => now()->addDays(2)]);
        $this->assertSame(100000, app(PricingService::class)->calculate($future, 'IDR')['payable_amount']);
        $past = $this->product(['discount_percent' => 25, 'discount_starts_at' => now()->subDays(2), 'discount_ends_at' => now()->subDay()]);
        $this->assertSame(100000, app(PricingService::class)->calculate($past, 'IDR')['payable_amount']);
    }

    public function test_usd_percent_rounds_in_cents(): void
    {
        $p = $this->product(['price' => 50000, 'price_usd' => 1000, 'discount_percent' => 20]);
        $break = app(PricingService::class)->calculate($p, 'USD');
        $this->assertSame(1000, $break['base_amount']);
        $this->assertSame(200, $break['product_discount_amount']);
        $this->assertSame(800, $break['payable_amount']);
    }

    public function test_stacking_applies_coupon_on_remaining_subtotal(): void
    {
        $p = $this->product(['discount_percent' => 20]);
        $cp = $this->coupon(['stackable_with_product_discount' => true]);
        $break = app(PricingService::class)->calculate($p, 'IDR', $cp->code);
        // Rp100.000 -20% = Rp80.000; kupon 10% dari 80k = 8k; total 72k.
        $this->assertSame(80000, $break['subtotal_after_product_discount']);
        $this->assertSame(8000, $break['coupon_discount_amount']);
        $this->assertSame(28000, $break['total_discount_amount']);
        $this->assertSame(72000, $break['payable_amount']);
    }

    public function test_coupon_invalid_expired_wrong_currency_minimum_cap_product_and_stacking(): void
    {
        $p = $this->product();
        $this->assertNotNull(app(PricingService::class)->calculate($p, 'IDR', 'NOPE')['coupon_error']);

        $expired = $this->coupon(['starts_at' => now()->subDays(5), 'ends_at' => now()->subDay()]);
        $this->assertNotNull(app(PricingService::class)->calculate($p, 'IDR', $expired->code)['coupon_error']);

        $usdOnly = $this->coupon(['type' => 'fixed', 'value_usd' => 500, 'value_idr' => null]);
        $this->assertNotNull(app(PricingService::class)->calculate($p, 'IDR', $usdOnly->code)['coupon_error']);

        $min = $this->coupon(['min_purchase_idr' => 500000]);
        $this->assertNotNull(app(PricingService::class)->calculate($p, 'IDR', $min->code)['coupon_error']);

        $cap = $this->coupon(['value_percent' => 50, 'max_discount_idr' => 1000]);
        $break = app(PricingService::class)->calculate($p, 'IDR', $cap->code);
        $this->assertSame(1000, $break['coupon_discount_amount']);

        $scoped = $this->coupon(['applies_to' => 'product', 'product_ids' => [999999]]);
        $this->assertNotNull(app(PricingService::class)->calculate($p, 'IDR', $scoped->code)['coupon_error']);

        $notStackable = $this->coupon(['stackable_with_product_discount' => false]);
        $discounted = $this->product(['discount_percent' => 20]);
        $this->assertNotNull(app(PricingService::class)->calculate($discounted, 'IDR', $notStackable->code)['coupon_error']);
    }

    public function test_coupon_apply_and_remove_updates_order_snapshot_and_locks_after_gateway(): void
    {
        $p = $this->product();
        $cp = $this->coupon();
        $order = $this->order($p);
        $service = app(PurchaseService::class);

        $service->applyCoupon($order, $cp->code);
        $order->refresh();
        $this->assertSame($cp->id, $order->coupon_id);
        $this->assertSame(10000, $order->coupon_discount_amount);
        $this->assertSame(90000, $order->amount);

        $service->removeCoupon($order);
        $order->refresh();
        $this->assertNull($order->coupon_id);
        $this->assertSame(100000, $order->amount);

        // Lock once gateway starts.
        $order->forceFill(['gateway_status' => 'creating', 'gateway_payment_id' => 'P-1', 'gateway_payment_url' => 'https://x'])->save();
        $this->expectException(ValidationException::class);
        $service->applyCoupon($order, $cp->code);
    }

    public function test_legacy_order_without_snapshot_rejects_coupon(): void
    {
        $p = $this->product();
        $cp = $this->coupon();
        $legacy = PurchaseOrder::create(['number' => 'KZ-LEGACY', 'idempotency_key' => uniqid(), 'license_product_id' => $p->id, 'member_name' => 'Old', 'product_name' => $p->name, 'days' => $p->days, 'duration_seconds' => $p->days * 86400, 'game_ids' => $p->game_ids, 'amount' => $p->price, 'currency' => 'IDR', 'status' => 'pending', 'payment_method' => 'manual']);
        $this->expectException(ValidationException::class);
        app(PurchaseService::class)->applyCoupon($legacy, $cp->code);
    }

    public function test_coupon_quota_reserved_atomically_and_released_on_cancel(): void
    {
        $p = $this->product();
        $cp = $this->coupon(['max_uses_total' => 1]);
        $o1 = $this->order($p);
        $o2 = $this->order($p);
        $o2->forceFill(['gateway_mode' => 'production'])->save();
        $o1->forceFill(['gateway_mode' => 'production'])->save();

        $service = app(PurchaseService::class);
        $o1 = $service->applyCoupon($o1, $cp->code);
        $o2 = $service->applyCoupon($o2, $cp->code);

        $coupons = app(CouponService::class);
        $coupons->reserve($o1);
        $this->assertSame(1, $cp->redemptions()->whereIn('status', ['reserved'])->count());

        // Second concurrent reservation must fail quota.
        $this->expectException(ValidationException::class);
        $coupons->reserve($o2);
    }

    public function test_coupon_quota_released_on_cancel_allows_next_reservation(): void
    {
        $p = $this->product();
        $cp = $this->coupon(['max_uses_total' => 1]);
        $o1 = $this->order($p, ['gateway_mode' => 'production']);
        $o2 = $this->order($p, ['gateway_mode' => 'production']);
        $o1->forceFill(['coupon_id' => $cp->id, 'coupon_code' => $cp->code])->save();
        $o2->forceFill(['coupon_id' => $cp->id, 'coupon_code' => $cp->code])->save();

        $coupons = app(CouponService::class);
        $coupons->reserve($o1);
        $coupons->release($o1);
        $coupons->reserve($o2);
        $this->assertSame(1, $cp->redemptions()->where('status', 'reserved')->count());
        $this->assertSame(1, $cp->redemptions()->where('status', 'released')->count());
    }

    public function test_snapshot_immutability_after_product_and_coupon_edit(): void
    {
        $p = $this->product(['discount_percent' => 20]);
        $order = $this->order($p);
        // Admin edits product later.
        $p->update(['price' => 200000, 'discount_percent' => 50]);
        // Applying coupon must still use the snapshot baseline.
        $cp = $this->coupon(['stackable_with_product_discount' => true]);
        app(PurchaseService::class)->applyCoupon($order, $cp->code);
        $order->refresh();
        $this->assertSame(80000, $order->price_snapshot['subtotal_after_product_discount']);
        $this->assertSame(8000, $order->coupon_discount_amount);
        $this->assertSame(72000, $order->amount);
    }

    public function test_description_renderer_plain_legacy_and_markdown_sanitization(): void
    {
        $this->assertStringContainsString('<ul class="pkg__features">', DescriptionRenderer::toHtml('• A • B'));
        $this->assertStringContainsString('<p>', DescriptionRenderer::toHtml('Hello plain'));
        $md = DescriptionRenderer::toHtml("**bold** and *italic*\n- item1\n- item2\n\n### Sub\n\n---\n", 'markdown');
        $this->assertStringContainsString('<strong>bold</strong>', $md);
        $this->assertStringContainsString('<li>item1</li>', $md);
        $this->assertStringContainsString('<h4>Sub</h4>', $md);
        $this->assertStringNotContainsString('<script>', DescriptionRenderer::toHtml("# x\n\n<scr".'ipt>alert(1)</scr'.'ipt>', 'markdown'));
        $this->assertStringNotContainsString('<img', DescriptionRenderer::toHtml('![x](https://evil/x.png) [link](javascript:alert(1))', 'markdown'));
    }

    public function test_accent_color_normalization_allowlist(): void
    {
        $this->assertSame('cyan', ProductAppearance::normalize('CYAN'));
        $this->assertSame('#aabbcc', ProductAppearance::normalize('#AABBCC'));
        $this->assertTrue(ProductAppearance::isValid('#aabbcc'));
        $this->assertFalse(ProductAppearance::isValid('url(evil);background:red'));
        $this->assertSame('purple', ProductAppearance::normalize('not-a-color'));
    }

    public function test_admin_can_view_coupon_pages(): void
    {
        $this->coupon();
        $this->actingAs(User::factory()->create())->withoutVite()
            ->get(route('coupons.index'))->assertOk()->assertSee('Kupon')->assertSee($this->coupon(['code' => 'SUMMER30'])->code);
    }

    public function test_admin_can_create_coupon(): void
    {
        $this->actingAs(User::factory()->create())->post(route('coupons.store'), [
            'code' => 'halo10', 'type' => 'percent', 'value_percent' => 10,
            'applies_to' => 'all', 'available_for' => 'both', 'is_active' => '1',
        ])->assertRedirect(route('coupons.index'))->assertSessionHas('success');
        $this->assertDatabaseHas('coupons', ['code' => 'HALO10', 'value_percent' => 10]);
    }
}
