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

    public function test_landing_renders_bulleted_description_as_semantic_list(): void
    {
        if (! Game::where('code', 'rules-of-survival')->exists()) {
            Game::factory()->create(['code' => 'rules-of-survival']);
        }
        $game = Game::factory()->create(['code' => 'landing-list-game', 'name' => 'Test Game']);

        LicenseProduct::factory()->create([
            'name' => 'Paket List',
            'description' => 'Akses 7 hari • Bonus 3 hari • Dukungan prioritas',
            'price' => 25000,
            'days' => 7,
            'game_ids' => [$game->id],
            'is_active' => true,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('<ul class="pkg__features">', false)
            ->assertSee('Akses 7 hari', false)
            ->assertSee('Bonus 3 hari', false)
            ->assertSee('Dukungan prioritas', false);
    }

    public function test_landing_renders_plain_paragraph_description_when_no_bullets(): void
    {
        if (! Game::where('code', 'rules-of-survival')->exists()) {
            Game::factory()->create(['code' => 'rules-of-survival']);
        }
        $game = Game::factory()->create(['code' => 'landing-para-game', 'name' => 'Test Game']);

        LicenseProduct::factory()->create([
            'name' => 'Paket Paragraf',
            'description' => 'Paket akses penuh dengan layanan dukungan.',
            'price' => 25000,
            'days' => 7,
            'game_ids' => [$game->id],
            'is_active' => true,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('<p class="pkg__desc">Paket akses penuh dengan layanan dukungan.</p>', false)
            ->assertDontSee('pkg__features');

    }

    public function test_landing_renders_multiline_description_as_list_and_drops_empty_points(): void
    {
        if (! Game::where('code', 'rules-of-survival')->exists()) {
            Game::factory()->create(['code' => 'rules-of-survival']);
        }
        $game = Game::factory()->create(['code' => 'landing-ml-game', 'name' => 'Test Game']);

        LicenseProduct::factory()->create([
            'name' => 'Paket Multiline',
            'description' => "Akses 7 hari\n• Bonus 3 hari\n\n• Ekstra skema",
            'price' => 25000,
            'days' => 7,
            'game_ids' => [$game->id],
            'is_active' => true,
        ]);

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('<ul class="pkg__features">', $html);
        $this->assertStringContainsString('>Akses 7 hari<', $html);
        $this->assertStringContainsString('>Bonus 3 hari<', $html);
        $this->assertStringContainsString('>Ekstra skema<', $html);
        $this->assertStringNotContainsString('><li></li><', $html);
    }

    public function test_landing_escapes_description_content(): void
    {
        if (! Game::where('code', 'rules-of-survival')->exists()) {
            Game::factory()->create(['code' => 'rules-of-survival']);
        }
        $game = Game::factory()->create(['code' => 'landing-xss-game', 'name' => 'Test Game']);

        LicenseProduct::factory()->create([
            'name' => 'Paket XSS',
            'description' => 'Akses 7 hari • <script>alert(1)</script>',
            'price' => 25000,
            'days' => 7,
            'game_ids' => [$game->id],
            'is_active' => true,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;', false);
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
