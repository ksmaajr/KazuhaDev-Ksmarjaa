<?php

namespace Tests\Feature;

use App\Models\Game;
use App\Models\LicenseProduct;
use App\Models\PurchaseOrder;
use App\Models\User;
use App\Services\LicenseService;
use App\Services\PurchaseService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class LifetimeCurrencyTest extends TestCase
{
    use RefreshDatabase;

    private function game(): Game
    {
        return Game::factory()->create();
    }

    private function product(array $attrs = []): LicenseProduct
    {
        $game = $this->game();

        return LicenseProduct::factory()->create(array_merge([
            'name' => 'Premium 7 hari',
            'price' => 100000,
            'price_usd' => 1000,
            'days' => 7,
            'duration_seconds' => 604800,
            'is_lifetime' => false,
            'bonus_days' => null,
            'game_ids' => [$game->id],
            'is_active' => true,
        ], $attrs));
    }

    private function guestOrder(LicenseProduct $product, string $currency = 'IDR'): PurchaseOrder
    {
        return app(PurchaseService::class)->guestOrder(
            ['member_name' => 'Tester', 'customer_contact' => '0812', 'customer_email' => 'x@y.z'],
            $product->id,
            Str::uuid(),
            hash('sha256', 'secret'),
            '127.0.0.1',
            $currency
        );
    }

    private function payload(array $merge = []): array
    {
        $game = $this->game();

        return array_merge([
            'name' => 'Paket Tes',
            'description' => '',
            'description_format' => 'plain',
            'price' => 100000,
            'price_usd' => null,
            'discount_percent' => '',
            'discount_starts_at' => '',
            'discount_ends_at' => '',
            'accent_color' => '',
            'game_ids' => [$game->id],
            'duration_type' => 'limited',
            'days' => '7',
            'bonus_days' => '',
        ], $merge);
    }

    private function withGeo(string $country = 'US', string $peer = '1.2.3.4', bool $trusted = true): static
    {
        config(['geo.provider' => 'cloudflare', 'geo.country_header' => 'CF-IPCountry']);
        config(['geo.trusted_proxies' => $trusted ? [$peer] : []]);

        return $this->withServerVariables(['REMOTE_ADDR' => $peer])->withHeaders(['CF-IPCountry' => $country]);
    }

    public function test_admin_can_create_lifetime_product_via_form(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('products.store'), $this->payload(['duration_type' => 'lifetime', 'days' => '', 'bonus_days' => '']))
            ->assertRedirect(route('products.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('license_products', ['is_lifetime' => 1, 'days' => 0, 'duration_seconds' => 0]);
        $product = LicenseProduct::latest('id')->first();

        $this->assertTrue($product->isLifetime());
        $this->assertNull($product->bonus_days);
    }

    public function test_admin_can_create_limited_product_with_bonus(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('products.store'), $this->payload(['duration_type' => 'limited', 'days' => '7', 'bonus_days' => '3']))
            ->assertRedirect(route('products.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('license_products', ['is_lifetime' => 0, 'days' => 7, 'bonus_days' => 3, 'duration_seconds' => 604800]);
        $product = LicenseProduct::latest('id')->first();

        $this->assertSame(864000, $product->effectiveDurationSeconds());
    }

    public function test_lifetime_guest_order_stores_flags_and_snapshot(): void
    {
        $product = $this->product(['is_lifetime' => true, 'days' => 0, 'duration_seconds' => 0, 'bonus_days' => null]);
        $order = $this->guestOrder($product, 'IDR');

        $this->assertTrue($order->is_lifetime);
        $this->assertNull($order->bonus_days);
        $this->assertSame(100000, $order->amount);
        $this->assertSame('IDR', $order->currency);
        $this->assertTrue($order->price_snapshot['is_lifetime']);
    }

    public function test_guest_order_usd_uses_stored_usd_price(): void
    {
        $order = $this->guestOrder($this->product(['price_usd' => 1000]), 'USD');

        $this->assertSame('USD', $order->currency);
        $this->assertSame(1000, $order->amount);
        $this->assertSame('USD', $order->price_snapshot['currency']);
    }

    public function test_guest_order_usd_rejected_when_no_usd_price(): void
    {
        $this->expectException(ValidationException::class);
        $this->guestOrder($this->product(['price_usd' => null]), 'USD');
    }

    public function test_lifetime_key_issued_and_extend_blocked(): void
    {
        $game = $this->game();
        $actor = User::factory()->create();

        [$key] = app(LicenseService::class)->issue([
            'label' => 'Tes Lifetime',
            'member_name' => 'Tester',
            'game_ids' => [$game->id],
            'is_lifetime' => true,
        ], $actor->id, '127.0.0.1');

        $this->assertTrue($key->is_lifetime);
        $this->assertSame(0, $key->duration_seconds);
        $this->assertNull($key->expires_at);

        $this->expectException(ValidationException::class);
        app(LicenseService::class)->extendSeconds($key, 3600, null, null);
    }

    public function test_limited_product_bonus_applied_once_in_effective_duration(): void
    {
        $product = $this->product(['days' => 7, 'duration_seconds' => 604800, 'bonus_days' => 3]);

        $this->assertSame(604800, $product->duration_seconds);
        $this->assertSame(864000, $product->effectiveDurationSeconds());
        // Bonus is stored separately from the main duration; calling twice
        // must not compound.
        $this->assertSame(864000, $product->effectiveDurationSeconds());
    }

    public function test_geo_usd_renders_usd_price_when_trusted(): void
    {
        $this->product(['price' => 100000, 'price_usd' => 1000]);

        $this->withGeo('US')->get('/')->assertOk()->assertSee('$10.00');
    }

    public function test_geo_indonesia_renders_idr_price(): void
    {
        $this->product(['price' => 100000, 'price_usd' => 1000]);

        $this->withGeo('ID')->get('/')->assertOk()->assertSee('Rp 100.000');
    }

    public function test_untrusted_country_header_is_ignored(): void
    {
        $this->product(['price' => 100000, 'price_usd' => 1000]);

        // Header is present but the peer is not a trusted proxy → fallback IDR.
        $this->withGeo('US', '9.9.9.9', false)->get('/')->assertOk()->assertSee('Rp 100.000')->assertDontSee('$10.00');
    }

    public function test_invalid_country_code_falls_back_to_idr(): void
    {
        $this->product(['price' => 100000, 'price_usd' => 1000]);

        $this->withGeo('', '1.2.3.4', true)->get('/')->assertOk()->assertSee('Rp 100.000');
    }

    public function test_manual_preference_overrides_detection(): void
    {
        $this->product(['price' => 100000, 'price_usd' => 1000]);

        $this->withSession(['currency' => 'IDR']);
        $this->withGeo('US')->get('/')->assertOk()->assertSee('Rp 100.000')->assertDontSee('$10.00');
    }

    public function test_switch_currency_updates_session_and_redirects(): void
    {
        $this->get(route('currency.switch', ['currency' => 'usd', 'return' => '/']))
            ->assertRedirect('/');

        $this->assertSame('USD', session('currency'));

        $this->get(route('currency.switch', ['currency' => 'eur']))->assertNotFound();
    }

    public function test_existing_invoice_keeps_snapshot_currency(): void
    {
        $order = $this->guestOrder($this->product(['price_usd' => 1000]), 'IDR');

        $this->assertSame('IDR', $order->currency);
        $this->assertSame('IDR', $order->price_snapshot['currency']);

        // Changing the preference must not touch the stored invoice.
        $this->withSession(['currency' => 'USD']);
        $this->assertSame('IDR', $order->fresh()->price_snapshot['currency']);
    }

    public function test_no_geo_configured_falls_back_to_idr(): void
    {
        config(['geo.provider' => 'none']);
        $this->product(['price_usd' => 1000]);

        $this->get('/')->assertOk()->assertSee('Rp 100.000');
    }
}
