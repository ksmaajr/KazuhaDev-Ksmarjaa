<?php

namespace App\Services;

use App\Models\LicenseEvent;
use App\Models\PurchaseOrder;
use App\Models\Setting;
use App\Support\DiscordSettings;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DiscordPaymentDelivery
{
    private const TITLES = [
        'order_paid' => 'Payment Verified',
        'payment_test_completed' => 'Simulation Complete',
        'payment_link_created' => 'Awaiting Payment',
        'paypal_order_created' => 'Awaiting Payment',
        'paypal_sandbox_payment_completed' => 'Simulation Complete',
        'payment_failed' => 'Payment Failed',
        'payment_expired' => 'Payment Expired',
    ];

    public function __construct(private readonly DiscordBotService $bot, private readonly DiscordDeliveryTransport $transport) {}

    public function run(): int
    {
        $since = Setting::valueFor('discord_payment_enabled_at');
        if ($since === '' || DB::table('discord_deliveries')->where('status', 'retry')->where('retry_at', '>', now())->exists()) {
            return 0;
        }

        $events = LicenseEvent::query()
            ->leftJoin('discord_deliveries as delivery', 'license_events.id', '=', 'delivery.event_id')
            ->where('license_events.created_at', '>=', $since)
            ->whereIn('license_events.action', array_keys(self::TITLES))
            ->where(fn ($query) => $query->whereNull('delivery.event_id')
                ->orWhere(fn ($retry) => $retry->where('delivery.status', 'retry')->where('delivery.retry_at', '<=', now())))
            ->orderBy('license_events.id')->limit(12)->get(['license_events.*']);

        if ($events->isEmpty()) {
            return 0;
        }

        $botId = $this->bot->identity();
        $destinations = [];
        $delivered = 0;
        foreach ($events as $event) {
            $number = $event->metadata['order_number'] ?? null;
            $order = is_string($number) ? PurchaseOrder::where('number', $number)->first() : null;
            $environment = $order?->gateway_mode;
            $valid = $order && in_array($environment, ['production', 'sandbox'], true)
                && match ($event->action) {
                    'order_paid' => $environment === 'production' && $order->status === 'paid' && $order->verified_at && $order->paid_at && $order->issued_license_id,
                    'payment_test_completed', 'paypal_sandbox_payment_completed' => $environment === 'sandbox' && $order->status === 'paid' && $order->issued_license_id,
                    default => true,
                };

            if (! $valid) {
                DB::table('discord_deliveries')->insertOrIgnore(['event_id' => $event->id, 'status' => 'skipped', 'created_at' => now(), 'updated_at' => now()]);

                continue;
            }

            if (! isset($destinations[$environment])) {
                $channel = DiscordSettings::channel($environment);
                if (! DiscordSettings::snowflake($channel)) {
                    throw new RuntimeException('Channel '.$environment.' belum diatur.');
                }
                $this->bot->verifyDestination($channel, $environment, $botId);
                $destinations[$environment] = $channel;
            }

            if (Setting::valueFor('discord_payment_enabled_at') !== $since) {
                break;
            }

            $status = $this->transport->send($event->id, $destinations[$environment], $this->payload($event, $order, $environment));
            if ($status === 'already-claimed') {
                continue;
            }
            if ($status !== 'sent') {
                break;
            }
            $delivered++;
        }

        return $delivered;
    }

    private function payload(LicenseEvent $event, PurchaseOrder $order, string $environment): array
    {
        $fields = [
            ['name' => 'Order', 'value' => substr(preg_replace('/[^A-Za-z0-9_-]/', '', $order->number), 0, 40) ?: '—', 'inline' => true],
            ['name' => 'Purpose', 'value' => $order->purpose === 'renewal' ? 'Renewal' : 'Purchase', 'inline' => true],
            ['name' => 'Gross', 'value' => $this->rupiah($order->amount), 'inline' => true],
        ];

        if ($event->action === 'order_paid') {
            $fee = (int) $order->gateway_fee;
            $package = preg_replace('/[^\p{L}\p{N} .()+_-]/u', '', (string) $order->product_name);
            $fields[] = ['name' => 'Package', 'value' => mb_substr($package ?? '', 0, 80) ?: '—', 'inline' => true];
            $fields[] = ['name' => 'Gateway fee', 'value' => $this->rupiah($fee), 'inline' => true];
            $fields[] = ['name' => 'Net revenue', 'value' => $this->rupiah($order->amount - $fee), 'inline' => true];
            $fields[] = ['name' => 'Method', 'value' => $order->paymentMethodLabel(), 'inline' => true];
            $fields[] = ['name' => 'License', 'value' => $order->purpose === 'renewal' ? 'Extended' : 'Issued', 'inline' => true];
            $fields[] = ['name' => 'Settled At', 'value' => $order->paid_at?->setTimezone('Asia/Jakarta')->format('d M Y H:i').' WIB', 'inline' => true];
        }
        if ($event->action === 'payment_link_created' && $order->gateway_expires_at) {
            $fields[] = ['name' => 'Payment Deadline', 'value' => $order->gateway_expires_at->setTimezone('Asia/Jakarta')->format('d M Y H:i').' WIB', 'inline' => true];
        }

        $color = $environment === 'sandbox' ? 0xF59E0B : match ($event->action) {
            'order_paid' => 0x22C55E,
            'payment_failed' => 0xEF4444,
            'payment_expired' => 0x64748B,
            default => 0x3B82F6,
        };

        return [
            'nonce' => 'kz-pay-'.substr(hash('sha256', (string) $event->id), 0, 18),
            'enforce_nonce' => true,
            'allowed_mentions' => ['parse' => []],
            'embeds' => [[
                'title' => self::TITLES[$event->action],
                'description' => $environment === 'sandbox' ? 'SANDBOX — SIMULATION ONLY' : 'Environment · Production',
                'color' => $color,
                'fields' => $fields,
                'footer' => ['text' => 'KazuhaDev · Payment Operations'],
            ]],
        ];
    }

    private function rupiah(int $amount): string
    {
        return 'Rp'.number_format($amount, 0, ',', '.');
    }
}
