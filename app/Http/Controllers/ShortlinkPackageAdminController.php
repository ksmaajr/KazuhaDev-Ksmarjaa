<?php

namespace App\Http\Controllers;

use App\Models\ShortlinkPackage;
use App\Models\ShortlinkSetting;
use App\Services\WorkinkService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ShortlinkPackageAdminController extends Controller
{
    public function index(): View
    {
        return view('shortlink-packages', [
            'packages' => ShortlinkPackage::orderBy('sort_order')->orderBy('id')->get(),
            'games' => \App\Models\Game::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, WorkinkService $provider): RedirectResponse
    {
        $data = $this->validated($request);
        $settings = ShortlinkSetting::find(1);
        if (! $settings?->provider_api_key) {
            throw ValidationException::withMessages(['provider_api_key' => 'Configure the Work.ink API key in Provider Settings first.']);
        }
        $link = $provider->createAccessLink($settings->provider_api_key, $data['name'], (int) $data['session_minutes']);
        if (isset($link['error'])) {
            throw ValidationException::withMessages(['name' => 'Work.ink could not create a package link. Check provider settings and try again.']);
        }
        $data['provider_link_url'] = $link['url'];
        $data['provider_link_id'] = $link['id'];
        $data['sort_order'] = (ShortlinkPackage::max('sort_order') ?? -1) + 1;
        ShortlinkPackage::create($data);

        return back()->with('success', 'Free Access package created.');
    }

    public function update(Request $request, ShortlinkPackage $package): RedirectResponse
    {
        $data = $this->validated($request, $package);
        $package->update($data);

        return back()->with('success', 'Free Access package saved.');
    }

    public function toggle(ShortlinkPackage $package): RedirectResponse
    {
        $package->update(['enabled' => ! $package->enabled]);

        return redirect()->route('shortlink.packages')->with('success', 'Package visibility updated.');
    }

    public function destroy(ShortlinkPackage $package): RedirectResponse
    {
        DB::transaction(function () use ($package): void {
            // Revoke every session created from this package so deleted packages
            // cannot remain visible or usable in an already-open browser session.
            $sessions = \App\Models\ShortlinkSession::query()
                ->where('configuration->package_id', $package->id)
                ->lockForUpdate()
                ->get(['id']);

            if ($sessions->isNotEmpty()) {
                $sessionIds = $sessions->pluck('id');
                \App\Models\ShortlinkDownloadTicket::query()
                    ->whereIn('shortlink_session_id', $sessionIds)
                    ->whereNull('revoked_at')
                    ->update(['revoked_at' => now()]);

                \App\Models\ShortlinkSession::query()
                    ->whereIn('id', $sessionIds)
                    ->whereNull('revoked_at')
                    ->update(['revoked_at' => now()]);
            }

            $package->delete();
        });

        return redirect()->route('shortlink.packages')->with('success', 'Package deleted. Its active sessions and issued access keys have been revoked.');
    }

    private function validated(Request $request, ?ShortlinkPackage $package = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'enabled' => ['sometimes', 'boolean'],
            'ticket_checkpoints' => ['required', 'integer', 'between:1,20'],
            'download_checkpoints' => ['required', 'integer', 'between:0,20'],
            'session_duration.hours' => ['required', 'integer', 'between:0,168'],
            'session_duration.minutes' => ['required', 'integer', 'between:0,59'],
            'ticket_duration.hours' => ['required', 'integer', 'between:0,168'],
            'ticket_duration.minutes' => ['required', 'integer', 'between:0,59'],
            'default_name' => ['required', 'string', 'max:100'],
            'game_ids' => ['required', 'array', 'min:1', 'max:100'],
            'game_ids.*' => ['required', 'integer', 'distinct', 'exists:games,id'],
            'application_name' => ['nullable', 'string', 'max:100'],
            'application_version' => ['nullable', 'string', 'max:60'],
        ]);

        foreach (['session_duration' => 'session_minutes', 'ticket_duration' => 'ticket_minutes'] as $field => $column) {
            $minutes = ((int) $data[$field]['hours'] * 60) + (int) $data[$field]['minutes'];
            if ($minutes < 5 || $minutes > 10080) {
                throw ValidationException::withMessages([$field.'.minutes' => 'Durasi harus antara 5 menit dan 168 jam.']);
            }
            $data[$column] = $minutes;
            unset($data[$field]);
        }

        return $data;
    }
}