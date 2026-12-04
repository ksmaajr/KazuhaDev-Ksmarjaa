<?php

namespace App\Services;

use App\Support\DiscordSettings;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DiscordDeliveryTransport
{
    public function __construct(private readonly DiscordBotService $bot) {}

    public function send(int $eventId, string $channel, array $payload, bool $publicOrder = false, ?string $messageId = null): string
    {
        $deliveries = DB::table($publicOrder ? 'discord_public_order_deliveries' : 'discord_deliveries');
        $reserved = (clone $deliveries)->insertOrIgnore([
            'event_id' => $eventId, 'status' => 'sending', 'attempts' => 1, 'created_at' => now(), 'updated_at' => now(),
        ]);
        if (! $reserved) {
            $reserved = (clone $deliveries)->where('event_id', $eventId)->where('status', 'retry')->where('retry_at', '<=', now())
                ->update(['status' => 'sending', 'attempts' => DB::raw('attempts + 1'), 'updated_at' => now()]);
        }
        if (! $reserved) {
            return 'already-claimed';
        }

        $claim = $deliveries->where('event_id', $eventId);
        try {
            $endpoint = '/channels/'.$channel.'/messages';
            if ($messageId !== null) {
                unset($payload['nonce'], $payload['enforce_nonce']);
                $response = $this->bot->request('PATCH', $endpoint.'/'.$messageId, $payload);
            } else {
                $response = $this->bot->request('POST', $endpoint, $payload);
            }
        } catch (RuntimeException) {
            $claim->update(['status' => 'uncertain', 'updated_at' => now()]);

            return 'uncertain';
        }

        if ($response->status() === 429) {
            $attempts = (int) $claim->value('attempts');
            $retryAfter = (int) ceil((float) ($response->json('retry_after') ?? $response->header('Retry-After') ?? 60));
            $delay = max(1, $retryAfter, 2 ** min($attempts, 8));
            $status = $attempts >= 8 ? 'failed' : 'retry';
            $claim->update(['status' => $status, 'retry_at' => now()->addSeconds($delay), 'updated_at' => now()]);

            return $status;
        }

        $id = $response->json('id');
        $sent = $response->successful() && DiscordSettings::snowflake($id);
        $status = $sent ? 'sent' : ($response->serverError() || $response->successful() ? 'uncertain' : 'failed');
        $claim->update(['status' => $status, 'message_id' => $sent ? $id : null, 'updated_at' => now()]);

        return $status;
    }
}
