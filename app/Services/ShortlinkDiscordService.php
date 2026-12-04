<?php

namespace App\Services;

use App\Support\DiscordSettings;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class ShortlinkDiscordService
{
    private const API = 'https://discord.com/api/v10';

    public function __construct(private DiscordBotService $bot) {}

    public static function inviteCode(string $url): ?string
    {
        return preg_match('~\Ahttps://(?:discord\.gg/|discord\.com/invite/)([A-Za-z0-9-]{2,64})/?\z~i', $url, $matches)
            ? $matches[1] : null;
    }

    public function configured(): bool
    {
        return filled(DiscordSettings::oauthSecret())
            && filled(DiscordSettings::token())
            && DiscordSettings::snowflake(config('discord.application_id'))
            && DiscordSettings::snowflake(config('discord.guild_id'));
    }

    public function inviteMatchesGuild(string $url): bool
    {
        $code = self::inviteCode($url);
        if (! $code || ! $this->configured()) {
            return false;
        }

        try {
            $invite = $this->bot->request('GET', '/invites/'.$code);

            return $invite->successful() && $invite->json('guild.id') === (string) config('discord.guild_id');
        } catch (RuntimeException) {
            return false;
        }
    }

    public function join(string $code): string
    {
        $callback = route('shortlink.discord.callback');

        try {
            $oauth = Http::asForm()->acceptJson()->withoutRedirecting()->connectTimeout(3)->timeout(6)
                ->post(self::API.'/oauth2/token', [
                    'client_id' => config('discord.application_id'),
                    'client_secret' => DiscordSettings::oauthSecret(),
                    'grant_type' => 'authorization_code',
                    'code' => $code,
                    'redirect_uri' => $callback,
                ]);
            $token = $oauth->json('access_token');
            if (! $oauth->successful() || ! is_string($token) || ! preg_match('/\A[A-Za-z0-9._-]{10,512}\z/', $token)) {
                return 'discord_unavailable';
            }

            $profile = Http::withToken($token)->acceptJson()->withoutRedirecting()->connectTimeout(3)->timeout(6)
                ->get(self::API.'/users/@me');
            $user = $profile->json('id');
            if (! $profile->successful() || ! DiscordSettings::snowflake($user)) {
                return 'discord_unavailable';
            }

            // Verify existing server membership only. Being in the configured guild is sufficient.
            $path = '/guilds/'.config('discord.guild_id').'/members/'.$user;
            $member = $this->bot->request('GET', $path);

            if ($member->status() === 404) {
                return 'discord_not_member';
            }
            if (! $member->successful() || $member->json('user.id') !== $user) {
                return 'discord_unavailable';
            }

            // Membership alone is the requirement. No screening or role is required.
            return 'discord_joined';
        } catch (ConnectionException|RuntimeException) {
            return 'discord_unavailable';
        }
    }
}
