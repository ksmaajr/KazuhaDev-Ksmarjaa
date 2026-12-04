<?php

namespace App\Http\Controllers;

use App\Models\ShortlinkActivity;
use App\Models\ShortlinkCheckpoint;
use App\Models\ShortlinkSession;
use App\Models\ShortlinkSetting;
use App\Models\Game;
use App\Services\LicenseService;
use App\Services\ShortlinkDiscordService;
use App\Services\WorkinkService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ShortlinkController extends Controller
{
    private const COOKIE = 'shortlink_access';

    public function __construct(private WorkinkService $provider, private ShortlinkDiscordService $discord) {}

    public function show(Request $request): Response
    {
        $settings = ShortlinkSetting::find(1);
        abort_unless($settings?->enabled, 404);

        $session = $this->session($request);
        $active = $this->active($session);

        // A browser may still carry a session cookie from before its package was
        // deleted. Treat that session as revoked instead of showing stale access.
        if ($active && ! \App\Models\ShortlinkPackage::whereKey($session->configuration['package_id'] ?? null)->exists()) {
            DB::transaction(function () use ($session): void {
                $locked = ShortlinkSession::lockForUpdate()->find($session->id);
                if (! $locked) {
                    return;
                }

                $locked->update(['revoked_at' => now()]);
                $locked->ticket()->whereNull('revoked_at')->update(['revoked_at' => now()]);
            });

            $session->refresh();
            $active = false;
        }

        $packages = $active ? collect() : \App\Models\ShortlinkPackage::query()
            ->where('enabled', true)->orderBy('sort_order')->orderBy('id')->get();
        $configuration = $active ? $session->configuration : [];
        $origin = WorkinkService::downloadOrigin($active
            ? ($configuration['download_url'] ?? '')
            : ($settings->download_url ?? ''));
        $validPackages = $packages->filter(fn ($package) =>
            WorkinkService::isLink($package->provider_link_url ?? '')
            && WorkinkService::downloadOrigin($package->download_url ?? $settings->download_url ?? '') !== null
        );
        $available = $origin !== null && ($active || $validPackages->isNotEmpty());
        $packages = $validPackages;
        $packageGames = Game::whereIn('id', $packages->flatMap(fn ($package) => $package->game_ids ?? [])->unique()->values())->get()->keyBy('id');
        $request->attributes->set('shortlink_download_origin', $origin);
        $settingsDownloadUrl = $settings->download_url ?? '';
        $discordInviteUrl = $settings->discord_invite_url ?? '';
        $completed = $active ? $session->checkpoints()->whereNotNull('verified_at')->count() : 0;
        $ticket = $active ? $session->ticket()->with('licenseKey')->first() : null;
        $discordRequired = $active && ! $ticket && $this->needsDiscord($session, $completed);
        $request->attributes->set('shortlink_discord_required', $discordRequired);
        $ticketActive = $ticket && ! $ticket->revoked_at && $ticket->expires_at->isFuture();

        return response()->view('shortlink-free', compact(
            'available', 'active', 'session', 'packages', 'packageGames', 'configuration', 'completed', 'ticket', 'ticketActive', 'discordRequired', 'settingsDownloadUrl', 'discordInviteUrl'
        ));
    }

    public function start(Request $request): RedirectResponse
    {
        $challenge = Str::random(64);
        $cookie = Str::random(64);
        $existing = $this->session($request);
        $validated = $request->validate(['package_id' => ['nullable', 'integer', 'exists:shortlink_packages,id']]);
        [$session, $newSessionMinutes, $checkpointStarted, $status] = DB::transaction(function () use ($existing, $cookie, $challenge, $validated): array {
            $settings = ShortlinkSetting::lockForUpdate()->find(1);
            if (! $settings?->enabled) {
                return [null, null, false, 'disabled'];
            }

            $session = $existing ? ShortlinkSession::lockForUpdate()->find($existing->id) : null;
            $newSessionMinutes = null;
            if (! $this->active($session)) {
                $package = \App\Models\ShortlinkPackage::where('enabled', true)
                    ->when($validated['package_id'] ?? null, fn ($query, $id) => $query->whereKey($id))
                    ->lockForUpdate()->first();
                if (! $package || ! WorkinkService::isDownloadUrl($settings->download_url ?? '')
                    || ! WorkinkService::isLink($package->provider_link_url ?? '')) {
                    return [null, null, false, 'disabled'];
                }
                if ($session && ! $session->revoked_at && $session->expires_at->isPast()) {
                    ShortlinkActivity::firstOrCreate([
                        'shortlink_session_id' => $session->id, 'event' => 'session_expired',
                    ]);
                }
                $newSessionMinutes = $package->session_minutes;
                $session = ShortlinkSession::create([
                    'session_digest' => hash('sha256', $cookie),
                    'configuration' => [
                        'package_id' => $package->id,
                        'package_name' => $package->name,
                        'provider_link_id' => $package->provider_link_id,
                        'provider_link_url' => $package->provider_link_url,
                        'ticket_checkpoints' => $package->ticket_checkpoints,
                        'download_checkpoints' => $package->download_checkpoints,
                        'ticket_minutes' => $package->ticket_minutes,
                        'game_ids' => array_values(array_map('intval', $package->game_ids ?? [Game::where('code', 'rules-of-survival')->value('id')])) ,
                        'default_name' => $package->default_name,
                        'download_url' => $settings->download_url,
                        'application_name' => $package->application_name,
                        'application_version' => $package->application_version,
                        'download_button' => $settings->download_button ?: 'Download',
                        'discord_invite_url' => $settings->discord_invite_url,
                    ],
                    'expires_at' => now()->addMinutes($newSessionMinutes),
                ]);
            }
            if ($session->ticket?->revoked_at || $session->ticket?->expires_at->isPast()) {
                return [$session, null, false, 'download_locked'];
            }

            $completed = $this->completed($session);
            if (! $session->ticket && $this->needsDiscord($session, $completed)) {
                return [$session, null, false, 'discord_required'];
            }

            $position = $completed + 1;
            if ($position > $this->total($session)) {
                return [$session, null, false, 'saved'];
            }

            $session->checkpoints()->updateOrCreate(['position' => $position], [
                'challenge_digest' => hash('sha256', $challenge),
                'expires_at' => now()->addMinutes(30)->min($session->expires_at),
            ]);

            return [$session, $newSessionMinutes, true, null];
        }, 3);

        if (! $checkpointStarted) {
            return $this->back($status);
        }

        $destination = route('shortlink.callback', ['state' => $challenge]).'&token={TOKEN}';
        $redirect = $this->provider->override($session->configuration['provider_link_url'], $destination);
        $this->record($session, $redirect ? 'verification_started' : 'provider_unavailable');

        $response = $redirect ? redirect()->away($redirect, 303) : $this->back('provider_unavailable');
        if ($newSessionMinutes !== null) {
            $response->withCookie(cookie(self::COOKIE, $cookie, $newSessionMinutes, '/', null, $request->isSecure() || app()->isProduction(), true, false, 'lax'));
        }

        return $response;
    }

    public function callback(Request $request): RedirectResponse
    {
        $state = $request->query('state');
        $token = $request->query('token');
        $settings = ShortlinkSetting::find(1);
        $session = $this->session($request);

        if (! $settings?->enabled || ! $this->active($session)) {
            return $this->back('expired');
        }

        if (! is_string($state) || ! preg_match('/^[A-Za-z0-9]{64}$/D', $state)
            || ! is_string($token) || ! preg_match('/^[A-Za-z0-9_-]{1,250}$/D', $token)) {
            return $this->back('verification_failed');
        }

        $checkpoint = $session->checkpoints()->where('challenge_digest', hash('sha256', $state))->first();
        if (! $checkpoint || $checkpoint->expires_at->isPast()) {
            return $this->back('expired');
        }

        $digest = hash('sha256', $token);
        if ($checkpoint->verified_at) {
            return $this->back($checkpoint->provider_token_digest === $digest ? 'saved' : 'verification_failed');
        }
        if (ShortlinkCheckpoint::where('provider_token_digest', $digest)->exists()) {
            return $this->back('verification_failed');
        }

        $event = $this->provider->verify($token, $settings->provider_api_key ?? '', $session->configuration['provider_link_id']);
        if ($event !== 'checkpoint_completed') {
            $this->record($session, $event);

            return $this->back($event);
        }

        try {
            $saved = DB::transaction(function () use ($session, $checkpoint, $digest): bool {
                $settings = ShortlinkSetting::lockForUpdate()->find(1);
                $locked = ShortlinkSession::lockForUpdate()->findOrFail($session->id);
                $current = $locked->checkpoints()->findOrFail($checkpoint->id);
                if (! $settings?->enabled || ! $this->active($locked)
                    || $current->challenge_digest !== $checkpoint->challenge_digest || $current->expires_at->isPast()
                    || $locked->ticket?->revoked_at || $locked->ticket?->expires_at->isPast()) {
                    return false;
                }

                if ($current->verified_at) {
                    return $current->provider_token_digest === $digest;
                }

                $completed = $this->completed($locked);
                if ($current->position !== $completed + 1
                    || (! $locked->ticket && $this->needsDiscord($locked, $completed))) {
                    return false;
                }

                $current->update(['provider_token_digest' => $digest, 'verified_at' => now()]);
                $this->record($locked, 'checkpoint_completed');
                if ($current->position === $locked->configuration['ticket_checkpoints']
                    && ! $this->needsDiscord($locked, $current->position)) {
                    $this->issueTicket($locked);
                }

                return true;
            }, 3);
        } catch (UniqueConstraintViolationException) {
            return $this->back('verification_failed');
        }

        return $this->back($saved ? 'saved' : 'verification_failed');
    }

    public function authorizeDiscord(Request $request): RedirectResponse
    {
        $session = $this->session($request);
        if (! ShortlinkSetting::find(1)?->enabled || ! $this->active($session)
            || $session->ticket || ! $this->needsDiscord($session, $this->completed($session))) {
            return $this->back('discord_required');
        }
        if (! $this->discord->configured()) {
            return $this->back('discord_unavailable');
        }

        $state = Str::random(64);
        $request->session()->put('shortlink.discord', [
            'state' => hash('sha256', $state),
            'session' => $session->id,
            'expires' => now()->addMinutes(10)->timestamp,
        ]);

        return redirect()->away('https://discord.com/oauth2/authorize?'.http_build_query([
            'client_id' => config('discord.application_id'),
            'response_type' => 'code',
            'scope' => 'identify',
            'redirect_uri' => route('shortlink.discord.callback'),
            'state' => $state,
        ], encoding_type: PHP_QUERY_RFC3986), 303);
    }

    public function discordCallback(Request $request): RedirectResponse
    {
        $state = $request->query('state');
        $code = $request->query('code');
        $session = $this->session($request);
        $saved = $request->session()->get('shortlink.discord');
        if (! is_string($state) || strlen($state) !== 64 || ! is_array($saved)
            || ! hash_equals($saved['state'], hash('sha256', $state))
            || $saved['expires'] <= now()->timestamp || $saved['session'] !== $session?->id) {
            return $this->back('discord_retry');
        }

        $request->session()->forget('shortlink.discord');
        if (! is_string($code) || $code === '' || strlen($code) > 512
            || ! ShortlinkSetting::find(1)?->enabled || ! $this->active($session)
            || $session->ticket || ! $this->needsDiscord($session, $this->completed($session))) {
            return $this->back('discord_retry');
        }

        if (! $this->discord->inviteMatchesGuild($session->configuration['discord_invite_url'])) {
            return $this->back('discord_unavailable');
        }

        $result = $this->discord->join($code);
        if ($result !== 'discord_joined') {
            return $this->back($result);
        }

        $issued = DB::transaction(function () use ($session): bool {
            $settings = ShortlinkSetting::lockForUpdate()->find(1);
            $locked = ShortlinkSession::lockForUpdate()->find($session->id);
            if (! $settings?->enabled || ! $this->active($locked) || $locked->ticket
                || ! $this->needsDiscord($locked, $this->completed($locked))) {
                return false;
            }

            $this->issueTicket($locked);

            return true;
        }, 3);

        return $this->back($issued ? 'discord_joined' : 'discord_retry');
    }

    public function download(Request $request): RedirectResponse
    {
        $session = $this->session($request);
        $url = DB::transaction(function () use ($session): ?string {
            $settings = ShortlinkSetting::lockForUpdate()->find(1);
            if (! $settings?->enabled || ! $session) {
                return null;
            }

            $locked = ShortlinkSession::lockForUpdate()->find($session->id);
            $ticket = $locked?->ticket()->lockForUpdate()->first();
            if (! $this->active($locked) || ! $ticket || $ticket->revoked_at || $ticket->expires_at->isPast()
                || $locked->checkpoints()->whereNotNull('verified_at')->count() !== $this->total($locked)
                || ! WorkinkService::isDownloadUrl($locked->configuration['download_url'])) {
                return null;
            }

            $this->record($locked, 'download_clicked');

            return $locked->configuration['download_url'];
        }, 3);

        return $url ? redirect()->away($url, 303) : $this->back('download_locked');
    }

    private function session(Request $request): ?ShortlinkSession
    {
        $cookie = $request->cookie(self::COOKIE);

        return is_string($cookie) ? ShortlinkSession::where('session_digest', hash('sha256', $cookie))->first() : null;
    }

    private function active(?ShortlinkSession $session): bool
    {
        return $session && ! $session->revoked_at && $session->expires_at->isFuture();
    }

    private function completed(ShortlinkSession $session): int
    {
        return $session->checkpoints()->whereNotNull('verified_at')->count();
    }

    private function needsDiscord(ShortlinkSession $session, int $completed): bool
    {
        return filled($session->configuration['discord_invite_url'] ?? null)
            && $completed >= $session->configuration['ticket_checkpoints'];
    }

    private function issueTicket(ShortlinkSession $session): void
    {
        if ($session->ticket()->exists()) {
            return;
        }
        $config = $session->configuration;
        $games = array_values(array_filter(array_map('intval', $config['game_ids'] ?? [])));
        if (! $games || Game::whereIn('id', $games)->count() !== count($games)) {
            throw new \RuntimeException('Free Access package has no valid game configuration.');
        }
        [$license, $plain] = app(LicenseService::class)->issueFreeAccess([
            'label' => $config['package_name'].' · Free Access',
            'member_name' => $config['default_name'],
            'duration_seconds' => (int) $config['ticket_minutes'] * 60,
            'game_ids' => $games,
        ], $config['package_name'], $session->id);
        $marker = Str::random(48);
        $session->ticket()->create([
            'ticket_digest' => hash('sha256', $marker),
            'encrypted_ticket' => null,
            'key_hint' => 'ACCESS-VERIFIED',
            'name' => $config['default_name'],
            'package_name' => $config['package_name'],
            'license_key_id' => $license->id,
            'expires_at' => $session->expires_at,
        ]);
        $this->record($session, 'license_issued');
    }

    private function total(ShortlinkSession $session): int
    {
        return $session->configuration['ticket_checkpoints'] + $session->configuration['download_checkpoints'];
    }

    private function record(ShortlinkSession $session, string $event): void
    {
        ShortlinkActivity::create(['shortlink_session_id' => $session->id, 'event' => $event]);
    }

    private function back(string $status): RedirectResponse
    {
        return redirect()->route('shortlink.free', status: 303)->with('shortlink_status', $status);
    }
}