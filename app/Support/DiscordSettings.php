<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;

class DiscordSettings
{
    public static function token(): string
    {
        $encrypted = Setting::valueFor('discord_bot_token');

        if ($encrypted === '') {
            return (string) config('discord.token');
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
