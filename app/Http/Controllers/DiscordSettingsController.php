<?php

namespace App\Http\Controllers;

use App\Models\LicenseEvent;
use App\Models\Setting;
use App\Services\DiscordBotService;
use App\Support\DiscordSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;

class DiscordSettingsController extends Controller
{
    public function edit(): View
    {
        return view('discord-settings', [
            'tokenConfigured' => DiscordSettings::token() !== '',
            'oauthConfigured' => DiscordSettings::oauthSecret() !== '',
            'publicKey' => DiscordSettings::publicKey(),
            'production' => DiscordSettings::channel('production'),
            'sandbox' => DiscordSettings::channel('sandbox'),
            'ticketsEnabled' => Setting::valueFor('discord_tickets_enabled') === '1',
            'joinEnabled' => Setting::valueFor('discord_join_enabled') === '1',
            'enabled' => Setting::valueFor('discord_payment_enabled_at') !== '',
            'results' => DB::table('discord_deliveries')->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'discord_bot_token' => ['nullable', 'string', 'regex:/\A[A-Za-z0-9._-]{10,256}\z/'],
            'discord_oauth_client_secret' => ['nullable', 'string', 'regex:/\A[A-Za-z0-9._-]{10,256}\z/'],
            'public_key' => ['nullable', 'string', 'regex:/\A[0-9a-f]{64}\z/i'],
            'production' => ['nullable', 'string', 'regex:/\A[0-9]{17,20}\z/', 'different:sandbox'],
            'sandbox' => ['nullable', 'string', 'regex:/\A[0-9]{17,20}\z/'],
            'enabled' => ['nullable', 'boolean'],
            'tickets_enabled' => ['nullable', 'boolean'],
            'join_enabled' => ['nullable', 'boolean'],
        ]);
        $enabled = (bool) ($data['enabled'] ?? false);

        if ($enabled && (blank($data['production'] ?? null) || blank($data['sandbox'] ?? null)
            || (blank($data['discord_bot_token'] ?? null) && DiscordSettings::token() === ''))) {
            throw ValidationException::withMessages(['enabled' => 'Lengkapi token dan kedua channel untuk mengaktifkan notifikasi.']);
        }

        DB::transaction(function () use ($data, $enabled, $request): void {
            if (filled($data['discord_bot_token'] ?? null)) {
                $this->save('discord_bot_token', Crypt::encryptString($data['discord_bot_token']));
            }
            if (filled($data['discord_oauth_client_secret'] ?? null)) {
                $this->save('discord_oauth_client_secret', Crypt::encryptString($data['discord_oauth_client_secret']));
            }

            if (filled($data['public_key'] ?? null)) {
                $this->save('discord_public_key', strtolower($data['public_key']));
            }

            $this->save('discord_tickets_enabled', ! empty($data['tickets_enabled']) ? '1' : '0');
            $this->save('discord_join_enabled', ! empty($data['join_enabled']) ? '1' : '0');
            $this->save('discord_channel_production', $data['production'] ?? '');
            $this->save('discord_channel_sandbox', $data['sandbox'] ?? '');
            $since = Setting::valueFor('discord_payment_enabled_at');
            $this->save('discord_payment_enabled_at', $enabled ? ($since ?: now()->toDateTimeString()) : '');
            LicenseEvent::create(['user_id' => $request->user()->id, 'action' => 'discord_settings_updated', 'metadata' => ['payments_enabled' => $enabled]]);
        });

        return redirect()->route('discord.settings')->with('success', 'Pengaturan Discord disimpan.');
    }

    public function test(DiscordBotService $bot): RedirectResponse
    {
        try {
            $id = $bot->identity();
            $sandbox = DiscordSettings::channel('sandbox');
            $production = DiscordSettings::channel('production');
            if (! DiscordSettings::snowflake($sandbox) || ! DiscordSettings::snowflake($production) || $sandbox === $production) {
                throw new RuntimeException('Atur ID channel production dan sandbox yang terpisah.');
            }

            $bot->verifyDestination($production, 'production', $id);
            $bot->verifyDestination($sandbox, 'sandbox', $id);
            $response = $bot->request('POST', '/channels/'.$sandbox.'/messages', [
                'allowed_mentions' => ['parse' => []],
                'embeds' => [['title' => 'TEST · KazuhaDev', 'description' => 'SANDBOX — SIMULATION ONLY', 'color' => 0xF59E0B]],
            ]);

            if (! $response->successful()) {
                throw new RuntimeException('Pengiriman tes Discord gagal (HTTP '.$response->status().').');
            }
        } catch (RuntimeException $error) {
            return redirect()->route('discord.settings')->withErrors(['discord' => $error->getMessage()]);
        }

        return redirect()->route('discord.settings')->with('success', 'Bot dan kedua channel terverifikasi. Pesan TEST dikirim ke sandbox.');
    }

    public function commands(DiscordBotService $bot): RedirectResponse
    {
        if (DiscordSettings::publicKey() === '' || ! function_exists('sodium_crypto_sign_verify_detached')) {
            return redirect()->route('discord.settings')->withErrors(['discord' => 'Atur public key dan pastikan ekstensi Sodium tersedia.']);
        }

        try {
            $bot->syncCommands();
        } catch (RuntimeException $error) {
            return redirect()->route('discord.settings')->withErrors(['discord' => $error->getMessage()]);
        }

        return redirect()->route('discord.settings')->with('success', 'Command guild telah disinkronkan.');
    }

    private function save(string $name, string $value): void
    {
        Setting::updateOrCreate(['name' => $name], ['value' => $value]);
    }
}
