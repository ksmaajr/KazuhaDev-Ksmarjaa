<?php

namespace App\Http\Controllers;

use App\Models\LicenseProduct;
use App\Services\DiscordAccountCommands;
use App\Services\DiscordBotService;
use App\Services\DiscordJoinService;
use App\Services\DiscordMemberDashboard;
use App\Services\DiscordTicketService;
use App\Support\DiscordSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DiscordInteractionController extends Controller
{
    public function __invoke(Request $request, DiscordJoinService $join, DiscordAccountCommands $accounts, DiscordTicketService $tickets, DiscordMemberDashboard $dashboard): JsonResponse
    {
        $body = $request->getContent();
        abort_if(strlen($body) > 65536, 413);
        $key = DiscordSettings::publicKey();
        $signature = (string) $request->header('X-Signature-Ed25519');
        $timestamp = (string) $request->header('X-Signature-Timestamp');

        abort_unless(function_exists('sodium_crypto_sign_verify_detached')
            && preg_match('/\A[0-9a-f]{64}\z/i', $key)
            && preg_match('/\A[0-9a-f]{128}\z/i', $signature)
            && preg_match('/\A[0-9]{10}\z/', $timestamp)
            && abs(now()->timestamp - (int) $timestamp) <= 300
            && sodium_crypto_sign_verify_detached(hex2bin($signature), $timestamp.$body, hex2bin($key)), 401);

        $interaction = json_decode($body, true);
        abort_unless(is_array($interaction), 400);

        if (($interaction['type'] ?? null) === 1) {
            return response()->json(['type' => 1]);
        }

        $user = data_get($interaction, 'member.user.id');
        abort_unless(in_array($interaction['type'] ?? null, [2, 3, 5], true)
            && ($interaction['application_id'] ?? null) === config('discord.application_id')
            && ($interaction['guild_id'] ?? data_get($interaction, 'guild.id')) === config('discord.guild_id')
            && DiscordSettings::snowflake($user), 403);

        if ($interaction['type'] === 3) {
            $action = data_get($interaction, 'data.custom_id');
            if (is_string($action) && $dashboard->handles($action)) {
                $id = $interaction['id'] ?? null;
                if (str_starts_with($action, 'kz:member:pay:')) {
                    app()->terminating(fn () => $dashboard->pay($action, $user, $interaction['token'] ?? null));

                    return response()->json(['type' => 5, 'data' => ['flags' => 64]]);
                }

                return $this->safely(fn () => response()->json($dashboard->respond($action, $user,
                    data_get($interaction, 'data.values.0'), DiscordSettings::snowflake($id) ? $id : null)));
            }
            abort_unless(is_string($action) && $tickets->accepts($action) && DiscordSettings::snowflake($interaction['id'] ?? null), 403);
            app()->terminating(fn () => $tickets->perform($interaction, $action));

            return response()->json(['type' => 5, 'data' => ['flags' => 64]]);
        }

        if ($interaction['type'] === 5) {
            $components = data_get($interaction, 'data.components');
            if (data_get($interaction, 'data.custom_id') === 'kz:member:login:v1') {
                $id = $interaction['id'] ?? null;
                abort_unless(DiscordSettings::snowflake($id), 403);
                $field = data_get($components, '0.component') ?? data_get($components, '0.components.0');
                abort_unless(data_get($field, 'custom_id') === 'license_key', 400);

                return $this->safely(fn () => response()->json($dashboard->login($user, $id, data_get($field, 'value'))));
            }
            abort_unless(data_get($interaction, 'data.custom_id') === 'kz:join-application:v1'
                && is_array($components) && DiscordSettings::snowflake($interaction['id'] ?? null), 403);

            return response()->json($join->submit($user, $interaction['id'], $components));
        }

        $command = data_get($interaction, 'data.name');
        abort_unless(is_string($command) && array_key_exists($command, DiscordBotService::COMMANDS + DiscordAccountCommands::DESCRIPTIONS), 404);

        if ($command === 'member-dashboard') {
            return $this->safely(fn () => response()->json($dashboard->respond('kz:member:open', $user)));
        }

        if ($command === 'ticket') {
            return response()->json($tickets->panel());
        }

        if ($command === 'join') {
            return response()->json($join->modal($user));
        }

        $roles = data_get($interaction, 'member.roles');
        if (array_key_exists($command, DiscordAccountCommands::DESCRIPTIONS)) {
            return $this->safely(fn () => $this->reply($accounts->response($command, $user, is_array($roles) ? $roles : [])));
        }

        $text = match ($command) {
            'join-status' => $join->status($user),
            'website' => route('home'),
            'shop', 'games' => route('shop'),
            'packages' => $this->packages(),
            'status' => DB::selectOne('select 1') !== null ? 'Portal KazuhaDev online · database reachable.' : 'Status database tidak tersedia.',
            'support' => "Gunakan Support Center di Discord. Jaga kerahasiaan license key dan kredensial.\nUse Discord Support Center and keep your license key and credentials private.",
            'help' => '/website · /shop · /packages · /games · /status · /support · /join · /join-status',
        };

        return $this->reply($text);
    }

    private function safely(\Closure $handler): JsonResponse
    {
        try {
            return $handler();
        } catch (\Throwable $error) {
            logger()->warning('Discord interaction failed', ['type' => $error::class]);

            return $this->reply('Layanan belum bisa diakses. Buka portal resmi atau coba lagi. / Service unavailable. Try again or open the official portal.');
        }
    }

    private function reply(string $text): JsonResponse
    {
        return response()->json(['type' => 4, 'data' => ['content' => $text, 'flags' => 64, 'allowed_mentions' => ['parse' => []]]]);
    }

    private function packages(): string
    {
        $packages = LicenseProduct::where('is_active', true)->orderBy('price')->limit(8)->get(['name', 'price']);
        $lines = $packages->map(function (LicenseProduct $product): string {
            $name = str_replace(['\\', '*', '_', '`', '~', '|', '<', '>', '@', "\r", "\n"], '', $product->name);

            return '• '.mb_substr($name, 0, 80).' · Rp'.number_format($product->price, 0, ',', '.');
        });

        return "Paket aktif / Active packages\n".$lines->join("\n")."\n".route('shop');
    }
}
