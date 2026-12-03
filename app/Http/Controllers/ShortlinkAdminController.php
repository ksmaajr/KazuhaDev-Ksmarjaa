<?php

namespace App\Http\Controllers;

use App\Models\ShortlinkActivity;
use App\Models\ShortlinkDownloadTicket;
use App\Models\ShortlinkSession;
use App\Models\ShortlinkSetting;
use App\Services\ShortlinkDiscordService;
use App\Services\WorkinkService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ShortlinkAdminController extends Controller
{
    public function overview(Request $request): View
    {
        $filters = $request->validate([
            'period' => ['nullable', Rule::in(['today', 'yesterday', 'week', 'month', 'all', 'custom'])],
            'from' => ['required_if:period,custom', 'nullable', 'date_format:Y-m-d'],
            'to' => ['required_if:period,custom', 'nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);
        $period = $filters['period'] ?? 'week';
        $today = now()->startOfDay();
        [$from, $until] = match ($period) {
            'today' => [$today->copy(), $today->copy()->addDay()],
            'yesterday' => [$today->copy()->subDay(), $today->copy()],
            'week' => [$today->copy()->subDays(6), $today->copy()->addDay()],
            'month' => [$today->copy()->subDays(29), $today->copy()->addDay()],
            'custom' => [Carbon::parse($filters['from']), Carbon::parse($filters['to'])->addDay()],
            'all' => [null, null],
        };
        $events = ShortlinkActivity::query()
            ->when($from, fn ($query) => $query->where('created_at', '>=', $from)->where('created_at', '<', $until));
        $totals = (clone $events)->selectRaw('event, COUNT(*) AS total')->groupBy('event')->pluck('total', 'event');
        $started = (clone $events)->where('event', 'verification_started')->distinct()->count('shortlink_session_id');
        $converted = (clone $events)->where('event', 'ticket_issued')->whereIn('shortlink_session_id',
            (clone $events)->where('event', 'verification_started')->select('shortlink_session_id')
        )->distinct()->count('shortlink_session_id');
        $verified = (clone $events)->where('event', 'checkpoint_completed')->whereIn('shortlink_session_id',
            (clone $events)->where('event', 'verification_started')->select('shortlink_session_id')
        )->distinct()->count('shortlink_session_id');
        $tickets = ShortlinkDownloadTicket::query()
            ->when($from, fn ($query) => $query->where('created_at', '>=', $from)->where('created_at', '<', $until))
            ->whereNull('revoked_at');
        $metrics = [
            'Total Clicks' => $totals->get('verification_started', 0),
            'Unique Sessions' => $started,
            'Completed Checkpoints' => $totals->get('checkpoint_completed', 0),
            'Generated Download Keys' => $totals->get('ticket_issued', 0),
            'Active Keys' => (clone $tickets)->where('expires_at', '>', now())->count(),
            'Expired Keys' => (clone $tickets)->where('expires_at', '<=', now())->count(),
            'Download Clicks' => $totals->get('download_clicked', 0),
            'Conversion Rate' => ($started ? number_format($converted / $started * 100, 1) : '0.0').'%',
        ];
        $recent = (clone $events)->latest('id')->limit(12)->get();
        $errors = (clone $events)->whereIn('event', ['provider_unavailable', 'provider_unauthorized', 'verification_failed'])
            ->latest('id')->limit(5)->get();
        $trendStart = ($until ?? $today->copy()->addDay())->copy()->subDays(31);
        $days = (clone $events)->where('created_at', '>=', $trendStart)
            ->whereIn('event', ['verification_started', 'ticket_issued'])
            ->selectRaw('DATE(created_at) AS day, event, COUNT(*) AS total')
            ->groupByRaw('DATE(created_at), event')->orderBy('day')->get()->groupBy('day');
        $trend = [];
        $trendEnd = $until ?? $today->copy()->addDay();
        $cursor = $from && $from->greaterThan($trendStart) ? $from->copy() : $trendStart;
        for (; $cursor->lessThan($trendEnd); $cursor->addDay()) {
            $day = $cursor->toDateString();
            $trend[$day] = ($days->get($day) ?? collect())->pluck('total', 'event');
        }
        $settings = ShortlinkSetting::find(1);

        return view('shortlink-overview', compact('metrics', 'recent', 'errors', 'trend', 'settings', 'period', 'started', 'verified', 'converted'));
    }

    public function keys(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['active', 'expired', 'revoked'])],
            'sort' => ['nullable', Rule::in(['newest', 'oldest', 'expiry'])],
        ]);
        $query = ShortlinkDownloadTicket::query();
        if (! empty($filters['q'])) {
            $term = '%'.$filters['q'].'%';
            $query->where(fn ($query) => $query->whereLike('name', $term)->orWhereLike('package_name', $term)->orWhereLike('key_hint', $term));
        }
        match ($filters['status'] ?? '') {
            'active' => $query->whereNull('revoked_at')->where('expires_at', '>', now()),
            'expired' => $query->whereNull('revoked_at')->where('expires_at', '<=', now()),
            'revoked' => $query->whereNotNull('revoked_at'),
            default => null,
        };
        match ($filters['sort'] ?? 'newest') {
            'oldest' => $query->oldest('id'),
            'expiry' => $query->orderBy('expires_at')->orderBy('id'),
            default => $query->latest('id'),
        };
        $tickets = $query->paginate(20)->withQueryString();

        return view('shortlink-keys', compact('tickets'));
    }

    public function detail(ShortlinkDownloadTicket $ticket): View
    {
        $session = ShortlinkSession::findOrFail($ticket->shortlink_session_id);
        $checkpoints = $session->checkpoints()->whereNotNull('verified_at')->orderBy('position')->get();
        $downloads = ShortlinkActivity::where('shortlink_session_id', $session->id)->where('event', 'download_clicked')
            ->latest('id')->paginate(20);

        return view('shortlink-ticket', compact('ticket', 'session', 'checkpoints', 'downloads'));
    }

    public function revoke(ShortlinkDownloadTicket $ticket): RedirectResponse
    {
        DB::transaction(function () use ($ticket): void {
            $session = ShortlinkSession::lockForUpdate()->findOrFail($ticket->shortlink_session_id);
            $updated = ShortlinkDownloadTicket::whereKey($ticket->id)->whereNull('revoked_at')->update(['revoked_at' => now()]);
            if ($updated) {
                ShortlinkActivity::create(['shortlink_session_id' => $session->id, 'event' => 'ticket_revoked']);
            }
        }, 3);

        return back()->with('success', 'Download key revoked.');
    }

    public function expiry(Request $request, ShortlinkDownloadTicket $ticket): RedirectResponse
    {
        $minutes = $this->durationMinutes($request, 'validity', 'minutes', 1);
        DB::transaction(function () use ($ticket, $minutes): void {
            $session = ShortlinkSession::lockForUpdate()->findOrFail($ticket->shortlink_session_id);
            $updated = ShortlinkDownloadTicket::whereKey($ticket->id)->whereNull('revoked_at')
                ->update(['expires_at' => now()->addMinutes($minutes)]);
            if ($updated) {
                ShortlinkActivity::create(['shortlink_session_id' => $session->id, 'event' => 'ticket_expiry_updated']);
            }
        }, 3);

        return back()->with('success', 'Download key expiry updated.');
    }

    public function settings(): View
    {
        return view('shortlink-settings', [
            'settings' => ShortlinkSetting::find(1),
        ]);
    }

    public function save(Request $request, WorkinkService $provider, ShortlinkDiscordService $discord): RedirectResponse
    {
        $credentials = $request->validate([
            'enabled' => ['required', 'boolean'],
            'provider_api_key' => ['nullable', 'string', 'max:512', 'regex:/^[!-~]+$/D'],
            'existing_workink_url' => ['nullable', 'required_with:existing_workink_id', 'url:https', 'max:255'],
            'existing_workink_id' => ['nullable', 'required_with:existing_workink_url', 'regex:/^[1-9][0-9]{0,19}$/D'],
            'ticket_checkpoints' => ['required', 'integer', 'between:1,20'],
            'download_checkpoints' => ['required', 'integer', 'between:0,20'],
            'default_name' => ['required', 'string', 'max:100'],
            'package_name' => ['required', 'string', 'max:100'],
            'discord_invite_url' => ['nullable', 'string', 'max:255'],
            'download_url' => ['nullable', 'required_if:enabled,1', 'url:https', 'max:2048'],
            'application_name' => ['nullable', 'string', 'max:100'],
            'application_version' => ['nullable', 'string', 'max:60'],
            'download_button' => ['required', 'string', 'max:40'],
        ]);
        $credentials['session_minutes'] = $this->durationMinutes($request, 'session_duration', 'session_minutes', 5);
        $credentials['ticket_minutes'] = $this->durationMinutes($request, 'ticket_duration', 'ticket_minutes', 5);

        if (! empty($credentials['download_url']) && ! WorkinkService::isDownloadUrl($credentials['download_url'])) {
            throw ValidationException::withMessages(['download_url' => __('Enter a valid HTTPS download URL without embedded credentials.')]);
        }

        $existingUrl = $credentials['existing_workink_url'] ?? null;
        $existingId = $credentials['existing_workink_id'] ?? null;
        unset($credentials['existing_workink_url'], $credentials['existing_workink_id']);
        if ($existingUrl && ! WorkinkService::isLink($existingUrl)) {
            throw ValidationException::withMessages(['existing_workink_url' => __('Enter an existing Work.ink short link.')]);
        }

        $invite = $credentials['discord_invite_url'] ?? null;
        if ($invite && ! ShortlinkDiscordService::inviteCode($invite)) {
            throw ValidationException::withMessages(['discord_invite_url' => __('Use a Discord invite URL beginning with https://discord.gg/ or https://discord.com/invite/.')]);
        }

        DB::transaction(function () use ($credentials, $provider, $discord, $existingUrl, $existingId): void {
            ShortlinkSetting::query()->insertOrIgnore(['id' => 1, 'created_at' => now(), 'updated_at' => now()]);
            $settings = ShortlinkSetting::lockForUpdate()->findOrFail(1);
            $storedKey = $settings->provider_api_key;
            $apiKey = $credentials['provider_api_key'] ?? $storedKey;
            $keyChanged = $apiKey !== $storedKey;
            unset($credentials['provider_api_key']);
            if ($keyChanged) {
                $settings->provider_api_key = $apiKey;
                $settings->provider_link_url = null;
                $settings->provider_link_id = null;
            }

            $settings->fill($credentials);
            if ($existingUrl && $existingId) {
                $settings->provider_link_url = $existingUrl;
                $settings->provider_link_id = $existingId;
            }
            if ($settings->enabled && $settings->discord_invite_url
                && ($settings->isDirty(['enabled', 'discord_invite_url']))
                && ! $discord->inviteMatchesGuild($settings->discord_invite_url)) {
                throw ValidationException::withMessages([
                    'discord_invite_url' => __('The invite must be active and belong to the configured Discord server. Check the bot and OAuth settings.'),
                ]);
            }
            if ($settings->enabled && ! $apiKey) {
                throw ValidationException::withMessages(['provider_api_key' => __('Enter a Work.ink API key before enabling ShortLink.')]);
            }
            if ($settings->enabled && (! $settings->provider_link_id || ! WorkinkService::isLink($settings->provider_link_url ?? ''))) {
                $link = $provider->createAccessLink($apiKey);
                if (isset($link['error'])) {
                    $message = match ($link['error']) {
                        'authentication' => __('Work.ink rejected access. Check whether the Link API key is active and has permission to create links.'),
                        'rate_limit' => __('Work.ink is limiting link creation requests. Wait a few minutes and try again.'),
                        'connection' => __('The server could not connect to Work.ink. Try again later.'),
                        'unexpected_response' => __('Work.ink responded but did not return a supported link and ID. Check your Work.ink dashboard before retrying.'),
                        default => __('Work.ink could not create the link (:status).', ['status' => str_replace('http_', 'HTTP ', $link['error'])]),
                    };
                    throw ValidationException::withMessages(['provider_api_key' => $message]);
                }

                $settings->provider_link_url = $link['url'];
                $settings->provider_link_id = $link['id'];
            }

            if (! $settings->enabled || $settings->isDirty(['provider_api_key', 'provider_link_id', 'provider_link_url', 'download_url', 'discord_invite_url'])) {
                $revokedAt = now();
                ShortlinkSession::whereNull('revoked_at')->where('expires_at', '>', $revokedAt)->update(['revoked_at' => $revokedAt]);
                ShortlinkDownloadTicket::whereNull('revoked_at')->whereIn('shortlink_session_id',
                    ShortlinkSession::where('revoked_at', $revokedAt)->select('id')
                )->update(['revoked_at' => $revokedAt]);
            }
            $settings->save();
        });

        return redirect()->route('shortlink.settings')->with('success', 'ShortLink settings saved.');
    }

    private function durationMinutes(Request $request, string $field, string $legacyField, int $minimum): int
    {
        if (! $request->has($field) && $request->has($legacyField)) {
            $validated = $request->validate([$legacyField => ['required', 'integer', "between:$minimum,10080"]]);

            return (int) $validated[$legacyField];
        }

        $parts = $request->validate([
            $field.'.hours' => ['required', 'integer', 'between:0,168'],
            $field.'.minutes' => ['required', 'integer', 'between:0,59'],
        ])[$field];
        $total = (int) $parts['hours'] * 60 + (int) $parts['minutes'];
        if ($total < $minimum || $total > 10080) {
            throw ValidationException::withMessages([
                $field.'.minutes' => __('Enter a duration between :min minutes and 168 hours.', ['min' => $minimum]),
            ]);
        }

        return $total;
    }
}
