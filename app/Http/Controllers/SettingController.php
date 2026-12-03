<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateSettingRequest;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SettingController extends Controller
{
    public function edit(): View
    {
        return view('settings', ['publicUrl' => Setting::valueFor('public_url', config('app.url')), 'interval' => Setting::valueFor('heartbeat_interval', '60'), 'whatsapp' => Setting::valueFor('whatsapp_number'), 'logoPath' => Setting::valueFor('site_logo')]);
    }

    public function update(UpdateSettingRequest $request): RedirectResponse
    {
        if ($request->hasFile('logo')) {
            $old = Setting::valueFor('site_logo');
            if ($old && Storage::disk('local')->exists($old)) {
                Storage::disk('local')->delete($old);
            }

            Setting::updateOrCreate(['name' => 'site_logo'], ['value' => $request->file('logo')->store('brand', 'local')]);
        }

        foreach ($request->safe()->except('logo') as $name => $value) {
            Setting::updateOrCreate(['name' => $name], ['value' => $name === 'public_url' ? rtrim($value, '/') : (string) $value]);
        }

        return redirect()->route('settings')->with('success', 'Pengaturan endpoint berhasil disimpan.');
    }

    public function logo(): BinaryFileResponse
    {
        $path = Setting::valueFor('site_logo');
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return response()->file(Storage::disk('local')->path($path), ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'public, max-age=3600']);
    }

    public function updateLogo(Request $request): RedirectResponse
    {
        $request->validate(['logo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp,svg', 'max:5120']]);

        $old = Setting::valueFor('site_logo');
        if ($old && Storage::disk('local')->exists($old)) {
            Storage::disk('local')->delete($old);
        }

        Setting::updateOrCreate(['name' => 'site_logo'], ['value' => $request->file('logo')->store('brand', 'local')]);

        return back()->with('success', 'Logo website diperbarui.');
    }
}
