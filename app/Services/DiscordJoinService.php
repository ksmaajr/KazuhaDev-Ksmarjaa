<?php

namespace App\Services;

use App\Models\Setting;
use App\Support\DiscordSettings;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DiscordJoinService
{
    public const STATUSES = [
        'pending' => 'Pending review',
        'revision' => 'Revision requested',
        'approved' => 'Approved',
        'rejected' => 'Rejected',
    ];

    private const QUESTIONS = [
        'language' => ['Language (ID or EN)', 2, 2, 1],
        'motivation' => ['Why would you like to join?', 20, 500, 2],
        'contribution' => ['Interests and contributions', 10, 400, 2],
        'rules' => ['Have you read the rules?', 3, 6, 1],
    ];

    public function __construct(private readonly DiscordBotService $bot) {}

    public function enabled(): bool
    {
        return Setting::valueFor('discord_join_enabled') === '1';
    }

    public function status(string $user): string
    {
        $application = DB::table('discord_join_applications')->where('discord_user_id', $user)->first();
        if (! $application) {
            if (config('discord.auto_approve_members')) {
                return 'Complete Discord screening if prompted. The Community Member role is assigned automatically.';
            }

            return 'No application found. Use /join to get started.';
        }

        $status = self::STATUSES[$application->status];
        if ($application->status === 'approved') {
            $status .= $application->role_sync === 'granted'
                ? ' · Community Member active.'
                : ' · Role assignment pending.';
        }

        return $status;
    }

    public function modal(string $user): array
    {
        if (config('discord.auto_approve_members')) {
            return $this->reply('Welcome! Complete Discord screening if prompted. Community Member is assigned automatically once screening is complete.');
        }

        if (! $this->enabled()) {
            return $this->reply('Applications are closed.');
        }

        $existing = DB::table('discord_join_applications')->where('discord_user_id', $user)->first();
        if ($existing && ! $this->maySubmit($existing)) {
            return $this->reply($this->status($user));
        }

        $components = [];
        foreach (self::QUESTIONS as $id => [$label, $min, $max, $style]) {
            $components[] = ['type' => 18, 'label' => $label, 'component' => [
                'type' => 4, 'custom_id' => $id, 'style' => $style, 'min_length' => $min,
                'max_length' => $max, 'required' => true,
                'placeholder' => match ($id) {
                    'rules' => 'YES',
                    'language' => 'ID / EN',
                    default => 'Do not include personal information',
                },
            ]];
        }

        return ['type' => 9, 'data' => ['custom_id' => 'kz:join-application:v1', 'title' => 'Join Application · KazuhaDev', 'components' => $components]];
    }

    public function submit(string $user, string $interaction, array $components): array
    {
        if (! $this->enabled() || ! DiscordSettings::snowflake($interaction)) {
            return $this->reply('Applications are closed.');
        }

        $answers = [];
        foreach ($components as $row) {
            $input = data_get($row, 'component') ?? data_get($row, 'components.0');
            $id = data_get($input, 'custom_id');
            $value = data_get($input, 'value');
            if (is_string($id) && is_string($value)) {
                $answers[$id] = trim($value);
            }
        }

        $language = strtolower($answers['language'] ?? '');
        $motivation = $answers['motivation'] ?? '';
        $contribution = $answers['contribution'] ?? '';
        if (! in_array($language, ['id', 'en'], true) || ! in_array(strtolower($answers['rules'] ?? ''), ['yes', 'setuju'], true)
            || mb_strlen($motivation) < 20 || mb_strlen($motivation) > 500 || mb_strlen($contribution) < 10 || mb_strlen($contribution) > 400) {
            return $this->reply('Check your answers and confirm the rules, then run /join again.');
        }

        try {
            $saved = DB::transaction(function () use ($user, $interaction, $language, $motivation, $contribution): bool {
                $query = DB::table('discord_join_applications')->where('discord_user_id', $user);
                $existing = $query->lockForUpdate()->first();
                if ($existing && (! $this->maySubmit($existing) || $existing->interaction_id === $interaction)) {
                    return false;
                }

                $data = ['interaction_id' => $interaction, 'language' => $language, 'motivation' => $motivation,
                    'contribution' => $contribution, 'status' => 'pending', 'version' => ($existing->version ?? 0) + 1,
                    'role_sync' => null, 'review_note' => null, 'reviewer_id' => null, 'submitted_at' => now(), 'updated_at' => now()];

                if ($existing) {
                    $query->update($data);
                    $applicationId = $existing->id;
                } else {
                    $applicationId = DB::table('discord_join_applications')->insertGetId($data + ['discord_user_id' => $user, 'created_at' => now()]);
                }

                DB::table('discord_join_reviews')->insert(['discord_join_application_id' => $applicationId,
                    'version' => $data['version'], 'action' => 'submitted', 'interaction_id' => $interaction, 'created_at' => now()]);

                return true;
            });
        } catch (UniqueConstraintViolationException) {
            $saved = false;
        }

        return $this->reply($saved
            ? 'Application received. Check /join-status.'
            : $this->status($user));
    }

    public function review(int $id, int $version, int $reviewer, string $decision, ?string $note): bool
    {
        return DB::transaction(function () use ($id, $version, $reviewer, $decision, $note): bool {
            $changed = DB::table('discord_join_applications')->where('id', $id)->where('version', $version)->where('status', 'pending')
                ->update(['status' => $decision, 'review_note' => $note, 'reviewer_id' => $reviewer,
                    'role_sync' => $decision === 'approved' ? 'pending' : null, 'updated_at' => now()]);
            if ($changed !== 1) {
                return false;
            }

            DB::table('discord_join_reviews')->insert(['discord_join_application_id' => $id, 'reviewer_id' => $reviewer,
                'version' => $version, 'action' => $decision, 'created_at' => now()]);

            return true;
        });
    }

    public function syncRoles(): int
    {
        if (! $this->enabled()) {
            return 0;
        }

        $stale = now()->subMinutes(10);
        $applications = DB::table('discord_join_applications')->where('status', 'approved')
            ->where(fn ($query) => $query->where('role_sync', 'pending')
                ->orWhere(fn ($retry) => $retry->whereIn('role_sync', ['retry', 'syncing'])->where('updated_at', '<', $stale)))
            ->limit(8)->get();
        if ($applications->isEmpty()) {
            return 0;
        }

        [$guild, $role] = $this->communityRole();

        $granted = 0;
        foreach ($applications as $application) {
            $query = DB::table('discord_join_applications')->where('id', $application->id);
            if (! (clone $query)->where('role_sync', $application->role_sync)->where('updated_at', $application->updated_at)
                ->update(['role_sync' => 'syncing', 'updated_at' => now()])) {
                continue;
            }

            try {
                $response = $this->bot->request('PUT', '/guilds/'.$guild.'/members/'.$application->discord_user_id.'/roles/'.$role);
                $state = match (true) {
                    $response->successful() => 'granted',
                    $response->status() === 404 => 'member_missing',
                    $response->status() === 429 || $response->serverError() => 'retry',
                    default => 'blocked',
                };
            } catch (RuntimeException) {
                $state = 'retry';
            }
            $query->update(['role_sync' => $state, 'updated_at' => now()]);
            $granted += (int) ($state === 'granted');
            if (in_array($state, ['retry', 'blocked'], true)) {
                break;
            }
        }

        return $granted;
    }

    public function approveMembers(): int
    {
        if (! config('discord.auto_approve_members') || DiscordSettings::token() === '') {
            return 0;
        }

        [$guild, $role] = $this->communityRole();
        $cacheKey = 'discord:auto-approve:'.$guild;
        $cursor = (string) Cache::get($cacheKey, '0');
        $path = '/guilds/'.$guild.'/members';
        $response = $this->bot->request('GET', $path.'?limit=100&after='.$cursor);
        if (! $response->successful() || ! is_array($response->json())) {
            throw new RuntimeException('Daftar anggota Discord gagal dibaca. Periksa Server Members Intent.');
        }

        $granted = 0;
        foreach ($response->json() as $member) {
            $id = data_get($member, 'user.id');
            if (! DiscordSettings::snowflake($id)) {
                continue;
            }
            if (! data_get($member, 'user.bot', false) && ! ($member['pending'] ?? false)
                && ! in_array($role, $member['roles'] ?? [], true)) {
                $result = $this->bot->request('PUT', $path.'/'.$id.'/roles/'.$role);
                if (! $result->successful() && $result->status() !== 404) {
                    throw new RuntimeException('Role Community Member belum dapat diberikan.');
                }
                $granted += (int) $result->successful();
            }
            Cache::put($cacheKey, $id, now()->addDay());
            if ($granted >= 12) {
                return $granted;
            }
        }
        if (count($response->json()) < 100) {
            Cache::forget($cacheKey);
        }

        return $granted;
    }

    private function communityRole(): array
    {
        $guild = (string) config('discord.guild_id');
        $role = (string) config('discord.community_role_id');
        $botId = $this->bot->identity();
        $roles = $this->bot->request('GET', '/guilds/'.$guild.'/roles');
        if (! $roles->successful() || ! is_array($roles->json())) {
            throw new RuntimeException('Role guild tidak tersedia.');
        }
        $target = collect($roles->json())->firstWhere('id', $role);
        if (! DiscordSettings::snowflake($role) || ($target['name'] ?? '') !== 'Community Member'
            || ($target['managed'] ?? true) || ($target['permissions'] ?? null) !== '0' || ($target['mentionable'] ?? true)) {
            throw new RuntimeException('Role Community Member tidak memenuhi konfigurasi.');
        }

        $member = $this->bot->request('GET', '/guilds/'.$guild.'/members/'.$botId);
        $botRoles = collect($roles->json())->whereIn('id', $member->json('roles') ?? []);
        $higher = $botRoles->contains(fn (array $candidate): bool => $candidate['position'] > $target['position']
            || ($candidate['position'] === $target['position'] && strcmp($candidate['id'], $target['id']) < 0));
        if (! $member->successful() || ! $higher) {
            throw new RuntimeException('Posisi bot harus lebih tinggi dari Community Member.');
        }

        return [$guild, $role];
    }

    private function maySubmit(object $application): bool
    {
        return $application->status === 'revision'
            || ($application->status === 'rejected' && now()->subDays(7)->gte($application->updated_at));
    }

    private function reply(string $text): array
    {
        return ['type' => 4, 'data' => ['content' => $text, 'flags' => 64, 'allowed_mentions' => ['parse' => []]]];
    }
}
