<?php

namespace App\Services;

use App\Http\Controllers\DiscordPublicationController;
use App\Models\LicenseEvent;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DiscordToolUpdateDelivery
{
    private const TYPES = [
        'maintenance' => ['service-status', '🛠 Scheduled Maintenance', 0xF59E0B],
        'release' => ['latest-releases', '🚀 New Release', 0x7C3AED],
        'restored' => ['service-status', '✅ Service Restored', 0x22C55E],
    ];

    public function __construct(private readonly DiscordBotService $bot, private readonly DiscordDeliveryTransport $transport) {}

    public function run(): int
    {
        if (DB::table('discord_deliveries as delivery')->join('license_events as event', 'event.id', '=', 'delivery.event_id')
            ->where('event.action', 'discord_tool_update')->where('delivery.status', 'retry')->where('delivery.retry_at', '>', now())->exists()) {
            return 0;
        }
        $events = LicenseEvent::query()->leftJoin('discord_deliveries as delivery', 'delivery.event_id', '=', 'license_events.id')
            ->where('license_events.action', 'discord_tool_update')
            ->where(fn ($query) => $query->whereNull('delivery.event_id')->orWhere(fn ($retry) => $retry->where('delivery.status', 'retry')->where('delivery.retry_at', '<=', now())))
            ->oldest('license_events.id')->limit(8)->get(['license_events.*']);
        if ($events->isEmpty()) {
            return 0;
        }

        $this->bot->identity();
        $verified = [];
        $delivered = 0;
        foreach ($events as $event) {
            $data = $event->metadata;
            [$destination, $label, $color] = self::TYPES[$data['type']];
            $channel = DiscordPublicationController::CHANNELS[$destination];
            if (! isset($verified[$channel])) {
                $response = $this->bot->request('GET', '/channels/'.$channel);
                $name = $response->json('name');
                if (! $response->successful() || $response->json('guild_id') !== config('discord.guild_id') || $response->json('type') !== 0
                    || ! is_string($name) || ($name !== $destination && ! str_ends_with($name, '・'.$destination))) {
                    throw new RuntimeException('Discord tool update destination could not be verified.');
                }
                $verified[$channel] = true;
            }

            $sections = ['**Game** · '.mb_substr($data['game'], 0, 100)."\n**Tools Version** · ".$data['version'], $data['details']];
            $window = [];
            if (! empty($data['impact'])) {
                $sections[] = "**Expected Impact**\n".$data['impact'];
            }
            foreach (['starts_at' => 'Starts', 'ends_at' => 'Ends'] as $key => $heading) {
                if (! empty($data[$key])) {
                    $timestamp = Carbon::createFromFormat('Y-m-d\TH:i', $data[$key], 'Asia/Jakarta')->timestamp;
                    $window[] = '**'.$heading.'** · <t:'.$timestamp.':F>';
                }
            }
            if ($window !== []) {
                $sections[] = implode("\n", $window);
            }
            $card = DiscordAnnouncementCard::make($label, $data['title'], $color, $sections, '<t:'.$event->created_at->timestamp.':f>', [
                ['type' => 2, 'style' => 5, 'label' => 'Member Portal', 'url' => route('member.login')],
            ]);
            $status = $this->transport->send($event->id, $channel, $card + [
                'nonce' => 'kz-tools-'.substr(hash('sha256', (string) $event->id), 0, 16),
                'enforce_nonce' => true,
            ]);
            if (! in_array($status, ['sent', 'already-claimed'], true)) {
                break;
            }
            $delivered += (int) ($status === 'sent');
        }

        return $delivered;
    }
}
