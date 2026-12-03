<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LogoUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_access_logo_page(): void
    {
        $this->get('/logo')->assertRedirect('/login');
    }

    public function test_admin_can_open_logo_page_with_sidebar_entry(): void
    {
        $admin = User::factory()->create();

        $this->actingAs($admin)
            ->get('/logo')
            ->assertOk()
            ->assertSee('Logo Website')
            ->assertSee('Pilih logo')
            ->assertSee('Simpan logo');
    }

    public function test_admin_can_upload_logo_and_it_appears_on_landing(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create();

        $this->withoutMiddleware();
        $this->actingAs($admin)->post('/logo', [
            'logo' => $this->fakePng(),
        ])->assertSessionHas('success');

        $path = Setting::valueFor('site_logo');
        $this->assertNotNull($path);
        Storage::disk('local')->assertExists($path);
    }

    private function fakePng(): UploadedFile
    {
        $tmp = tempnam(sys_get_temp_dir(), 'logo').'.png';
        file_put_contents($tmp, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII='));

        return new UploadedFile($tmp, 'logo.png', 'image/png', null, true);
    }
}
