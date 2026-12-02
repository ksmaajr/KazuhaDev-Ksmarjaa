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
            ->whereIn('license_events.action', ['order_created', 'order_paid', 'payment_test_completed'])->where('license_events.created_at', '>=', $since)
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
            $pending = $event->action === 'order_created';
            $order = is_string($number) ? PurchaseOrder::where('number', $number)->first([
                'purpose', 'status', 'gateway_mode', 'gateway_status', 'verified_at', 'verified_by', 'paid_at', 'issued_license_id',
            ]) : null;
            $mode = $order?->gateway_mode ?? ($event->metadata['mode'] ?? null);
            if (! $order || ! in_array($order->purpose, ['purchase', 'renewal'], true) || ! $this->eligible($order, $event, $mode)) {
                DB::table('discord_public_order_deliveries')->insertOrIgnore(['event_id' => $event->id, 'status' => 'skipped', 'created_at' => now(), 'updated_at' => now()]);

                continue;
            }

            $sandbox = $mode === 'sandbox';
            $status = $this->transport->send($event->id, $channel, [
                'nonce' => 'kz-public-'.substr(hash('sha256', (string) $event->id), 0, 15),
                'enforce_nonce' => true,
                'allowed_mentions' => ['parse' => []],
                'embeds' => [[
                    'title' => $sandbox ? ($pending ? 'SANDBOX · Awaiting Payment' : 'SANDBOX · Simulation Complete')
                        : ($pending ? 'Awaiting Payment' : 'Payment Verified'),
                    'description' => $order->purpose === 'renewal' ? 'License Renewal' : 'New License Purchase',
                    'color' => $sandbox ? 0xA855F7 : ($pending ? 0xF59E0B : 0x22C55E),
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

    private function eligible(PurchaseOrder $order, LicenseEvent $event, mixed $mode): bool
    {
        if (! in_array($mode, ['production', 'sandbox'], true)) {
            return false;
        }
        if ($event->action === 'order_created') {
            return $order->status === 'pending' && in_array($order->gateway_status, [null, 'creating', 'pending'], true);
        }

        if ($mode === 'sandbox') {
            return $event->action === 'payment_test_completed' && $order->gateway_mode === 'sandbox'
                && $order->gateway_status === 'completed' && $order->status === 'paid'
                && $order->verified_at && $order->paid_at && $order->issued_license_id;
        }

        return $event->action === 'order_paid' && $order->status === 'paid' && $order->verified_at && $order->paid_at && $order->issued_license_id
            && ($order->gateway_status === 'completed' || ($order->gateway_mode === null && $order->verified_by));
    }
}
