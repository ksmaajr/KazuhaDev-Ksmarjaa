<?php

namespace App\Services;

use App\Models\Game;
use Illuminate\Support\Facades\DB;

class DiscordPanelActions
{
    private const FAQ = [
        'purchase' => ['Purchases', 'Choose an available package and review its price and duration. Confirm to create an invoice.'],
        'payment' => ['Payments', 'Open your invoices and resume payment by QRIS. Status updates after gateway verification.'],
        'license' => ['Licenses', 'Link your account, then open My License. Keep keys and device details out of Discord conversations.'],
        'renewal' => ['Renewals', 'Choose a renewal package for your linked license. Check any existing invoices first.'],
        'account' => ['Account', 'Start with Verify Account. Authorize Discord through the official portal.'],
        'device' => ['Device / HWID', 'If your device changes, check the reset option in the portal or open a ticket. Keep device IDs private.'],
        'technical' => ['Technical Support', 'Note your app version, the steps that caused the issue, and the redacted error message. Then open a private ticket.'],
    ];

    public function __construct(private readonly DiscordChannelPanels $panels) {}

    public function handles(string $action): bool
    {
        return in_array($action, ['guide', 'rules', 'faq', 'faq:topic', 'releases', 'health'], true);
    }

    public function respond(string $action, mixed $topic): array
    {
        if ($action === 'guide') {
            return $this->guide();
        }

        $description = match ($action) {
            'rules' => 'Read the server rules and complete Discord screening if prompted.',
            'faq:topic' => is_string($topic) && isset(self::FAQ[$topic]) ? self::FAQ[$topic][1] : 'That topic is unavailable. Choose another one from Help Center.',
            'faq' => 'Choose a topic to see the guide.',
            'releases' => $this->releases(),
            'health' => DB::selectOne('select 1') !== null ? 'The application and database responded. Gateway, VPS, and scheduler status are unknown.' : 'Database status is unknown.',
            default => 'Choose what you want to do.',
        };
        $buttons = match ($action) {
            'rules' => [['label' => 'Membership Status', 'id' => 'kz:join-status']],
            default => [['label' => 'Open Private Ticket', 'id' => 'kz:support']],
        };
        $components = $this->panels->components($buttons);
        if ($action === 'rules') {
            $rulesChannel = $this->panels->definitions()['rules']['channel'];
            $components[0]['components'][] = ['type' => 2, 'style' => 5, 'label' => 'Open Rules Channel',
                'url' => 'https://discord.com/channels/'.config('discord.guild_id').'/'.$rulesChannel];
        }
        if (str_starts_with($action, 'faq')) {
            $options = [];
            foreach (self::FAQ as $key => [$label]) {
                $options[] = ['label' => $label, 'value' => $key];
            }
            array_unshift($components, ['type' => 1, 'components' => [
                ['type' => 3, 'custom_id' => 'kz:faq:topic', 'placeholder' => 'Choose a Topic', 'options' => $options],
            ]]);
        }

        return ['type' => 4, 'data' => ['flags' => 64, 'allowed_mentions' => ['parse' => []], 'content' => $description, 'components' => $components]];
    }

    private function guide(): array
    {
        $panels = $this->panels->definitions();
        $path = 'https://discord.com/channels/'.config('discord.guild_id').'/';
        $links = [];
        foreach ([
            ['rules', 'Rules', '📖'],
            ['buy-license', 'Buy a License', '🛒'],
            ['verify-account', 'Verify Account', '🔗'],
            ['member-dashboard', 'Dashboard', '👤'],
            ['create-ticket', 'Support', '🎫'],
        ] as [$channel, $label, $emoji]) {
            $links[] = ['type' => 2, 'style' => 5, 'label' => $label, 'emoji' => ['name' => $emoji], 'url' => $path.$panels[$channel]['channel']];
        }

        return ['type' => 4, 'data' => ['flags' => 64 | (1 << 15), 'allowed_mentions' => ['parse' => []],
            'components' => [['type' => 17, 'accent_color' => 0x7C3AED, 'components' => [
                ['type' => 10, 'content' => '-# KAZUHADEV / ONBOARDING'."\n".'## Getting Started'],
                ['type' => 10, 'content' => 'Read the rules and complete screening if prompted. After payment, verify your key and link Discord to unlock the dashboard.'],
                ['type' => 14, 'divider' => true, 'spacing' => 1],
                ['type' => 1, 'components' => $links],
            ]]],
        ]];
    }

    private function releases(): string
    {
        $releases = Game::whereNotNull('release_version')->where('release_version', '<>', '')
            ->latest('updated_at')->limit(10)->get(['name', 'release_version']);
        if ($releases->isEmpty()) {
            return 'No release versions have been published.';
        }

        return $releases->map(fn (Game $game): string => '• '.mb_substr($game->name, 0, 75).' · '.mb_substr($game->release_version, 0, 40))->join("\n");
    }
}
