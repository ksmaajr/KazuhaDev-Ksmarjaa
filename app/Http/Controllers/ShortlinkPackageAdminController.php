<?php

namespace App\Http\Controllers;

use App\Models\ShortlinkPackage;
use App\Models\ShortlinkSetting;
use App\Services\WorkinkService;
use App\Services\ShortlinkDiscordService;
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
        ]);
    }

    public function store(Request $request, WorkinkService $provider): RedirectResponse
    {
        $data = $this->validated($request);
        $settings = ShortlinkSetting::find(1);
        if (! $settings?->provider_api_key) {
            throw ValidationException::withMessages(['provider_api_key' => 'Configure the Work.ink API key in Provider Settings first.']);
        }
        if (! WorkinkService::isDownloadUrl($data['download_url'])) {
            throw ValidationException::withMessages(['download_url' => 'Enter a valid HTTPS download URL without embedded credentials.']);
        }
        if (! empty($data['discord_invite_url']) && ! ShortlinkDiscordService::inviteCode($data['discord_invite_url'])) {
            throw ValidationException::withMessages(['discord_invite_url' => 'Use a valid Discord invite URL.']);
        }
        $link = $provider->createAccessLink($settings->provider_api_key);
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
        if (! WorkinkService::isDownloadUrl($data['download_url'])) {
            throw ValidationException::withMessages(['download_url' => 'Enter a valid HTTPS download URL without embedded credentials.']);
        }
        if (! empty($data['discord_invite_url']) && ! ShortlinkDiscordService::inviteCode($data['discord_invite_url'])) {
            throw ValidationException::withMessages(['discord_invite_url' => 'Use a valid Discord invite URL.']);
        }
        $package->update($data);

        return back()->with('success', 'Free Access package saved.');
    }

    public function toggle(ShortlinkPackage $package): RedirectResponse
    {
        $package->update(['enabled' => ! $package->enabled]);

        return back()->with('success', 'Package visibility updated.');
    }

    public function destroy(ShortlinkPackage $package): RedirectResponse
    {
        // Package deletion intentionally never deletes provider links, sessions, or issued tickets.
        $package->delete();

        return back()->with('success', 'Package deleted. Existing links and active sessions were preserved.');
    }

    private function validated(Request $request, ?ShortlinkPackage $package = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'enabled' => ['sometimes', 'boolean'],
            'ticket_checkpoints' => ['required', 'integer', 'between:1,20'],
            'download_checkpoints' => ['required', 'integer', 'between:0,20'],
            'session_minutes' => ['required', 'integer', 'between:5,10080'],
            'ticket_minutes' => ['required', 'integer', 'between:5,10080'],
            'default_name' => ['required', 'string', 'max:100'],
            'download_url' => ['required', 'url:https', 'max:2048'],
            'application_name' => ['nullable', 'string', 'max:100'],
            'application_version' => ['nullable', 'string', 'max:60'],
            'download_button' => ['required', 'string', 'max:40'],
            'discord_invite_url' => ['nullable', 'url:https', 'max:255'],
        ]);
    }
}
