<?php

namespace Tests\Feature;

use App\Models\Screenshot;
use App\Models\User;
use Database\Seeders\ScreenshotPlaceholderSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ScreenshotGalleryTest extends TestCase
{
    use RefreshDatabase;

    public function test_empty_gallery_shows_empty_state_on_landing(): void
    {
        $this->get('/')->assertOk()->assertSee('Galeri sedang disiapkan');
    }

    public function test_admin_can_add_screenshot_and_it_appears_on_landing(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create();

        $this->actingAs($admin)
            ->post('/screenshots', [
                'title' => 'Cuplikan pertarungan',
                'image' => $this->fakePng(),
            ])
            ->assertSessionHas('success');

        $this->assertDatabaseHas('screenshots', ['title' => 'Cuplikan pertarungan']);

        $this->actingAs($admin)->get('/screenshots')->assertOk()->assertSee('Cuplikan pertarungan');

        $this->get('/')->assertOk()->assertSee('Cuplikan pertarungan');
    }

    public function test_admin_can_hide_and_delete_screenshot(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create();
        $shot = Screenshot::create([
            'title' => 'Cuplikan rahasia',
            'image_path' => 'screenshots/test.png',
            'is_active' => true,
        ]);

        $this->actingAs($admin)->post(route('screenshots.toggle', $shot))->assertRedirect();
        $this->assertFalse($shot->fresh()->is_active);
        $this->get('/')->assertDontSee('Cuplikan rahasia');

        $this->actingAs($admin)->delete(route('screenshots.destroy', $shot))->assertRedirect();
        $this->assertDatabaseMissing('screenshots', ['id' => $shot->id]);
    }

    private function fakePng(): UploadedFile
    {
        $tmp = tempnam(sys_get_temp_dir(), 'shot').'.png';
        file_put_contents($tmp, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII='));

        return new UploadedFile($tmp, 'shot.png', 'image/png', null, true);
    }

    public function test_placeholder_seeder_marks_records_as_temporary(): void
    {
        Storage::fake('local');
        $this->seed(ScreenshotPlaceholderSeeder::class);

        $placeholders = Screenshot::where('is_placeholder', true)->orderBy('sort_order')->get();

        $this->assertCount(3, $placeholders);
        $this->assertTrue($placeholders->every(fn (Screenshot $s) => $s->is_active && $s->width === 1280 && $s->height === 720));
        Storage::disk('local')->assertExists($placeholders->first()->image_path);
    }
}
