<?php

namespace App\Http\Controllers;

use App\Models\LicenseEvent;
use App\Services\DiscordCustomerRoleSync;
use App\Support\DiscordSettings;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DiscordAccountController extends Controller
{
    public function show(Request $request): View
    {
        [$scope, $account] = $this->context($request);

        return view('discord-account', ['scope' => $scope, 'configured' => filled(DiscordSettings::oauthSecret()),
            'license' => $request->attributes->get('member_license'),
            'linked' => DB::table('discord_account_links')->where('scope', $scope)->where('account_id', $account)->exists()]);
    }

    public function authorizeLink(Request $request): RedirectResponse
    {
        [$scope, $account] = $this->context($request);
        abort_unless(filled(DiscordSettings::oauthSecret()), 503);
        $state = Str::random(64);
        $request->session()->put('discord_link.'.$scope, ['state' => $state, 'account' => $account, 'expires' => now()->addMinutes(5)->timestamp]);

        return redirect()->away('https://discord.com/oauth2/authorize?'.http_build_query([
            'client_id' => config('discord.application_id'), 'response_type' => 'code',
            'scope' => 'identify', 'state' => $state, 'redirect_uri' => route('discord.account.'.$scope.'.callback'),
        ], '', '&', PHP_QUERY_RFC3986));
    }

    public function callback(Request $request): RedirectResponse
    {
        [$scope, $account] = $this->context($request);
        $state = $request->session()->pull('discord_link.'.$scope);
        $input = $request->validate(['state' => ['required', 'string', 'size:64'], 'code' => ['required', 'string', 'max:512']]);
        abort_unless(is_array($state) && $state['account'] === $account && $state['expires'] >= now()->timestamp
            && hash_equals($state['state'], $input['state']) && filled(DiscordSettings::oauthSecret()), 403);

        try {
            $oauth = Http::asForm()->acceptJson()->withoutRedirecting()->connectTimeout(3)->timeout(6)
                ->post('https://discord.com/api/v10/oauth2/token', [
                    'client_id' => config('discord.application_id'), 'client_secret' => DiscordSettings::oauthSecret(),
                    'grant_type' => 'authorization_code', 'code' => $input['code'], 'redirect_uri' => route('discord.account.'.$scope.'.callback'),
                ]);
            $token = $oauth->json('access_token');
            if (! $oauth->successful() || ! is_string($token) || ! preg_match('/\A[A-Za-z0-9._-]{10,512}\z/', $token)) {
                return $this->problem($scope);
            }

            $profile = Http::withToken($token)->acceptJson()->withoutRedirecting()->connectTimeout(3)->timeout(6)
                ->get('https://discord.com/api/v10/users/@me');
            $discordId = $profile->json('id');
            if (! $profile->successful() || ! DiscordSettings::snowflake($discordId)) {
                return $this->problem($scope);
            }
        } catch (ConnectionException) {
            return $this->problem($scope);
        }

        try {
            DB::transaction(function () use ($scope, $account, $discordId): void {
                DB::table('discord_account_links')->insert([
                    'scope' => $scope, 'account_id' => $account, 'discord_user_id' => $discordId, 'created_at' => now(), 'updated_at' => now(),
                ]);
                $this->recordLinkEvent('discord_account_linked', $scope, $account);
            });
        } catch (UniqueConstraintViolationException) {
            return redirect()->route('discord.account.'.$scope)->withErrors(['discord' => 'Akun sudah tertaut. Lepaskan tautan sebelumnya bila perlu.']);
        }

        if ($scope === 'member') {
            $this->syncCustomer($discordId);
        }

        return redirect()->route('discord.account.'.$scope)->with('success', 'Identitas Discord tertaut.');
    }

    public function unlink(Request $request): RedirectResponse
    {
        [$scope, $account] = $this->context($request);
        $request->session()->forget('discord_link.'.$scope);
        $discordId = DB::transaction(function () use ($scope, $account): ?string {
            $link = DB::table('discord_account_links')->where('scope', $scope)->where('account_id', $account);
            $discordId = (clone $link)->lockForUpdate()->value('discord_user_id');
            if ($link->delete()) {
                $this->recordLinkEvent('discord_account_unlinked', $scope, $account);
            }

            return $discordId;
        });
        if ($scope === 'member' && $discordId) {
            $this->syncCustomer($discordId);
        }

        return redirect()->route('discord.account.'.$scope)->with('success', 'Tautan Discord dilepas.');
    }

    private function syncCustomer(string $discordId): void
    {
        defer(function () use ($discordId): void {
            try {
                app(DiscordCustomerRoleSync::class)->run($discordId);
            } catch (\RuntimeException $error) {
                report($error);
            }
        });
    }

    private function recordLinkEvent(string $action, string $scope, int $account): void
    {
        LicenseEvent::create([
            'action' => $action,
            'license_key_id' => $scope === 'member' ? $account : null,
            'user_id' => $scope === 'admin' ? $account : null,
            'metadata' => ['scope' => $scope],
        ]);
    }

    private function context(Request $request): array
    {
        if ($request->routeIs('discord.account.member*')) {
            return ['member', (int) $request->attributes->get('member_license')->id];
        }

        return ['admin', (int) $request->user()->id];
    }

    private function problem(string $scope): RedirectResponse
    {
        return redirect()->route('discord.account.'.$scope)->withErrors(['discord' => 'Verifikasi Discord gagal. Coba lagi dari halaman pengaitan.']);
    }
}
