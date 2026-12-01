<?php

namespace App\Services;

use App\Support\DiscordSettings;
use RuntimeException;

class DiscordChannelPanels
{
    public function __construct(private readonly DiscordBotService $bot) {}

    public function definitions(): array
    {
        $definitions = json_decode(file_get_contents(config_path('discord-panels.json')), true, 512, JSON_THROW_ON_ERROR);
        $definitions['member-dashboard']['channel'] = config('discord.member_panel.channel_id');
        $definitions['member-dashboard']['message'] = config('discord.member_panel.message_id');

        return $definitions;
    }

    public function components(array $buttons): array
    {
        return array_map(fn (array $row): array => ['type' => 1, 'components' => array_map(
            fn (array $button): array => ['type' => 2, 'style' => $button['style'] ?? 2, 'label' => $button['label'], 'custom_id' => $button['id']]
                + (isset($button['emoji']) ? ['emoji' => ['name' => $button['emoji']]] : []),
            $row
        )], array_chunk($buttons, 5));
    }

    public function publish(?string $only = null): array
    {
        $definitions = $this->definitions();
        if ($only !== null && ! isset($definitions[$only])) {
            throw new RuntimeException('Nama panel tidak terdaftar.');
        }
        $app = $this->bot->request('GET', '/applications/@me');
        $id = config('discord.application_id');
        if (! $app->successful() || $app->json('id') !== $id || $app->json('interactions_endpoint_url') !== route('discord.interactions')
            || DiscordSettings::publicKey() === '' || $app->json('verify_key') !== DiscordSettings::publicKey()) {
            throw new RuntimeException('Identitas bot, public key, atau endpoint aktif berbeda dari konfigurasi.');
        }

        $targets = $only === null ? $definitions : [$only => $definitions[$only]];
        $paths = [];
        foreach ($targets as $name => $panel) {
            if (! DiscordSettings::snowflake($panel['channel']) || ! DiscordSettings::snowflake($panel['message'])) {
                throw new RuntimeException('ID panel tidak valid: '.$name);
            }
            $path = '/channels/'.$panel['channel'];
            $channel = $this->bot->request('GET', $path);
            $messagePath = $path.'/messages/'.$panel['message'];
            $message = $this->bot->request('GET', $messagePath);
            $actualName = (string) $channel->json('name');
            if (! $channel->successful() || $channel->json('guild_id') !== config('discord.guild_id') || $channel->json('type') !== 0
                || ($actualName !== $name && ! str_ends_with($actualName, '・'.$name))
                || ! $message->successful() || $message->json('author.id') !== $id || $message->json('channel_id') !== $panel['channel']) {
                throw new RuntimeException('Kanal atau pesan bot tidak dapat diverifikasi: '.$name);
            }
            $components = $this->components($panel['buttons']);
            $current = collect($message->json('components') ?? [])->map(fn (array $row): array => [
                'type' => $row['type'],
                'components' => array_map(fn (array $button): array => [
                    'type' => $button['type'], 'style' => $button['style'] ?? null, 'label' => $button['label'] ?? null,
                    'custom_id' => $button['custom_id'] ?? null,
                ] + (isset($button['emoji']['name']) ? ['emoji' => ['name' => $button['emoji']['name']]] : []), $row['components'] ?? []),
            ])->all();
            if ($current !== $components) {
                $paths[$name] = [$messagePath, $components];
            }
        }

        $updated = [];
        foreach ($paths as $name => [$path, $components]) {
            if (! $this->bot->request('PATCH', $path, ['components' => $components, 'allowed_mentions' => ['parse' => []]])->successful()) {
                throw new RuntimeException('Discord menolak pembaruan panel '.$name.'. Jalankan kembali untuk melanjutkan.');
            }
            $updated[] = $name;
        }

        return $updated;
    }
}
