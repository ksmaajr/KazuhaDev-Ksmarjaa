<?php

namespace App\Http\Controllers;

use App\Models\Game;
use App\Models\LicenseEvent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ToolUpdateController extends Controller
{
    public function index(Request $request): View
    {
        $recent = LicenseEvent::query()->where('action', 'discord_tool_update')->latest('id')->limit(120)->get(['metadata']);

        return view('tool-updates', [
            'games' => Game::orderBy('name')->get(['id', 'name', 'release_version']),
            'versions' => $recent->groupBy('metadata.game_id')->map(fn ($events) => $events
                ->pluck('metadata.version')->filter()->unique()->take(12)->values()->all()),
            'selectedGame' => $request->integer('game'),
            'updates' => LicenseEvent::query()->where('action', 'discord_tool_update')
                ->leftJoin('discord_deliveries as delivery', 'delivery.event_id', '=', 'license_events.id')
                ->latest('license_events.id')->paginate(10, ['license_events.*', 'delivery.status as delivery_status', 'delivery.message_id']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'game_id' => ['required', 'integer', 'exists:games,id'],
            'version' => ['required', 'string', 'max:50', 'regex:/\A[A-Za-z0-9][A-Za-z0-9 ._+\-]*\z/'],
            'type' => ['required', Rule::in(['maintenance', 'release', 'restored'])],
            'title' => ['required', 'string', 'max:100'],
            'details' => ['required', 'string', 'max:1200'],
            'impact' => ['nullable', 'string', 'max:400'],
            'starts_at' => ['nullable', 'required_with:ends_at', 'date_format:Y-m-d\TH:i'],
            'ends_at' => ['nullable', 'date_format:Y-m-d\TH:i', 'after:starts_at'],
            'request_id' => ['required', 'uuid'],
            'confirm' => ['accepted'],
        ]);

        DB::transaction(function () use ($data, $request): void {
            $game = Game::whereKey($data['game_id'])->lockForUpdate()->firstOrFail();
            if (LicenseEvent::where('action', 'discord_tool_update')->where('metadata->game_id', $game->id)
                ->where('metadata->request_id', $data['request_id'])->exists()) {
                return;
            }

            if ($data['type'] === 'release') {
                $game->update(['release_version' => $data['version']]);
            }

            LicenseEvent::create(['action' => 'discord_tool_update', 'user_id' => $request->user()->id,
                'metadata' => collect($data)->only(['request_id', 'type', 'version', 'title', 'details', 'impact', 'starts_at', 'ends_at'])->all()
                    + ['game_id' => $game->id, 'game' => $game->name]]);
        }, 3);

        return redirect()->route('tools.updates.index', ['game' => $data['game_id']])
            ->with('success', 'Update saved and queued for Discord.');
    }
}
