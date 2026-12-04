<?php

namespace App\Services;

use App\Models\LicenseEvent;
use App\Models\PurchaseOrder;
use App\Support\DiscordSettings;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DiscordPublicOrderDelivery
{
    private const PENDING_EVENTS = ['payment_link_created', 'paypal_order_created'];

    public const EVENTS = [...self::PENDING_EVENTS, 'order_paid', 'payment_test_completed', 'paypal_sandbox_payment_completed'];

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
            ->whereIn('license_events.action', self::EVENTS)->where('license_events.created_at', '>=', $since)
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
            $pending = in_array($event->action, self::PENDING_EVENTS, true);
            $order = is_string($number) ? PurchaseOrder::where('number', $number)->first([
                'purpose', 'status', 'gateway_mode', 'gateway_status', 'verified_at', 'verified_by', 'paid_at', 'issued_license_id',
                'member_name', 'product_name', 'duration_seconds', 'days', 'amount', 'game_snapshot', 'payment_method', 'payment_provider', 'gateway_amount', 'gateway_currency',
            ]) : null;
            $mode = $order?->gateway_mode ?? ($event->metadata['mode'] ?? null);
            if (! $order || ! in_array($order->purpose, ['purchase', 'renewal'], true) || ! $this->eligible($order, $event, $mode)) {
                DB::table('discord_public_order_deliveries')->insertOrIgnore(['event_id' => $event->id, 'status' => 'skipped', 'created_at' => now(), 'updated_at' => now()]);

                continue;
            }

            $sandbox = $mode === 'sandbox';
            $complete = ! $pending;
            $games = collect($order->game_snapshot ?? [])->map(function ($game): string {
                return is_array($game) ? (string) ($game['name'] ?? '') : (is_object($game) ? (string) ($game->name ?? '') : '');
            })->filter()->unique()->values()->all();
            $gameLabel = $games ? implode(', ', array_slice($games, 0, 5)) : 'Not specified';
            if (count($games) > 5) {
                $gameLabel .= ' +'.(count($games) - 5).' more';
            }
            $customer = trim((string) $order->member_name) ?: 'Guest customer';
            $package = trim((string) $order->product_name) ?: ($order->purpose === 'renewal' ? 'License renewal' : 'License package');
            $duration = (int) ($order->duration_seconds ?? ((int) $order->days * 86400));
            $durationLabel = $duration >= 86400 && $duration % 86400 === 0
                ? (int) ($duration / 86400).' day(s)'
                : ($duration >= 3600 ? (int) floor($duration / 3600).' hour(s)' : max(1, (int) ceil($duration / 60)).' minute(s)');
            $method = $order->paymentMethodLabel();
            $total = $order->gateway_currency && $order->gateway_amount !== null
                ? ($order->gateway_currency === 'USD' ? '$' : $order->gateway_currency.' ').number_format((float) $order->gateway_amount, 2)
                : 'Rp'.number_format($order->amount, 0, ',', '.');
            $safe = static fn (string $value, int $limit = 100): string => mb_substr(preg_replace('/[\x00-\x1F\x7F@]/u', '', $value) ?? '', 0, $limit);
            $statusTitle = $sandbox
                ? ($complete ? '🧪  SANDBOX PAYMENT SIMULATED' : '🧪  SANDBOX · PAYMENT READY')
                : ($complete ? '✅  PAYMENT VERIFIED' : '🛒  NEW ORDER · AWAITING PAYMENT');
            $fields = [
                ['name' => '👤 Customer', 'value' => $safe($customer, 100), 'inline' => true],
                ['name' => '📦 Package', 'value' => $safe($package, 100).' · '.$durationLabel, 'inline' => true],
                ['name' => '🎮 Game', 'value' => $safe($gameLabel, 180), 'inline' => false],
                ['name' => '💰 Total', 'value' => $total, 'inline' => true],
                ['name' => '🧾 Invoice', 'value' => '`'.$safe((string) $number, 40).'`', 'inline' => true],
                ['name' => '💳 Payment', 'value' => $safe($method, 40), 'inline' => true],
                ['name' => '🌐 Environment', 'value' => $sandbox ? 'Sandbox / Demo' : 'Production', 'inline' => true],
            ];
            if ($complete) {
                $fields[] = ['name' => '📌 Result', 'value' => $sandbox ? 'Demo transaction completed' : 'Payment verified · license processed', 'inline' => false];
            }
            $previousMessage = $pending ? $this->previousPendingMessage($number) : null;
            $status = $this->transport->send($event->id, $channel, [
                'nonce' => 'kz-public-'.substr(hash('sha256', (string) $event->id), 0, 15),
                'enforce_nonce' => true,
                'allowed_mentions' => ['parse' => []],
                'embeds' => [[
                    'author' => ['name' => 'KazuhaDev  •  LICENSE STORE', 'icon_url' => 'https://ros.kazuhadev.com/kz-brand.webp'],
                    'title' => $statusTitle,
                    'description' => $order->purpose === 'renewal'
                        ? 'A license renewal order has been created.'
                        : 'A new license purchase has been recorded.',
                    'color' => $sandbox ? 0xA855F7 : ($complete ? 0x22C55E : 0xF59E0B),
                    'fields' => $fields,
                    'thumbnail' => ['url' => 'https://ros.kazuhadev.com/kz-brand.webp'],
                    'timestamp' => now()->toIso8601String(),
                    'footer' => ['text' => 'KazuhaDev  •  Order Activity  •  '.($sandbox ? 'DEMO ONLY' : 'LIVE TRANSACTION')],
                ]],
            ], publicOrder: true, messageId: $previousMessage);
            if ($status !== 'sent' && $status !== 'already-claimed') {
                break;
            }
            $sent += (int) ($status === 'sent');
        }

        return $sent;
    }

    private function previousPendingMessage(string $number): ?string
    {
        $messageId = DB::table('discord_public_order_deliveries as delivery')
            ->join('license_events as event', 'event.id', '=', 'delivery.event_id')
            ->where('delivery.status', 'sent')
            ->where('event.action', 'order_created')
            ->where('event.metadata->order_number', $number)
            ->latest('event.id')->value('delivery.message_id');

        return DiscordSettings::snowflake($messageId) ? $messageId : null;
    }

    private function eligible(PurchaseOrder $order, LicenseEvent $event, mixed $mode): bool
    {
        if (! in_array($mode, ['production', 'sandbox'], true)) {
            return false;
        }
        if (in_array($event->action, self::PENDING_EVENTS, true)) {
            $expectedProvider = $event->action === 'paypal_order_created' ? 'paypal' : 'sumopod';

            return $order->status === 'pending' && in_array($order->gateway_status, ['pending', 'pending_review'], true)
                && strtolower((string) $order->payment_provider) === $expectedProvider;
        }

        if ($mode === 'sandbox') {
            return in_array($event->action, ['payment_test_completed', 'paypal_sandbox_payment_completed'], true) && $order->gateway_mode === 'sandbox'
                && $order->gateway_status === 'completed' && $order->status === 'paid'
                && $order->verified_at && $order->paid_at && $order->issued_license_id;
        }

        return $event->action === 'order_paid' && $order->status === 'paid' && $order->verified_at && $order->paid_at && $order->issued_license_id
            && ($order->gateway_status === 'completed' || ($order->gateway_mode === null && $order->verified_by));
    }
}
