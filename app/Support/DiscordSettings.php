<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;

class DiscordSettings
{
    public static function token(): string
    {
        return self::secret('discord_bot_token', 'discord.token');
    }

    public static function oauthSecret(): string
    {
        return self::secret('discord_oauth_client_secret', 'discord.oauth_client_secret');
    }

    private static function secret(string $setting, string $fallback): string
    {
        $encrypted = Setting::valueFor($setting);

        if ($encrypted === '') {
            return (string) config($fallback);
        }

        try {
            return Crypt::decryptString($encrypted);
        } catch (DecryptException) {
            return '';
        }
    }

    public static function publicKey(): string
    {
        return Setting::valueFor('discord_public_key', (string) config('discord.public_key'));
    }

    public static function channel(string $environment): string
    {
        return Setting::valueFor('discord_channel_'.$environment, (string) config('discord.channels.'.$environment));
    }

    public static function snowflake(mixed $value): bool
    {
        return is_string($value) && preg_match('/\A[0-9]{17,20}\z/', $value) === 1;
    }
}
