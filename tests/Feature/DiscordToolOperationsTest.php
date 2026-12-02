<?php

namespace Tests\Feature;

use App\Http\Controllers\DiscordPublicationController;
use App\Models\Game;
use App\Models\LicenseEvent;
use App\Models\User;
use App\Services\DiscordSystemPanels;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class DiscordToolOperationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_discord_admin_pages_render_the_shared_workspace_navigation(): void
    {
        $this->actingAs(User::factory()->create())->withoutVite();
        foreach ([
            'tools.updates.index' => 'Tools Updates',
            'discord.support.index' => 'Support Tickets',
            'discord.publications.create' => 'Publications',
            'discord.join.index' => 'Join Applications',
            'discord.settings' => 'Bot Settings',
            'discord.account.admin' => 'Admin Account Link',
        ] as $route => $title) {
            $this->get(route($route))->assertOk()->assertSee('admin-topbar')->assertSee('discord-ops-heading')
                ->assertSee('nav-group-discord-operations')->assertSee($title);
        }
    }

    public function test_admin_can_publish_versioned_maintenance_and_release_updates_once(): void
    {
        $game = Game::factory()->create(['release_version' => '2.2.0']);
        $data = [
            'game_id' => $game->id, 'version' => '2.2.1', 'type' => 'maintenance',
            'title' => 'Version 2.2.1 maintenance', 'details' => 'Access may be unavailable during scheduled work.',
            'starts_at' => '2026-12-02T19:00', 'request_id' => Str::uuid()->toString(), 'confirm' => 1,
        ];
        $this->post(route('tools.updates.store'), $data)->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->withoutVite()
            ->get(route('tools.updates.index'))->assertOk()->assertSee('Discord preview')->assertSee('Support Tickets');
        $this->post(route('tools.updates.store'), $data)->assertSessionHasNoErrors();
        $this->post(route('tools.updates.store'), $data)->assertSessionHasNoErrors();
        $this->assertSame('2.2.0', $game->refresh()->release_version);
        $this->assertSame(1, LicenseEvent::where('action', 'discord_tool_update')->count());

        $this->post(route('tools.updates.store'), array_replace($data, [
            'type' => 'release', 'request_id' => Str::uuid()->toString(), 'title' => 'Version 2.2.1 released',
        ]))->assertSessionHasNoErrors();
        $this->assertSame('2.2.1', $game->refresh()->release_version);

        config(['discord.token' => 'TEST-placeholder-token']);
        $guild = config('discord.guild_id');
        $maintenance = DiscordPublicationController::CHANNELS['service-status'];
        $releases = DiscordPublicationController::CHANNELS['latest-releases'];
        $api = 'https://discord.com/api/v10';
        Http::preventStrayRequests();
        Http::fake([
            $api.'/oauth2/applications/@me' => Http::response(['id' => config('discord.application_id')]),
            $api.'/channels/'.$maintenance => Http::response(['type' => 0, 'guild_id' => $guild, 'name' => 'service-status']),
            $api.'/channels/'.$releases => Http::response(['type' => 0, 'guild_id' => $guild, 'name' => 'latest-releases']),
            $api.'/channels/'.$maintenance.'/messages' => Http::response(['id' => '1577230000000000272']),
            $api.'/channels/'.$releases.'/messages' => Http::response(['id' => '1577230000000000273']),
        ]);
        $this->artisan('discord:deliver-tool-updates')->expectsOutput('Discord tool updates delivered: 2')->assertSuccessful();
        $this->artisan('discord:deliver-tool-updates')->expectsOutput('Discord tool updates delivered: 0')->assertSuccessful();
        Http::assertSent(fn (Request $request): bool => $request->method() === 'POST' && $request->url() === $api.'/channels/'.$maintenance.'/messages'
            && $request['flags'] === 32768 && str_contains($request['components'][0]['components'][0]['content'], 'Version 2.2.1 maintenance')
            && $request['allowed_mentions'] === ['parse' => []]);
        Http::assertSent(fn (Request $request): bool => $request->method() === 'POST' && $request->url() === $api.'/channels/'.$releases.'/messages'
            && $request['flags'] === 32768 && str_contains($request['components'][0]['components'][0]['content'], 'Version 2.2.1 released'));
        $this->get(route('tools.updates.index'))->assertOk()->assertSee('View on Discord')->assertSee('Sent');
    }

    public function test_support_dashboard_and_system_data_require_authorization(): void
    {
        $actor = '1577230000000000272';
        DB::table('discord_support_tickets')->insert(['interaction_id' => '1577230000000000273', 'owner_id' => $actor, 'active_owner' => $actor,
            'category' => 'technical', 'subject' => 'Support example', 'status' => 'open', 'priority' => 'high', 'created_at' => now(), 'updated_at' => now()]);
        $this->get(route('discord.support.index'))->assertRedirect(route('login'));
        $admin = User::factory()->create();
        $this->actingAs($admin)->withoutVite()->get(route('discord.support.index', ['priority' => 'high']))->assertOk()->assertSee('Support example');
        $this->get(route('discord.support.index', ['priority' => 'normal']))->assertOk()->assertDontSee('Support example');
        $system = app(DiscordSystemPanels::class);
        $roles = [(string) config('discord.staff_roles.system.0')];
        $this->assertStringNotContainsString('Reachable', $system->respond('health', $actor, $roles)['data']['embeds'][0]['description']);
        DB::table('discord_account_links')->insert(['scope' => 'admin', 'account_id' => $admin->id, 'discord_user_id' => $actor]);
        $this->assertStringContainsString('Reachable', $system->respond('health', $actor, $roles)['data']['embeds'][0]['description']);
    }
}
