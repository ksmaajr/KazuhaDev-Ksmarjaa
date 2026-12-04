<?php

namespace Tests\Feature;

use App\Models\Game;
use App\Models\LicenseProduct;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandingTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_renders_catalog_from_dashboard_data(): void
    {
        if (! Game::where('code', 'rules-of-survival')->exists()) {
            Game::factory()->create(['code' => 'rules-of-survival']);
        }

        $game = Game::factory()->create(['code' => 'landing-test-game', 'name' => 'Test Game']);

        LicenseProduct::factory()->create([
            'name' => 'Paket Mingguan',
            'description' => 'Akses 7 hari',
            'price' => 25000,
            'days' => 7,
            'game_ids' => [$game->id],
            'is_active' => true,
        ]);

        LicenseProduct::factory()->create([
            'name' => 'Paket Nonaktif',
            'is_active' => false,
        ]);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Paket Mingguan');
        $response->assertDontSee('Paket Nonaktif');
        $response->assertSee('Rp 25.000');
        $response->assertSee('Test Game');
        $response->assertSee('name="member_name"', false);
        $response->assertSee('data-game-filter', false);
    }

    public function test_landing_shows_empty_state_when_no_active_products(): void
    {
        Game::factory()->create(['code' => 'landing-empty-game']);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('No matching packages');
    }

    public function test_landing_footer_links_whatsapp_admin_when_configured(): void
    {
        Setting::create(['name' => 'whatsapp_number', 'value' => '6281234567890']);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('https://wa.me/6281234567890', false);
    }

    public function test_landing_footer_omits_whatsapp_link_when_not_configured(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertDontSee('wa.me/', false);
    }
}
