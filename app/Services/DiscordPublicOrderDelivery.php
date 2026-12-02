<?php

namespace App\Services;

use App\Models\LicenseEvent;
use App\Models\PurchaseOrder;
use App\Support\DiscordSettings;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DiscordPublicOrderDelivery
{
    public function __construct(private readonly DiscordBotService $bot, private readonly DiscordDeliveryTransport $transport) {}

    public function run(): int
    {
        $channel = config('discord.public_orders.channel_id');
        $since = config('discord.public_orders.since');
        if (! DiscordSettings::snowflake($channel) || ! is_string($since) || ! preg_match('/\A\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}\z/', $since)
            || DB::table('discord_public_order_deliveries')->where('status', 'retry')->where('retry_at', '>', now())->exists()) {
            return 0;
        }

        $events = LicenseEvent::query()->leftJoin('discord_public_order_deliveries as delivery', 'delivery.event_id', '=', 'license_events.id')
            ->where('license_events.action', 'order_paid')->where('license_events.created_at', '>=', $since)
            ->where(fn ($query) => $query->whereNull('delivery.event_id')->orWhere(fn ($retry) => $retry->where('delivery.status', 'retry')->where('delivery.retry_at', '<=', now())))
            ->orderBy('license_events.id')->limit(12)->get(['license_events.*']);
        if ($events->isEmpty()) {
            return 0;
        }

        $this->bot->identity();
        $destination = $this->bot->request('GET', '/channels/'.$channel);
        $name = $destination->json('name');
        $overwrites = $destination->json('permission_overwrites');
        $everyone = is_array($overwrites) ? collect($overwrites)->firstWhere('id', config('discord.guild_id')) : null;
        if (! $destination->successful() || $destination->json('guild_id') !== config('discord.guild_id') || $destination->json('type') !== 0
            || ! is_string($name) || ($name !== 'order-activity' && ! str_ends_with($name, '・order-activity'))
            || ($everyone['type'] ?? null) !== 0 || (((int) ($everyone['allow'] ?? 0)) & 1024) === 0
            || (((int) ($everyone['deny'] ?? 0)) & 1024) !== 0) {
            throw new RuntimeException('Kanal publik Order Activity tidak dapat diverifikasi.');
        }

        $sent = 0;
        foreach ($events as $event) {
            $number = $event->metadata['order_number'] ?? null;
            $order = is_string($number) ? PurchaseOrder::where('number', $number)
                ->where('gateway_mode', 'production')->where('gateway_status', 'completed')
                ->where('status', 'paid')->whereNotNull('verified_at')->whereNotNull('paid_at')
                ->whereNotNull('issued_license_id')->first(['purpose']) : null;
            if (! $order || ! in_array($order->purpose, ['purchase', 'renewal'], true)) {
                DB::table('discord_public_order_deliveries')->insertOrIgnore(['event_id' => $event->id, 'status' => 'skipped', 'created_at' => now(), 'updated_at' => now()]);

                continue;
            }

            $status = $this->transport->send($event->id, $channel, [
                'nonce' => 'kz-public-'.substr(hash('sha256', (string) $event->id), 0, 15),
                'enforce_nonce' => true,
                'allowed_mentions' => ['parse' => []],
                'embeds' => [[
                    'title' => 'Payment Verified',
                    'description' => $order->purpose === 'renewal' ? 'License Renewal' : 'New License Purchase',
                    'color' => 0x22C55E,
                    'footer' => ['text' => 'KazuhaDev · Order Activity'],
                ]],
            ], publicOrder: true);
            if ($status !== 'sent' && $status !== 'already-claimed') {
                break;
            }
            $sent += (int) ($status === 'sent');
        }

        return $sent;
    }
}
