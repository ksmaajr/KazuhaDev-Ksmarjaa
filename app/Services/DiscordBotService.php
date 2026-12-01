<?php

namespace App\Services;

use App\Support\DiscordSettings;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class DiscordBotService
{
    private const API = 'https://discord.com/api/v10';

    public const COMMANDS = [
        'member-dashboard' => 'Buka dashboard member privat / Open private member dashboard',
        'buy' => 'Pilih paket aktif dan buat invoice / Choose a plan',
        'join' => 'Ajukan Community Member / Apply to join',
        'join-status' => 'Cek status pendaftaran / Check application status',
        'help' => 'Panduan KazuhaDev / KazuhaDev help',
        'website' => 'Buka website / Open website',
        'shop' => 'Buka toko / Open store',
        'packages' => 'Lihat paket aktif / View active packages',
        'games' => 'Lihat katalog game / View game catalog',
        'status' => 'Cek koneksi portal / Check portal connectivity',
        'ticket' => 'Buka tiket privat / Open a private ticket',
        'support' => 'Panduan bantuan / Support guide',
    ];

    public function request(string $method, string $path, array $data = []): Response
    {
        $token = DiscordSettings::token();
        if (! preg_match('/\A[A-Za-z0-9._-]{10,256}\z/', $token)) {
            throw new RuntimeException('Token bot belum tersedia.');
        }

        try {
            return Http::acceptJson()->asJson()
                ->withHeaders(['Authorization' => 'Bot '.$token, 'User-Agent' => 'DiscordBot (https://github.com/ksmaajr/KazuhaDev-Ksmarjaa, 1.0.0)'])
                ->withoutRedirecting()->connectTimeout(3)->timeout(6)
                ->send($method, self::API.$path, $data === [] ? [] : ['json' => $data]);
        } catch (ConnectionException) {
            throw new RuntimeException('Koneksi Discord gagal.');
        }
    }

    public function identity(): string
    {
        $response = $this->request('GET', '/oauth2/applications/@me');
        $id = $response->json('id');

        if (! $response->successful() || ! DiscordSettings::snowflake($id) || $id !== config('discord.application_id')) {
            throw new RuntimeException('Token tidak cocok dengan aplikasi Discord KazuhaDev.');
        }

        return $id;
    }

    public function verifyDestination(string $channel, string $environment, string $botId): void
    {
        $this->verifyPrivateDestination($channel, $environment === 'sandbox' ? 'sandbox-payments' : 'payment-events', $botId);
    }

    public function verifyPrivateDestination(string $channel, string $expectedName, string $botId, ?array $roleIds = null): void
    {
        $guild = (string) config('discord.guild_id');
        $response = $this->request('GET', '/channels/'.$channel);
        $name = $response->json('name');
        $overwrites = $response->json('permission_overwrites');

        if (! $response->successful() || $response->json('guild_id') !== $guild || $response->json('type') !== 0
            || ! is_string($name) || ($name !== $expectedName && ! str_ends_with($name, '・'.$expectedName))
            || ! is_array($overwrites)) {
            throw new RuntimeException('Channel tujuan tidak cocok dengan lingkungan atau guild.');
        }

        $rolesResponse = $this->request('GET', '/guilds/'.$guild.'/roles');
        if (! $rolesResponse->successful() || ! is_array($rolesResponse->json())) {
            throw new RuntimeException('Role Discord tidak dapat diverifikasi.');
        }

        $allowedRoles = array_column(array_filter($rolesResponse->json(), fn (array $role): bool => ($roleIds === null
            ? in_array($role['name'] ?? '', ['Founder', 'Management', 'Finance Team'], true)
            : in_array($role['id'] ?? '', $roleIds, true))
            && ($role['permissions'] ?? null) === '0' && ($role['managed'] ?? true) === false
        ), 'id');
        $everyoneDenied = false;

        foreach ($overwrites as $overwrite) {
            $id = $overwrite['id'] ?? null;
            $type = $overwrite['type'] ?? null;
            $viewAllowed = ((int) ($overwrite['allow'] ?? 0) & 1024) !== 0;
            if ($type === 0 && $id === $guild) {
                $everyoneDenied = ((int) ($overwrite['deny'] ?? 0) & 1024) !== 0 && ! $viewAllowed;
            }
            if ($viewAllowed && ! ($type === 1 && $id === $botId) && ! ($type === 0 && in_array($id, $allowedRoles, true))) {
                throw new RuntimeException('Channel memiliki akses di luar role yang disetujui.');
            }
        }

        if (! $everyoneDenied) {
            throw new RuntimeException('Channel tujuan harus menolak View Channel untuk @everyone.');
        }
    }

    public function syncCommands(): void
    {
        $app = $this->identity();
        $guild = config('discord.guild_id');
        $path = '/applications/'.$app.'/guilds/'.$guild.'/commands';
        $current = $this->request('GET', $path);

        if (! $current->successful() || ! is_array($current->json())) {
            throw new RuntimeException('Gagal membaca command guild.');
        }

        foreach (self::COMMANDS + DiscordAccountCommands::DESCRIPTIONS as $name => $description) {
            $existing = collect($current->json())->first(fn (array $command): bool => ($command['name'] ?? null) === $name && ($command['type'] ?? null) === 1);
            if ($existing !== null && ($existing['description'] ?? null) === $description) {
                continue;
            }

            $body = ['name' => $name, 'description' => $description];
            $result = $existing === null
                ? $this->request('POST', $path, $body + ['type' => 1])
                : $this->request('PATCH', $path.'/'.$existing['id'], $body);

            if (! $result->successful()) {
                throw new RuntimeException('Sinkronisasi berhenti di /'.$name.' (HTTP '.$result->status().'). Jalankan ulang untuk melanjutkan.');
            }
        }
    }
}
