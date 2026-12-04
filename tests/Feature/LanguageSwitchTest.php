<?php

namespace Tests\Feature;

use App\Models\Game;
use App\Models\LicenseProduct;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LanguageSwitchTest extends TestCase
{
    use RefreshDatabase;

    private function seedPackage(): void
    {
        if (! Game::where('code', 'rules-of-survival')->exists()) {
            Game::factory()->create(['code' => 'rules-of-survival']);
        }
        $game = Game::factory()->create(['code' => 'lang-test-game', 'name' => 'Test Game']);
        LicenseProduct::factory()->create([
            'name' => 'Paket Mingguan',
            'description' => 'Akses 7 hari',
            'price' => 25000,
            'days' => 7,
            'game_ids' => [$game->id],
            'is_active' => true,
        ]);
    }

    public function test_switch_from_landing_returns_to_same_page_and_locale_persists(): void
    {
        $this->seedPackage();

        $this->get('/lang/en?return=%2F')
            ->assertRedirect(route('home'));

        $this->assertSame('en', session('locale'));

        $this->get(route('home'))->assertOk();
        $this->assertSame('en', app()->getLocale());
        $this->assertSame('en', session('locale'));
    }

    public function test_id_to_en_to_id_cycle_keeps_last_locale(): void
    {
        $this->seedPackage();

        $this->get('/lang/en?return=%2F')->assertRedirect(route('home'));
        $this->assertSame('en', session('locale'));

        $this->get('/lang/id?return=%2F')->assertRedirect(route('home'));
        $this->assertSame('id', session('locale'));
        $this->assertSame('id', app()->getLocale());
    }

    public function test_without_return_falls_back_to_home(): void
    {
        $this->get('/lang/en')->assertRedirect(route('home'));
    }

    public function test_checkout_page_is_a_valid_return_target(): void
    {
        $this->seedPackage();

        $this->get('/lang/en?return='.rawurlencode('/checkout/INV20260101001'))
            ->assertRedirect('/checkout/INV20260101001');
    }

    public function test_external_and_protocol_relative_targets_are_rejected(): void
    {
        $this->get('/lang/en?return='.rawurlencode('//evil.example.com'))
            ->assertRedirect(route('home'));
        $this->get('/lang/en?return='.rawurlencode('https://evil.example.com'))
            ->assertRedirect(route('home'));
        $this->get('/lang/en?return='.rawurlencode('http://evil.example.com'))
            ->assertRedirect(route('home'));
    }

    public function test_screenshot_image_and_download_targets_are_rejected(): void
    {
        $this->get('/lang/en?return='.rawurlencode('/screenshots/1/image'))
            ->assertRedirect(route('home'));
        $this->get('/lang/en?return='.rawurlencode('/game-artwork/1/banner'))
            ->assertRedirect(route('home'));
    }

    public function test_language_switch_route_is_rejected_to_avoid_loop(): void
    {
        $this->get('/lang/en?return='.rawurlencode('/lang/id'))
            ->assertRedirect(route('home'));
    }

    public function test_valid_page_with_query_string_is_preserved(): void
    {
        $this->seedPackage();

        $this->get('/lang/en?return='.rawurlencode('/shop?game=1'))
            ->assertRedirect('/shop?game=1');
    }

    public function test_unknown_path_is_rejected(): void
    {
        $this->get('/lang/en?return='.rawurlencode('/no-such-page'))
            ->assertRedirect(route('home'));
    }
}
