<?php

namespace App\Http\Controllers;

use App\Services\DiscordJoinService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DiscordJoinController extends Controller
{
    public function index(Request $request): View
    {
        $filter = $request->validate(['status' => ['nullable', Rule::in(array_keys(DiscordJoinService::STATUSES))]]);
        $status = $filter['status'] ?? 'pending';
        $applications = DB::table('discord_join_applications')->where('status', $status)->latest('submitted_at')->paginate(15)->withQueryString();

        return view('discord-join-applications', ['applications' => $applications, 'status' => $status, 'statuses' => DiscordJoinService::STATUSES]);
    }

    public function update(Request $request, int $application, DiscordJoinService $service): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', Rule::in(['approved', 'revision', 'rejected'])],
            'note' => ['nullable', 'string', 'max:500'],
            'version' => ['required', 'integer', 'min:1'],
        ]);

        if (! $service->review($application, (int) $data['version'], $request->user()->id, $data['decision'], $data['note'] ?? null)) {
            return redirect()->route('discord.join.index')->withErrors(['application' => 'Aplikasi berubah atau sudah direview. Muat ulang antrean.']);
        }

        return redirect()->route('discord.join.index')->with('success', 'Keputusan aplikasi tersimpan.');
    }
}
