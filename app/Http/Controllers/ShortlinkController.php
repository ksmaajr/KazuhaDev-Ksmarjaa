<?php

namespace App\Http\Controllers;

use App\Models\ShortlinkActivity;
use App\Models\ShortlinkCheckpoint;
use App\Models\ShortlinkSession;
use App\Models\ShortlinkSetting;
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

    public function __construct(private WorkinkService $provider) {}

    public function show(Request $request): Response
    {
        $settings = ShortlinkSetting::find(1);
        abort_unless($settings?->enabled, 404);

        $session = $this->session($request);
        $origin = WorkinkService::downloadOrigin($settings->download_url ?? '');
        $available = $origin !== null;
        $request->attributes->set('shortlink_download_origin', $origin);
        $active = $available && $this->active($session);
        $configuration = $active ? $session->configuration : $settings?->only([
            'ticket_checkpoints', 'download_checkpoints', 'ticket_minutes', 'package_name',
            'application_name', 'application_version', 'download_button',
        ]) ?? [];
        $completed = $active ? $session->checkpoints()->whereNotNull('verified_at')->count() : 0;
        $ticket = $active ? $session->ticket : null;
        $ticketActive = $ticket && ! $ticket->revoked_at && $ticket->expires_at->isFuture();

        return response()->view('shortlink-free', compact(
            'available', 'active', 'session', 'configuration', 'completed', 'ticket', 'ticketActive'
        ));
    }

    public function start(Request $request): RedirectResponse
    {
        $challenge = Str::random(64);
        $cookie = Str::random(64);
        $existing = $this->session($request);
        [$session, $newSessionMinutes, $checkpointStarted, $status] = DB::transaction(function () use ($existing, $cookie, $challenge): array {
            $settings = ShortlinkSetting::lockForUpdate()->find(1);
            if (! $settings?->enabled || ! WorkinkService::isDownloadUrl($settings->download_url ?? '')) {
                return [null, null, false, 'disabled'];
            }

            $session = $existing ? ShortlinkSession::lockForUpdate()->find($existing->id) : null;
            $newSessionMinutes = null;
            if (! $this->active($session)) {
                if ($session && ! $session->revoked_at && $session->expires_at->isPast()) {
                    ShortlinkActivity::firstOrCreate([
                        'shortlink_session_id' => $session->id, 'event' => 'session_expired',
                    ]);
                }
                $newSessionMinutes = $settings->session_minutes;
                $session = ShortlinkSession::create([
                    'session_digest' => hash('sha256', $cookie),
                    'configuration' => $settings->only([
                        'provider_link_id', 'provider_link_url', 'ticket_checkpoints',
                        'download_checkpoints', 'ticket_minutes', 'default_name', 'package_name',
                        'download_url', 'application_name', 'application_version', 'download_button',
                    ]),
                    'expires_at' => now()->addMinutes($newSessionMinutes),
                ]);
            }
            if ($session->ticket?->revoked_at || $session->ticket?->expires_at->isPast()) {
                return [$session, null, false, 'download_locked'];
            }

            $position = $session->checkpoints()->whereNotNull('verified_at')->count() + 1;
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

                $current->update(['provider_token_digest' => $digest, 'verified_at' => now()]);
                $this->record($locked, 'checkpoint_completed');

                $config = $locked->configuration;
                if ($current->position === $config['ticket_checkpoints']) {
                    $key = 'FREE-'.Str::random(32);
                    $locked->ticket()->create([
                        'ticket_digest' => hash('sha256', $key),
                        'encrypted_ticket' => $key,
                        'key_hint' => 'FREE-…'.substr($key, -6),
                        'name' => $config['default_name'],
                        'package_name' => $config['package_name'],
                        'expires_at' => now()->addMinutes($config['ticket_minutes']),
                    ]);
                    $this->record($locked, 'ticket_issued');
                }

                return true;
            }, 3);
        } catch (UniqueConstraintViolationException) {
            return $this->back('verification_failed');
        }

        return $this->back($saved ? 'saved' : 'verification_failed');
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
