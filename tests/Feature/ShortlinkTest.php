<?php

namespace Tests\Feature;

use App\Models\LicenseKey;
use App\Models\ShortlinkActivity;
use App\Models\ShortlinkDownloadTicket;
use App\Models\ShortlinkSession;
use App\Models\ShortlinkSetting;
use App\Models\User;
use App\Services\WorkinkService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class ShortlinkTest extends TestCase
{
    use RefreshDatabase;

    private const DOWNLOAD = 'https://files.example.test/game.zip';

    private string $callback;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Http::preventStrayRequests();
    }

    public function test_disabled_module_does_not_open_provider_or_download(): void
    {
        $this->get(route('shortlink.free'))->assertNotFound();
        $this->post(route('shortlink.start'))->assertSessionHas('shortlink_status', 'disabled');
        $this->post(route('shortlink.download'))->assertSessionHas('shortlink_status', 'download_locked');
        Http::assertNothingSent();
    }

    public function test_checkpoints_issue_one_free_key_and_unlock_download_after_extra_step(): void
    {
        $this->configure(1);
        $this->fakeWorkink();

        $this->start();
        $this->get($this->returnUrl('step-one'))->assertSessionHas('shortlink_status', 'saved');
        $ticket = ShortlinkDownloadTicket::sole();
        $this->assertStringStartsWith('FREE-', $ticket->encrypted_ticket);
        $this->assertDatabaseCount((new LicenseKey)->getTable(), 0);
        $this->assertDatabaseCount('financial_transactions', 0);
        $this->postJson(route('api.validate'), [
            'key' => $ticket->encrypted_ticket, 'game_code' => 'preview-game', 'hwid' => 'example-device',
        ])->assertUnprocessable()->assertJsonValidationErrors('key');
        $this->get(route('shortlink.free'))->assertOk()->assertSee($ticket->encrypted_ticket)->assertSee('Download locked');
        $this->get($this->returnUrl('step-one'))->assertSessionHas('shortlink_status', 'saved');
        $this->post(route('shortlink.download'))->assertSessionHas('shortlink_status', 'download_locked');

        $this->start();
        $this->get($this->returnUrl('step-one'))->assertSessionHas('shortlink_status', 'verification_failed');
        $this->get($this->returnUrl('step-two'))->assertSessionHas('shortlink_status', 'saved');
        $this->get(route('shortlink.free'))->assertOk()->assertSee($ticket->encrypted_ticket)->assertDontSee('Download locked');
        $this->post(route('shortlink.download'))->assertRedirect(self::DOWNLOAD);
        $this->assertDatabaseCount('shortlink_download_tickets', 1);
        $this->assertDatabaseHas('shortlink_activities', ['event' => 'download_clicked']);

        $this->actingAs(User::factory()->create())->post(route('shortlink.revoke', $ticket))->assertRedirect();
        $this->post(route('shortlink.download'))->assertSessionHas('shortlink_status', 'download_locked');
    }

    public function test_callback_checks_cookie_provider_owner_link_and_expiry(): void
    {
        $this->configure();
        $this->fakeWorkink();
        $this->start();
        $cookie = $this->defaultCookies['shortlink_access'];

        $this->withCookie('shortlink_access', str_repeat('a', 64));
        $this->get($this->returnUrl('valid'))->assertSessionHas('shortlink_status', 'expired');

        $this->withCookie('shortlink_access', $cookie);
        foreach (['wrong-link', 'expired', 'invalid'] as $token) {
            $this->get($this->returnUrl($token))->assertSessionHas('shortlink_status', 'verification_failed');
        }
        $this->get($this->returnUrl('wrong-owner'))->assertSessionHas('shortlink_status', 'provider_unauthorized');
        $this->get($this->returnUrl('outage'))->assertSessionHas('shortlink_status', 'provider_unavailable');
        $this->assertDatabaseCount('shortlink_download_tickets', 0);

        $this->get($this->returnUrl('valid'))->assertSessionHas('shortlink_status', 'saved');
        $this->post(route('shortlink.download'))->assertRedirect(self::DOWNLOAD);
        Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/verify/valid')
            && $request->hasHeader('X-Api-Key', 'test-api-key'));
    }

    public function test_expired_session_blocks_access(): void
    {
        $this->configure();
        $this->fakeWorkink();
        $this->start();
        $this->get($this->returnUrl('valid'))->assertSessionHas('shortlink_status', 'saved');
        $this->post(route('shortlink.download'))->assertRedirect(self::DOWNLOAD);

        $this->travel(25)->hours();
        $this->post(route('shortlink.download'))->assertSessionHas('shortlink_status', 'download_locked');
        $this->get($this->returnUrl('valid'))->assertSessionHas('shortlink_status', 'expired');
    }

    public function test_admin_pages_are_protected_and_settings_hide_the_credential(): void
    {
        $this->get(route('shortlink.overview'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create(['role' => 'user']));
        $this->get(route('shortlink.settings'))->assertForbidden();
        $this->actingAs(User::factory()->create());

        $data = [
            'enabled' => 1,
            'provider_api_key' => 'test-api-key',
            'ticket_checkpoints' => 1,
            'download_checkpoints' => 0,
            'session_minutes' => 1440,
            'ticket_duration' => ['hours' => 1, 'minutes' => 30],
            'default_name' => 'Free User',
            'package_name' => 'Free 1 Day',
            'download_url' => self::DOWNLOAD,
            'download_button' => 'Download',
        ];
        $this->patch(route('shortlink.save'), array_replace($data, ['download_url' => 'http://files.example.test/game.zip']))
            ->assertSessionHasErrors('download_url');
        $this->assertNull(session()->getOldInput('provider_api_key'));
        Http::fake([WorkinkService::LINK_API_URL => Http::sequence()
            ->push(['error' => true], 401)
            ->push(['error' => false, 'response' => ['id' => 321, 'url' => 'https://workink.net/123/game']], 201)]);
        $this->patch(route('shortlink.save'), $data)->assertSessionHasErrors('provider_api_key');
        $this->assertDatabaseCount('shortlink_settings', 0);
        $this->assertNull(session()->getOldInput('provider_api_key'));
        $this->patch(route('shortlink.save'), $data)->assertRedirect(route('shortlink.settings'));
        Http::assertSent(fn (Request $request) => $request->url() === WorkinkService::LINK_API_URL
            && $request->hasHeader('X-Api-Key', 'test-api-key')
            && $request['destination'] === 'https://work.ink/token');
        $this->patch(route('shortlink.save'), array_replace($data, ['provider_api_key' => '']))
            ->assertRedirect(route('shortlink.settings'));
        Http::assertSentCount(2);
        $setting = ShortlinkSetting::findOrFail(1);
        $this->assertSame('test-api-key', $setting->provider_api_key);
        $this->assertSame(90, $setting->ticket_minutes);
        $this->assertStringContainsString("form-action 'self' https://work.ink https://workink.net https://files.example.test",
            $this->get(route('shortlink.free'))->headers->get('Content-Security-Policy'));
        $this->assertSame('321', $setting->provider_link_id);
        $this->assertSame('https://workink.net/123/game', $setting->provider_link_url);
        $this->assertNotSame('test-api-key', $setting->getRawOriginal('provider_api_key'));
        $this->get(route('shortlink.settings'))->assertOk()->assertDontSee('test-api-key');
        $this->get(route('shortlink.overview', ['period' => 'custom', 'from' => now()->toDateString(), 'to' => now()->toDateString()]))->assertOk();
        $this->get(route('shortlink.keys'))->assertOk();

        $this->fakeWorkink();
        $this->start('https://workink.net/123/game');
        $this->get($this->returnUrl('valid'))->assertSessionHas('shortlink_status', 'saved');
        $ticket = ShortlinkDownloadTicket::sole();
        $this->get(route('shortlink.ticket', $ticket))->assertOk()->assertDontSee($ticket->encrypted_ticket);
        $this->patch(route('shortlink.expiry', $ticket), ['validity' => ['hours' => 168, 'minutes' => 1]])
            ->assertSessionHasErrors('validity.minutes');
        $this->patch(route('shortlink.expiry', $ticket), ['validity' => ['hours' => 2, 'minutes' => 15]])
            ->assertSessionHasNoErrors();
        $this->assertEqualsWithDelta(now()->addMinutes(135)->timestamp, $ticket->fresh()->expires_at->timestamp, 2);
        $this->assertSame(4, ShortlinkActivity::count());

        $data['enabled'] = 0;
        $data['provider_api_key'] = '';
        $this->patch(route('shortlink.save'), $data)->assertRedirect();
        $this->assertNotNull(ShortlinkSession::sole()->revoked_at);
        $this->get(route('shortlink.free'))->assertNotFound();
        $this->get(route('shortlink.overview'))->assertOk()->assertDontSee(route('shortlink.free'));
        $this->assertSame('test-api-key', $setting->fresh()->provider_api_key);
        $this->post(route('shortlink.download'))->assertSessionHas('shortlink_status', 'download_locked');
    }

    public function test_discord_membership_is_required_between_key_and_download_checkpoints(): void
    {
        $this->configure(1);
        $invite = 'https://discord.gg/testinvite';
        ShortlinkSetting::findOrFail(1)->update(['discord_invite_url' => $invite]);
        $guild = '123456789012345678';
        $discordId = '223456789012345678';
        config([
            'discord.application_id' => '323456789012345678',
            'discord.guild_id' => $guild,
            'discord.token' => 'test-discord-bot-token',
            'discord.oauth_client_secret' => 'test-discord-secret',
        ]);
        $api = 'https://discord.com/api/v10';
        $this->fakeWorkink();
        $pending = true;
        $inviteGuild = $guild;
        Http::fake([
            $api.'/invites/testinvite' => function () use (&$inviteGuild) {
                return Http::response(['guild' => ['id' => $inviteGuild]]);
            },
            $api.'/oauth2/token' => Http::response(['access_token' => 'test-access-token']),
            $api.'/users/@me' => Http::response(['id' => $discordId]),
            $api.'/guilds/'.$guild.'/members/'.$discordId => function (Request $request) use ($discordId, &$pending) {
                return $request->method() === 'PUT'
                    ? Http::response('', 204)
                    : Http::response(['user' => ['id' => $discordId], 'pending' => $pending]);
            },
        ]);
        $this->post(route('shortlink.discord.authorize'))->assertSessionHas('shortlink_status', 'discord_required');
        $this->start();
        $this->get($this->returnUrl('verified-key'))->assertSessionHas('shortlink_status', 'saved');
        $this->get(route('shortlink.free'))->assertOk()->assertSee('Join Discord');
        $this->post(route('shortlink.start'))->assertSessionHas('shortlink_status', 'discord_required');
        $this->post(route('shortlink.download'))->assertSessionHas('shortlink_status', 'download_locked');
        $this->assertDatabaseCount('shortlink_download_tickets', 0);

        $auth = $this->post(route('shortlink.discord.authorize'))->assertRedirect();
        parse_str(parse_url($auth->headers->get('Location'), PHP_URL_QUERY), $query);
        $this->assertSame('identify guilds.join', $query['scope']);
        $callback = route('shortlink.discord.callback', ['code' => 'test-code', 'state' => $query['state']]);
        $this->get(route('shortlink.discord.callback', ['code' => 'test-code', 'state' => str_repeat('x', 64)]))
            ->assertSessionHas('shortlink_status', 'discord_retry');

        $inviteGuild = '999456789012345678';
        $this->get($callback)->assertSessionHas('shortlink_status', 'discord_unavailable');
        $this->assertDatabaseCount('shortlink_download_tickets', 0);
        $inviteGuild = $guild;
        $auth = $this->post(route('shortlink.discord.authorize'))->assertRedirect();
        parse_str(parse_url($auth->headers->get('Location'), PHP_URL_QUERY), $query);
        $callback = route('shortlink.discord.callback', ['code' => 'test-code', 'state' => $query['state']]);
        $this->get($callback)->assertSessionHas('shortlink_status', 'discord_pending');
        $this->assertDatabaseCount('shortlink_download_tickets', 0);
        $this->get($callback)->assertSessionHas('shortlink_status', 'discord_retry');

        $pending = false;
        $auth = $this->post(route('shortlink.discord.authorize'))->assertRedirect();
        parse_str(parse_url($auth->headers->get('Location'), PHP_URL_QUERY), $query);
        $this->get(route('shortlink.discord.callback', ['code' => 'test-code', 'state' => $query['state']]))
            ->assertRedirect(route('shortlink.free'))->assertSessionHas('shortlink_status', 'discord_joined');
        $this->assertDatabaseCount('shortlink_download_tickets', 1);
        $this->post(route('shortlink.download'))->assertSessionHas('shortlink_status', 'download_locked');
        $this->start();
        $this->get($this->returnUrl('verified-download'))->assertSessionHas('shortlink_status', 'saved');
        $this->get(route('shortlink.free'))->assertOk()->assertSee('Your download is ready')->assertSee('Discord verified');
        $this->post(route('shortlink.download'))->assertRedirect(self::DOWNLOAD);
        $this->assertDatabaseCount('shortlink_download_tickets', 1);
    }

    public function test_admin_can_reuse_existing_workink_link_without_creating_another(): void
    {
        $this->actingAs(User::factory()->create());
        $this->patch(route('shortlink.save'), [
            'enabled' => 1,
            'provider_api_key' => 'test-api-key',
            'existing_workink_url' => 'https://work.ink/123/recovered',
            'existing_workink_id' => '551',
            'ticket_checkpoints' => 1,
            'download_checkpoints' => 0,
            'session_minutes' => 1440,
            'ticket_minutes' => 1440,
            'default_name' => 'Free User',
            'package_name' => 'Free 1 Day',
            'download_url' => self::DOWNLOAD,
            'download_button' => 'Download',
        ])->assertRedirect(route('shortlink.settings'));
        $this->assertDatabaseHas('shortlink_settings', [
            'enabled' => true,
            'provider_link_url' => 'https://work.ink/123/recovered',
            'provider_link_id' => '551',
        ]);
        Http::assertNothingSent();
    }

    public function test_selected_package_is_snapshotted_and_deleting_it_preserves_active_session(): void
    {
        $this->configure();
        $package = ShortlinkPackage::create([
            'name' => 'Free 7 Days',
            'enabled' => true,
            'provider_link_url' => 'https://work.ink/456/game',
            'provider_link_id' => '456',
            'download_url' => self::DOWNLOAD,
            'ticket_checkpoints' => 3,
            'download_checkpoints' => 2,
            'session_minutes' => 720,
            'ticket_minutes' => 10080,
            'default_name' => 'Seven Day User',
            'download_button' => 'Get file',
        ]);
        $this->fakeWorkink();

        $response = $this->post(route('shortlink.start'), ['package_id' => $package->id])
            ->assertRedirect('https://work.ink/456/game?sr=mock-override');
        $cookie = $response->getCookie('shortlink_access');
        $this->assertNotNull($cookie);
        $this->withCookie('shortlink_access', $cookie->getValue());

        $session = ShortlinkSession::sole();
        $this->assertSame($package->id, $session->configuration['package_id']);
        $this->assertSame(3, $session->configuration['ticket_checkpoints']);
        $this->assertSame(2, $session->configuration['download_checkpoints']);
        $this->assertSame('Free 7 Days', $session->configuration['package_name']);

        $admin = User::factory()->create();
        $this->actingAs($admin)->delete(route('shortlink.packages.destroy', $package))->assertRedirect();
        $this->assertDatabaseMissing('shortlink_packages', ['id' => $package->id]);
        $this->assertDatabaseHas('shortlink_sessions', ['id' => $session->id]);
        $this->assertSame('Free 7 Days', $session->fresh()->configuration['package_name']);
    }

    public function test_public_page_only_lists_visible_packages(): void
    {
        $this->configure();
        ShortlinkPackage::create([
            'name' => 'Hidden package',
            'enabled' => false,
            'provider_link_url' => 'https://work.ink/789/game',
            'provider_link_id' => '789',
            'download_url' => self::DOWNLOAD,
            'ticket_checkpoints' => 1,
            'download_checkpoints' => 0,
            'session_minutes' => 1440,
            'ticket_minutes' => 1440,
            'default_name' => 'Hidden User',
            'download_button' => 'Download',
        ]);

        $this->get(route('shortlink.free'))->assertOk()
            ->assertSee('Free 1 Day')
            ->assertDontSee('Hidden package');
    }

    private function configure(int $additionalCheckpoints = 0): void
    {
        ShortlinkSetting::create([
            'enabled' => true,
            'provider_api_key' => 'test-api-key',
            'provider_link_url' => 'https://work.ink/123/game',
            'provider_link_id' => '321',
            'download_url' => self::DOWNLOAD,
            'download_checkpoints' => $additionalCheckpoints,
        ]);
        ShortlinkPackage::create([
            'name' => 'Free 1 Day',
            'enabled' => true,
            'provider_link_url' => 'https://work.ink/123/game',
            'provider_link_id' => '321',
            'download_url' => self::DOWNLOAD,
            'download_checkpoints' => $additionalCheckpoints,
            'ticket_checkpoints' => 1,
            'session_minutes' => 1440,
            'ticket_minutes' => 1440,
            'default_name' => 'Free User',
            'download_button' => 'Download',
        ]);
    }

    private function fakeWorkink(): void
    {
        Http::fake([
            WorkinkService::BASE_URL.'/override*' => function (Request $request) {
                parse_str(parse_url($request->url(), PHP_URL_QUERY), $query);
                $this->callback = $query['destination'];

                return Http::response(['sr' => 'mock-override']);
            },
            WorkinkService::BASE_URL.'/token/verify/*' => function (Request $request) {
                $token = basename($request->url());

                return match ($token) {
                    'wrong-owner' => Http::response([], 403),
                    'outage' => Http::response([], 503),
                    'invalid' => Http::response(['valid' => false]),
                    default => Http::response(['valid' => true, 'info' => [
                        'linkId' => $token === 'wrong-link' ? 999 : 321,
                        'expiresAfter' => ($token === 'expired' ? now()->subMinute() : now()->addMinutes(5))->getTimestampMs(),
                    ]]),
                };
            },
        ]);
    }

    private function start(string $url = 'https://work.ink/123/game'): TestResponse
    {
        $response = $this->post(route('shortlink.start'))->assertRedirect($url.'?sr=mock-override');
        $cookie = $response->getCookie('shortlink_access');
        if ($cookie) {
            $this->withCookie('shortlink_access', $cookie->getValue());
        }

        return $response;
    }

    private function returnUrl(string $token): string
    {
        return str_replace('{TOKEN}', $token, $this->callback);
    }
}
