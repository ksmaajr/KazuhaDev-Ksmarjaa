<?php

namespace App\Services;

use App\Models\LicenseEvent;
use App\Models\PurchaseOrder;
use App\Support\DiscordSettings;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DiscordOperationsDelivery
{
    private const ROUTES = [
        'created' => 'license-events',
        'edited' => 'license-events',
        'deleted' => 'license-events',
        'activated' => 'activation-events',
        'extended' => 'renewal-events',
        'hwid_reset' => 'hwid-events',
        'revoked' => 'license-alerts',
        'product_created' => 'product-events',
        'product_updated' => 'product-events',
        'game_created' => 'product-events',
        'game_updated' => 'product-events',
        'finance_recorded' => 'finance-reports',
        'finance_voided' => 'finance-reports',
        'admin_created' => 'admin-activity',
        'payment_settings_updated' => 'admin-activity',
        'order_created' => 'order-events',
        'order_cancelled' => 'order-events',
    ];

    public function __construct(private readonly DiscordBotService $bot, private readonly DiscordDeliveryTransport $transport) {}

    public function run(): int
    {
        $since = config('discord.operations_since');
        if (! is_string($since) || ! preg_match('/\A\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}\z/', $since)
            || DB::table('discord_deliveries')->where('status', 'retry')->where('retry_at', '>', now())->exists()) {
            return 0;
        }

        $events = LicenseEvent::query()->leftJoin('discord_deliveries as delivery', 'delivery.event_id', '=', 'license_events.id')
            ->where('license_events.created_at', '>=', $since)->whereIn('license_events.action', array_keys(self::ROUTES))
            ->where(fn ($query) => $query->whereNull('delivery.event_id')->orWhere(fn ($retry) => $retry->where('delivery.status', 'retry')->where('delivery.retry_at', '<=', now())))
            ->orderBy('license_events.id')->limit(12)->get(['license_events.*']);

        if ($events->isEmpty()) {
            return 0;
        }

        $verified = [];
        $bot = $this->bot->identity();
        $delivered = 0;
        foreach ($events as $event) {
            $destination = self::ROUTES[$event->action];
            if (! $this->safeEnvironment($event, $destination)) {
                DB::table('discord_deliveries')->insertOrIgnore(['event_id' => $event->id, 'status' => 'skipped', 'created_at' => now(), 'updated_at' => now()]);

                continue;
            }
            if (! isset($verified[$destination])) {
                [$channel, $scope] = config('discord.operations_channels.'.$destination, [null, null]);
                if (! DiscordSettings::snowflake($channel) || ! in_array($scope, ['licenses', 'finance', 'administration'], true)) {
                    throw new RuntimeException('Rute event Discord belum dikonfigurasi.');
                }
                $roles = (array) config('discord.staff_roles.'.$scope);
                $this->bot->verifyPrivateDestination($channel, $destination, $bot, $roles);
                $verified[$destination] = $channel;
            }
            $status = $this->transport->send($event->id, $verified[$destination], [
                'nonce' => 'kz-ops-'.substr(hash('sha256', (string) $event->id), 0, 18),
                'enforce_nonce' => true,
                'allowed_mentions' => ['parse' => []],
                'embeds' => [['title' => ucfirst(str_replace('_', ' ', $event->action)),
                    'description' => 'Event #'.$event->id, 'timestamp' => $event->created_at->toIso8601String(), 'color' => 0x7C3AED]],
            ]);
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

    private function safeEnvironment(LicenseEvent $event, string $destination): bool
    {
        if ($destination === 'order-events') {
            $number = $event->metadata['order_number'] ?? null;

            return is_string($number) && PurchaseOrder::where('number', $number)->where('gateway_mode', 'production')->exists();
        }
        if (in_array($destination, ['license-events', 'activation-events', 'renewal-events', 'hwid-events', 'license-alerts'], true)) {
            return $event->license_key_id !== null && ! PurchaseOrder::where('issued_license_id', $event->license_key_id)->where('gateway_mode', 'sandbox')->exists();
        }

        return $destination !== 'admin-activity' || ($event->metadata['mode'] ?? null) !== 'sandbox';
    }
}
