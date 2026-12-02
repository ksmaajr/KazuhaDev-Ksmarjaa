<?php

namespace App\Services;

use App\Models\LicenseEvent;
use Illuminate\Support\Facades\DB;

class DiscordSystemPanels
{
    public const SCREENS = [
        'system' => ['System Overview', 'system'],
        'api' => ['Application Health', 'system'],
        'health' => ['Server Health', 'system'],
        'deployments' => ['Deployment Records', 'system'],
        'security' => ['Security Activity', 'system'],
        'errors' => ['Delivery Errors', 'system'],
        'webhooks' => ['Webhook Diagnostics', 'system'],
        'ticket-log' => ['Ticket Audit', 'support'],
        'moderation' => ['Moderation Activity', 'moderation'],
        'audit' => ['Administration Audit', 'administration'],
    ];

    public function __construct(private readonly DiscordAccountCommands $accounts, private readonly DiscordBotService $bot) {}

    public function respond(string $screen, string $user, array $roles): array
    {
        [$title, $scope] = self::SCREENS[$screen];
        $authorized = $this->accounts->staffAuthorized($scope, $user, $roles);
        $description = $authorized ? $this->read($screen) : 'Link a website administrator account and use the required Discord role.';
        $link = match ($screen) {
            'api' => ['Open API Console', route('api.console')],
            'webhooks', 'errors' => ['Open Bot Settings', route('discord.settings')],
            'ticket-log' => ['Open Support Tickets', route('discord.support.index')],
            default => ['Open Activity History', route('activity')],
        };
        if (! $authorized) {
            $link = ['Link Admin Account', route('discord.account.admin')];
        }
        $actions = [['type' => 2, 'style' => 5, 'label' => $link[0], 'url' => $link[1]]];
        if ($authorized) {
            $actions[] = ['type' => 2, 'style' => 1, 'label' => 'Refresh', 'custom_id' => 'kz:ops:'.$screen];
        }

        return ['type' => 4, 'data' => ['flags' => 64, 'allowed_mentions' => ['parse' => []],
            'embeds' => [['title' => $title, 'description' => $description, 'color' => 0x7C3AED, 'timestamp' => now()->toIso8601String()]],
            'components' => [['type' => 1, 'components' => $actions]],
        ]];
    }

    private function read(string $screen): string
    {
        return match ($screen) {
            'system', 'api', 'health' => $this->health($screen),
            'deployments' => $this->events(['deployment_completed'], 'No deployment records have been submitted by the VPS deploy process.'),
            'security' => $this->events(['revoked', 'hwid_reset', 'discord_account_unlinked'], 'No matching access changes were recorded.'),
            'errors', 'webhooks' => $this->deliveries(),
            'ticket-log' => $this->ticketLog(),
            'moderation' => $this->moderationLog(),
            'audit' => $this->events(['discord_settings_updated', 'payment_settings_updated', 'admin_created', 'discord_publication_sent'], 'No matching administration events were recorded.'),
        };
    }

    private function health(string $screen): string
    {
        $start = hrtime(true);
        DB::selectOne('select 1');
        $latency = round((hrtime(true) - $start) / 1_000_000, 1);
        $summary = '**Application** · Responding'."\n".'**Database** · Reachable ('.$latency.' ms)';
        if ($screen === 'health' || $screen === 'system') {
            $free = @disk_free_space(storage_path());
            if ($free !== false) {
                $summary .= "\n**Application storage** · ".number_format($free / (1024 ** 3), 1).' GiB available';
            }
        }

        return $summary."\n\nThis check runs from Laravel. External availability, host CPU and scheduler health require separate telemetry.";
    }

    private function deliveries(): string
    {
        $counts = DB::table('discord_deliveries')->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return '**Sent** · '.($counts['sent'] ?? 0)."\n**Retry scheduled** · ".($counts['retry'] ?? 0)
            ."\n**Failed** · ".($counts['failed'] ?? 0)."\n**Outcome unknown** · ".($counts['uncertain'] ?? 0)
            ."\n\nUse Bot Settings to send a labeled test. These totals cover recorded Discord deliveries.";
    }

    private function events(array $actions, string $empty): string
    {
        $events = LicenseEvent::whereIn('action', $actions)->latest('id')->limit(6)->get(['id', 'action', 'created_at']);

        return $events->isEmpty() ? $empty : $events->map(fn (LicenseEvent $event): string => '• #'.$event->id.' · '
            .ucwords(str_replace('_', ' ', $event->action)).' · <t:'.$event->created_at->timestamp.':R>')->join("\n");
    }

    private function ticketLog(): string
    {
        $events = DB::table('discord_support_actions')->latest('id')->limit(6)->get(['discord_support_ticket_id', 'action']);

        return $events->isEmpty() ? 'No ticket actions have been recorded.' : $events->map(fn (object $event): string => '• Ticket #'
            .$event->discord_support_ticket_id.' · '.ucwords(str_replace('_', ' ', $event->action)))->join("\n");
    }

    private function moderationLog(): string
    {
        $audit = $this->bot->request('GET', '/guilds/'.config('discord.guild_id').'/audit-logs?limit=50');
        if (! $audit->successful()) {
            return 'Discord audit logs are unavailable. Check whether the bot has View Audit Log permission.';
        }
        $actions = [20 => 'Member Kick', 22 => 'Member Ban', 23 => 'Member Unban', 25 => 'Member Role Update', 72 => 'Message Deletion', 73 => 'Bulk Message Deletion'];
        $recent = collect($audit->json('audit_log_entries') ?? [])->filter(fn (array $entry): bool => isset($actions[$entry['action_type'] ?? 0]))->take(6);

        return $recent->isEmpty() ? 'No matching moderation actions in the latest 50 audit entries.'
            : $recent->map(fn (array $entry): string => '• '.$actions[$entry['action_type']].' · #'.$entry['id'])->join("\n");
    }
}
