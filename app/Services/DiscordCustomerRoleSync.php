<?php

namespace App\Services;

use App\Models\LicenseEvent;
use App\Models\LicenseKey;
use App\Support\DiscordSettings;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DiscordCustomerRoleSync
{
    public function __construct(private readonly DiscordBotService $bot) {}

    public function run(?string $onlyUser = null): int
    {
        if (! config('discord.customer_role_sync') || DiscordSettings::token() === '') {
            return 0;
        }
        $guild = (string) config('discord.guild_id');
        $roleId = (string) config('discord.verified_customer_role_id');
        $rolePath = '/guilds/'.$guild;
        $botId = $this->bot->identity();
        $roles = $this->bot->request('GET', $rolePath.'/roles');
        $botMember = $this->bot->request('GET', $rolePath.'/members/'.$botId);
        if (! $roles->successful() || ! $botMember->successful() || ! DiscordSettings::snowflake($roleId)) {
            throw new RuntimeException('Konfigurasi role pelanggan Discord belum bisa diverifikasi.');
        }

        $list = collect($roles->json());
        $target = $list->firstWhere('id', $roleId);
        $higher = $list->whereIn('id', $botMember->json('roles') ?? [])->contains(fn (array $role): bool => $role['position'] > ($target['position'] ?? PHP_INT_MAX));
        if (! $higher || ($target['name'] ?? '') !== 'Verified Customer' || ($target['managed'] ?? true) || ($target['permissions'] ?? '') !== '0') {
            throw new RuntimeException('Role pelanggan harus aman dan berada di bawah bot.');
        }

        $states = DB::table('discord_customer_role_states');
        $new = DB::table('discord_account_links as account')
            ->leftJoin('discord_customer_role_states as state', 'state.discord_user_id', '=', 'account.discord_user_id')
            ->where('account.scope', 'member')->whereNull('state.discord_user_id')->orderBy('account.id')->limit(6)
            ->pluck('account.discord_user_id');
        $existing = (clone $states)->orderBy('checked_at')->orderBy('discord_user_id')->limit(6)->pluck('discord_user_id');
        $changed = 0;

        foreach ($onlyUser === null ? $new->merge($existing)->unique() : [$onlyUser] as $user) {
            if (! DiscordSettings::snowflake($user)) {
                continue;
            }
            $account = DB::table('discord_account_links')->where('scope', 'member')->where('discord_user_id', $user)->value('account_id');
            $eligible = $account && LicenseKey::whereNull('revoked_at')->whereKey($account)->exists();
            $record = (clone $states)->where('discord_user_id', $user)->first();
            $memberPath = $rolePath.'/members/'.$user;
            $member = $this->bot->request('GET', $memberPath);
            if ($member->status() === 404) {
                (clone $states)->updateOrInsert(['discord_user_id' => $user], ['managed' => false, 'checked_at' => now()]);

                continue;
            }
            if (! $member->successful()) {
                break;
            }

            $hasRole = in_array($roleId, $member->json('roles') ?? [], true);
            $managed = (bool) ($record?->managed ?? false);
            $action = null;
            if ($eligible && ! $hasRole) {
                $result = $this->bot->request('PUT', $memberPath.'/roles/'.$roleId);
                if (! $result->successful()) {
                    break;
                }
                $managed = true;
                $changed++;
                $action = 'discord_verified_customer_granted';
            } elseif ($eligible && $hasRole) {
                $managed = true;
            } elseif (! $eligible && $managed && $hasRole) {
                $result = $this->bot->request('DELETE', $memberPath.'/roles/'.$roleId);
                if (! $result->successful()) {
                    break;
                }
                $managed = false;
                $changed++;
                $action = 'discord_verified_customer_removed';
            } elseif (! $hasRole) {
                $managed = false;
            }
            (clone $states)->updateOrInsert(['discord_user_id' => $user], ['managed' => $managed, 'checked_at' => now()]);
            if ($action !== null) {
                $this->record($action, $account ? (int) $account : null);
            }
        }

        return $changed;
    }

    private function record(string $action, ?int $account): void
    {
        LicenseEvent::create(['action' => $action, 'license_key_id' => $account, 'metadata' => ['role' => 'verified-customer']]);
    }
}
