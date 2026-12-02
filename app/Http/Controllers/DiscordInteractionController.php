<?php

namespace App\Http\Controllers;

use App\Services\DiscordAccountCommands;
use App\Services\DiscordBotService;
use App\Services\DiscordJoinService;
use App\Services\DiscordMemberDashboard;
use App\Services\DiscordPanelActions;
use App\Services\DiscordSystemPanels;
use App\Services\DiscordTicketService;
use App\Support\DiscordSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class DiscordInteractionController extends Controller
{
    public function __invoke(Request $request, DiscordJoinService $join, DiscordAccountCommands $accounts, DiscordTicketService $tickets, DiscordMemberDashboard $dashboard, DiscordPanelActions $panels, DiscordSystemPanels $system): JsonResponse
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
            if (is_string($action) && str_starts_with($action, 'kz:ops:') && isset(DiscordSystemPanels::SCREENS[$screen = substr($action, 7)])) {
                $roles = data_get($interaction, 'member.roles');

                return $this->staffCard(fn (): array => $system->respond($screen, $user, is_array($roles) ? $roles : []), $interaction);
            }
            if ($action === 'kz:ticket:mine' || $action === 'kz:support') {
                return $this->safely(fn () => response()->json($this->updatePrivateCard(
                    $action === 'kz:ticket:mine' ? $tickets->myTickets($user) : $tickets->panel(), $interaction
                )));
            }
            if ($action === 'kz:join' || $action === 'kz:join-status') {
                return $this->safely(fn () => response()->json(match ($action) {
                    'kz:join' => $join->modal($user),
                    'kz:join-status' => $this->reply($join->status($user))->getData(true),
                }));
            }
            if (is_string($action) && str_starts_with($action, 'kz:') && $panels->handles(substr($action, 3))) {
                return $this->safely(fn () => response()->json($this->updatePrivateCard(
                    $panels->respond(substr($action, 3), data_get($interaction, 'data.values.0')), $interaction
                )));
            }
            if (is_string($action) && preg_match('/\Akz:staff:(home|finance|finance-today|finance-yesterday|finance-week|finance-last-month|orders|licenses|support|support-mine|support-unassigned|delivery|publication)\z/', $action)) {
                return $this->staffResponse($accounts, substr($action, 9), $user, $interaction);
            }
            if (is_string($action) && $dashboard->handles($action)) {
                $id = $interaction['id'] ?? null;
                $update = (((int) data_get($interaction, 'message.flags', 0)) & 64) !== 0;
                if (str_starts_with($action, 'kz:member:pay:')) {
                    if (! $update) {
                        $dashboard->retainLatestCard($user, $interaction);
                    }
                    app()->terminating(fn () => $dashboard->pay($action, $user, $interaction['token'] ?? null));

                    return response()->json($update ? ['type' => 6] : ['type' => 5, 'data' => ['flags' => 64]]);
                }

                return $this->safely(function () use ($dashboard, $action, $user, $interaction, $id, $update): JsonResponse {
                    $payload = $dashboard->respond($action, $user,
                        data_get($interaction, 'data.values.0'), DiscordSettings::snowflake($id) ? $id : null);
                    if ($payload['type'] === 4) {
                        if ($update) {
                            $payload = $this->updatePrivateCard($payload, $interaction);
                        } else {
                            $dashboard->retainLatestCard($user, $interaction);
                        }
                    }

                    return response()->json($payload);
                });
            }
            abort_unless(is_string($action) && $tickets->accepts($action) && DiscordSettings::snowflake($interaction['id'] ?? null), 403);
            if ($action === 'kz:ticket:open') {
                return $this->safely(fn () => response()->json($tickets->intakeModal(data_get($interaction, 'data.values.0'))
                    ?? ['type' => 4, 'data' => ['flags' => 64, 'content' => 'The ticket department is unavailable.']]));
            }
            if ($action === 'kz:ticket:state') {
                $roles = data_get($interaction, 'member.roles');

                return $this->safely(fn () => response()->json($tickets->workflowPanel($user, $interaction['channel_id'] ?? null, is_array($roles) ? $roles : [])
                    ?? ['type' => 4, 'data' => ['flags' => 64, 'content' => 'Ticket access denied.']]));
            }
            app()->terminating(fn () => $tickets->perform($interaction, $action));

            return response()->json(['type' => 5, 'data' => ['flags' => 64]]);
        }

        if ($interaction['type'] === 5) {
            $components = data_get($interaction, 'data.components');
            $modal = data_get($interaction, 'data.custom_id');
            if (is_string($modal) && str_starts_with($modal, 'kz:ticket:intake:')) {
                abort_unless(DiscordSettings::snowflake($interaction['id'] ?? null), 403);
                $intake = $tickets->intake($modal, $components);
                if ($intake === null) {
                    return $this->reply('The ticket is incomplete or contains credentials. Open /ticket and try again.');
                }
                app()->terminating(fn () => $tickets->perform($interaction, 'kz:ticket:open', $intake));

                return response()->json(['type' => 5, 'data' => ['flags' => 64]]);
            }
            if (data_get($interaction, 'data.custom_id') === 'kz:member:login:v1') {
                return response()->json($dashboard->respond('kz:member:login', $user));
            }
            abort_unless(data_get($interaction, 'data.custom_id') === 'kz:join-application:v1'
                && is_array($components) && DiscordSettings::snowflake($interaction['id'] ?? null), 403);

            return response()->json($join->submit($user, $interaction['id'], $components));
        }

        $command = data_get($interaction, 'data.name');
        abort_unless(is_string($command) && array_key_exists($command, DiscordBotService::COMMANDS + DiscordAccountCommands::DESCRIPTIONS), 404);

        if (in_array($command, ['member-dashboard', 'shop', 'packages', 'buy', 'renew'], true)) {
            return $this->safely(function () use ($dashboard, $command, $user, $interaction): JsonResponse {
                $action = match ($command) {
                    'member-dashboard' => 'kz:member:open',
                    'renew' => 'kz:member:renew',
                    default => 'kz:member:buy',
                };
                $payload = $dashboard->respond($action, $user);
                $dashboard->retainLatestCard($user, $interaction);

                return response()->json($payload);
            });
        }

        if ($command === 'ticket') {
            return response()->json($tickets->panel());
        }

        if ($command === 'join') {
            return response()->json($join->modal($user));
        }

        $roles = data_get($interaction, 'member.roles');
        if (in_array($command, ['admin', 'support-queue'], true)) {
            return $this->staffResponse($accounts, $command === 'admin' ? 'home' : 'support', $user, $interaction);
        }
        if (array_key_exists($command, DiscordAccountCommands::DESCRIPTIONS)) {
            return $this->safely(fn () => $this->reply($accounts->response($command, $user, is_array($roles) ? $roles : [])));
        }

        $text = match ($command) {
            'join-status' => $join->status($user),
            'website' => route('home'),
            'games' => route('shop'),
            'status' => DB::selectOne('select 1') !== null ? 'Portal KazuhaDev online · database reachable.' : 'Database status is unavailable.',
            'support' => 'Use Discord Support Center and keep your license key and credentials private.',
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

            return $this->reply('Service unavailable. Try again or open the official portal.');
        }
    }

    private function updatePrivateCard(array $payload, array $interaction): array
    {
        if ($payload['type'] !== 4 || (($payload['data']['flags'] ?? 0) & (1 << 15)) !== 0
            || ((((int) data_get($interaction, 'message.flags', 0)) & 64) === 0)) {
            return $payload;
        }

        $payload['type'] = 7;
        unset($payload['data']['flags']);
        $payload['data'] += ['content' => null, 'embeds' => [], 'components' => []];

        return $payload;
    }

    private function staffResponse(DiscordAccountCommands $accounts, string $screen, string $user, array $interaction): JsonResponse
    {
        $roles = data_get($interaction, 'member.roles');

        return $this->staffCard(fn (): array => $accounts->staffPanel($screen, $user, is_array($roles) ? $roles : []), $interaction);
    }

    private function staffCard(\Closure $render, array $interaction): JsonResponse
    {
        $token = $interaction['token'] ?? null;
        if (! is_string($token) || ! preg_match('/\A[A-Za-z0-9._-]{10,512}\z/', $token)) {
            return $this->safely(fn () => response()->json($this->updatePrivateCard($render(), $interaction)));
        }

        $update = (((int) data_get($interaction, 'message.flags', 0)) & 64) !== 0;
        app()->terminating(function () use ($render, $token): void {
            $payload = $this->safely(fn () => response()->json($render()))->getData(true);
            $data = $payload['data'] + ['content' => null, 'embeds' => [], 'components' => []];
            unset($data['flags']);
            try {
                $response = Http::asJson()->withoutRedirecting()->connectTimeout(3)->timeout(5)->patch(
                    'https://discord.com/api/v10/webhooks/'.config('discord.application_id').'/'.$token.'/messages/@original',
                    $data
                );
                if (! $response->successful()) {
                    logger()->warning('Discord staff response rejected.', ['status' => $response->status()]);
                }
            } catch (\Throwable $error) {
                logger()->warning('Discord staff response failed.', ['type' => $error::class]);
            }
        });

        return response()->json($update ? ['type' => 6] : ['type' => 5, 'data' => ['flags' => 64]]);
    }

    private function reply(string $text): JsonResponse
    {
        return response()->json(['type' => 4, 'data' => ['content' => $text, 'flags' => 64, 'allowed_mentions' => ['parse' => []]]]);
    }
}
