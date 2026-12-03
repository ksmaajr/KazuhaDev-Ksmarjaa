<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Video;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VideoAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_access_videos_page(): void
    {
        $this->get('/videos')->assertRedirect('/login');
    }

    public function test_admin_can_open_videos_page(): void
    {
        $admin = User::factory()->create();

        $this->actingAs($admin)->get('/videos')->assertOk()->assertSee('Tambah video');
    }

    public function test_admin_can_add_video(): void
    {
        $admin = User::factory()->create();

        $this->withoutMiddleware();
        $this->actingAs($admin)
            ->post('/videos', [
                'title' => 'Trailer',
                'url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            ])
            ->assertSessionHas('success');

        $this->assertDatabaseHas('videos', [
            'title' => 'Trailer',
            'is_active' => true,
        ]);
    }

    public function test_landing_renders_video_when_present(): void
    {
        User::factory()->create();
        Video::create(['title' => 'Trailer', 'url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ']);

        $this->get('/')->assertOk()->assertSee('Trailer')->assertSee('youtube.com/embed/dQw4w9WgXcQ');
    }
}
