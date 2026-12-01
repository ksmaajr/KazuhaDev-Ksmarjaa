<?php

namespace App\Http\Controllers;

use App\Models\LicenseProduct;
use App\Services\DiscordAccountCommands;
use App\Services\DiscordBotService;
use App\Services\DiscordJoinService;
use App\Services\DiscordTicketService;
use App\Support\DiscordSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DiscordInteractionController extends Controller
{
    public function __invoke(Request $request, DiscordJoinService $join, DiscordAccountCommands $accounts, DiscordTicketService $tickets): JsonResponse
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
            && ($interaction['guild_id'] ?? null) === config('discord.guild_id')
            && DiscordSettings::snowflake($user), 403);

        if ($interaction['type'] === 3) {
            $action = data_get($interaction, 'data.custom_id');
            abort_unless(is_string($action) && $tickets->accepts($action) && DiscordSettings::snowflake($interaction['id'] ?? null), 403);
            app()->terminating(fn () => $tickets->perform($interaction, $action));

            return response()->json(['type' => 5, 'data' => ['flags' => 64]]);
        }

        if ($interaction['type'] === 5) {
            $components = data_get($interaction, 'data.components');
            abort_unless(data_get($interaction, 'data.custom_id') === 'kz:join-application:v1'
                && is_array($components) && DiscordSettings::snowflake($interaction['id'] ?? null), 403);

            return response()->json($join->submit($user, $interaction['id'], $components));
        }

        $command = data_get($interaction, 'data.name');
        abort_unless(is_string($command) && array_key_exists($command, DiscordBotService::COMMANDS + DiscordAccountCommands::DESCRIPTIONS), 404);

        if ($command === 'ticket') {
            return response()->json($tickets->panel());
        }

        if ($command === 'join') {
            return response()->json($join->modal($user));
        }

        $roles = data_get($interaction, 'member.roles');
        if (array_key_exists($command, DiscordAccountCommands::DESCRIPTIONS)) {
            return $this->reply($accounts->response($command, $user, is_array($roles) ? $roles : []));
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
