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

    public function save(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'enabled' => ['required', 'boolean'],
            'provider_api_key' => ['nullable', 'string', 'max:512', 'regex:/^[!-~]+$/D'],
            'download_url' => ['required_if:enabled,1', 'nullable', 'url:https', 'max:2048'],
            'download_button' => ['required', 'string', 'max:40'],
            'discord_invite_url' => ['nullable', 'url:https', 'max:255'],
        ]);

        if (! empty($data['download_url']) && ! WorkinkService::isDownloadUrl($data['download_url'])) {
            throw ValidationException::withMessages(['download_url' => 'Enter a valid HTTPS download URL without embedded credentials.']);
        }
        if (! empty($data['discord_invite_url']) && ! ShortlinkDiscordService::inviteCode($data['discord_invite_url'])) {
            throw ValidationException::withMessages(['discord_invite_url' => 'Use a valid Discord invite URL.']);
        }

        DB::transaction(function () use ($data): void {
            ShortlinkSetting::query()->insertOrIgnore(['id' => 1, 'created_at' => now(), 'updated_at' => now()]);
            $settings = ShortlinkSetting::lockForUpdate()->findOrFail(1);
            $storedKey = $settings->provider_api_key;
            $apiKey = filled($data['provider_api_key'] ?? null) ? $data['provider_api_key'] : $storedKey;
            $keyChanged = $apiKey !== $storedKey;
            $settings->enabled = (bool) $data['enabled'];
            $settings->download_url = $data['download_url'] ?? null;
            $settings->download_button = $data['download_button'];
            $settings->discord_invite_url = $data['discord_invite_url'] ?? null;
            if ($keyChanged) {
                $settings->provider_api_key = $apiKey;
            }

            if ($settings->enabled && ! $apiKey) {
                throw ValidationException::withMessages([
                    'provider_api_key' => __('Enter a Work.ink API key before enabling Free Access.'),
                ]);
            }

            if (! $settings->enabled || $keyChanged) {
                $revokedAt = now();
                $sessionIds = ShortlinkSession::whereNull('revoked_at')
                    ->where('expires_at', '>', $revokedAt)->pluck('id');
                ShortlinkSession::whereIn('id', $sessionIds)->update(['revoked_at' => $revokedAt]);
                ShortlinkDownloadTicket::whereIn('shortlink_session_id', $sessionIds)
                    ->whereNull('revoked_at')->update(['revoked_at' => $revokedAt]);
            }

            $settings->save();
        });

        return redirect()->route('shortlink.settings')->with('success', 'Provider settings saved.');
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
