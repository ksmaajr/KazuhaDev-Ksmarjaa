<?php

namespace App\Http\Controllers;

use App\Models\LicenseEvent;
use App\Services\DiscordAnnouncementCard;
use App\Services\DiscordBotService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

class DiscordPublicationController extends Controller
{
    public const CHANNELS = [
        'announcements' => '1577234834189717594',
        'product-updates' => '1577234845338308699',
        'latest-releases' => '1577234862237024306',
        'roadmap' => '1577234866662146091',
        'service-status' => '1577234864212676609',
    ];

    private const COLORS = ['information' => 0x3B82F6, 'release' => 0x7C3AED, 'maintenance' => 0xA855F7, 'incident' => 0xEF4444, 'recovery' => 0x22C55E];

    private const LABELS = ['information' => '📣 Announcement', 'release' => '🚀 Release', 'maintenance' => '🛠 Maintenance', 'incident' => '⚠️ Incident', 'recovery' => '✅ Service Restored'];

    public function create(): View
    {
        return view('discord-publication', ['channels' => array_keys(self::CHANNELS), 'types' => array_keys(self::COLORS)]);
    }

    public function store(Request $request, DiscordBotService $bot): RedirectResponse
    {
        $data = $request->validate([
            'channel' => ['required', Rule::in(array_keys(self::CHANNELS))],
            'type' => ['required', Rule::in(array_keys(self::COLORS))],
            'title' => ['required', 'string', 'max:100'],
            'indonesian' => ['required', 'string', 'max:1500'],
            'english' => ['required', 'string', 'max:1500'],
            'confirm' => ['accepted'],
        ]);
        $channel = self::CHANNELS[$data['channel']];
        try {
            $bot->identity();
            $resolved = $bot->request('GET', '/channels/'.$channel);
            $name = $resolved->json('name');
            if (! $resolved->successful() || $resolved->json('guild_id') !== config('discord.guild_id')
                || $resolved->json('type') !== 0 || ! is_string($name)
                || ($name !== $data['channel'] && ! str_ends_with($name, '・'.$data['channel']))) {
                throw new RuntimeException('Kanal publikasi berbeda dari konfigurasi.');
            }

            $card = DiscordAnnouncementCard::make(self::LABELS[$data['type']], $data['title'], self::COLORS[$data['type']], [
                "**English**\n".$data['english'],
                "**Indonesian**\n".$data['indonesian'],
            ], '<t:'.now()->timestamp.':f>');
            $notification = $bot->request('POST', '/channels/'.$channel.'/messages', $card + [
                'nonce' => 'kz-pub-'.substr(hash('sha256', json_encode($data, JSON_THROW_ON_ERROR)), 0, 18),
                'enforce_nonce' => true,
            ]);
            if (! $notification->successful()) {
                throw new RuntimeException('Discord menolak publikasi (HTTP '.$notification->status().').');
            }
        } catch (RuntimeException $error) {
            return redirect()->route('discord.publications.create')->withInput($request->except('confirm'))->withErrors(['publication' => $error->getMessage()]);
        }

        LicenseEvent::create(['user_id' => $request->user()->id, 'action' => 'discord_publication_sent',
            'metadata' => ['channel' => $data['channel'], 'message_id' => $notification->json('id'), 'type' => $data['type']]]);

        return redirect()->route('discord.publications.create')->with('success', 'Publikasi terkirim ke #'.$data['channel'].'.');
    }
}
