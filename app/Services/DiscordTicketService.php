<?php

namespace App\Services;

use App\Models\PurchaseOrder;
use App\Models\Setting;
use App\Support\DiscordSettings;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class DiscordTicketService
{
    private const CATEGORIES = [
        'payment' => 'Payment & Billing',
        'license' => 'License Assistance',
        'account' => 'Account Assistance',
        'technical' => 'Technical Support',
        'product' => 'Product Questions',
        'general' => 'General Support',
        'bug' => 'Bug Report',
    ];

    private const ACTIONS = ['claim', 'priority', 'close', 'reopen', 'transition'];

    private const WORKFLOW = [
        'in_progress' => 'In progress',
        'waiting_customer' => 'Waiting for customer',
        'waiting_staff' => 'Waiting for staff',
        'escalated' => 'Escalated',
        'resolved' => 'Resolved',
    ];

    public function __construct(
        private readonly DiscordBotService $bot,
        private readonly DiscordAccountCommands $accounts,
    ) {}

    public function enabled(): bool
    {
        return Setting::valueFor('discord_tickets_enabled') === '1';
    }

    public function panel(): array
    {
        if (! $this->enabled()) {
            return ['type' => 4, 'data' => ['flags' => 64, 'content' => 'Tickets are currently closed.']];
        }
        $options = [];
        foreach (self::CATEGORIES as $value => $label) {
            $options[] = compact('value', 'label');
        }

        return ['type' => 4, 'data' => ['flags' => 64, 'allowed_mentions' => ['parse' => []],
            'embeds' => [['title' => '🎫 Private Support', 'description' => 'Choose a department. Keep license keys, device IDs, and credentials private.', 'color' => 0x7C3AED]],
            'components' => [
                ['type' => 1, 'components' => [['type' => 3, 'custom_id' => 'kz:ticket:open', 'placeholder' => 'Choose a department', 'options' => $options]]],
                ['type' => 1, 'components' => [['type' => 2, 'style' => 2, 'label' => 'My Tickets', 'custom_id' => 'kz:ticket:mine']]],
            ],
        ]];
    }

    public function myTickets(string $user): array
    {
        $tickets = DB::table('discord_support_tickets')->where('owner_id', $user)->whereNotNull('channel_id')
            ->latest('id')->limit(5)->get(['id', 'category', 'status', 'channel_id']);
        $description = $tickets->isEmpty()
            ? 'No tickets yet.'
            : $tickets->map(fn (object $ticket): string => '**#'.$ticket->id.'** · '.(self::CATEGORIES[$ticket->category] ?? 'Support')
                .' · '.$ticket->status.' · <#'.$ticket->channel_id.'>')->join("\n");

        return ['type' => 4, 'data' => ['flags' => 64, 'allowed_mentions' => ['parse' => []],
            'embeds' => [['title' => '🎫 My Tickets', 'description' => $description, 'color' => 0x7C3AED]],
            'components' => [['type' => 1, 'components' => [
                ['type' => 2, 'style' => 1, 'label' => 'Support Center', 'custom_id' => 'kz:support'],
            ]]],
        ]];
    }

    public function accepts(string $action): bool
    {
        return str_starts_with($action, 'kz:ticket:')
            && (in_array(substr($action, strlen('kz:ticket:')), ['open', 'state', ...self::ACTIONS], true)
                || preg_match('/\Akz:ticket:queue:(claim|priority):[1-9][0-9]{0,17}\z/', $action) === 1);
    }

    public function intakeModal(mixed $category): ?array
    {
        if (! $this->enabled() || ! is_string($category) || ! isset(self::CATEGORIES[$category])) {
            return null;
        }

        return ['type' => 9, 'data' => ['custom_id' => 'kz:ticket:intake:'.$category, 'title' => 'Support · '.self::CATEGORIES[$category],
            'components' => [
                ['type' => 18, 'label' => 'Subject', 'component' => ['type' => 4, 'custom_id' => 'subject', 'style' => 1, 'min_length' => 5, 'max_length' => 100]],
                ['type' => 18, 'label' => 'Description', 'description' => 'Keep passwords, license keys, tokens and device IDs out of the form.',
                    'component' => ['type' => 4, 'custom_id' => 'description', 'style' => 2, 'min_length' => 20, 'max_length' => 1000]],
                ['type' => 18, 'label' => 'Invoice Reference (Optional)', 'component' => ['type' => 4, 'custom_id' => 'invoice', 'style' => 1, 'max_length' => 40, 'required' => false]],
            ],
        ]];
    }

    public function intake(mixed $customId, mixed $components): ?array
    {
        if (! is_string($customId) || ! str_starts_with($customId, 'kz:ticket:intake:') || ! is_array($components)) {
            return null;
        }
        $category = substr($customId, strlen('kz:ticket:intake:'));
        $values = [];
        foreach ($components as $row) {
            $input = data_get($row, 'component') ?? data_get($row, 'components.0');
            if (is_string($input['custom_id'] ?? null) && is_string($input['value'] ?? null)) {
                $values[$input['custom_id']] = trim($input['value']);
            }
        }
        $subject = $values['subject'] ?? '';
        $description = $values['description'] ?? '';
        $invoice = $values['invoice'] ?? '';
        if (! isset(self::CATEGORIES[$category]) || mb_strlen($subject) < 5 || mb_strlen($subject) > 100
            || mb_strlen($description) < 20 || mb_strlen($description) > 1000
            || preg_match('/\bKF-[A-Z0-9-]{8,}|\b(?:password|token|license[_ -]?key|hwid)\s*[:=]\s*\S+/iu', $subject."\n".$description)
            || ($invoice !== '' && ! preg_match('/\AKZ-[0-9]{6}-[A-Z0-9]{8}\z/', $invoice))) {
            return null;
        }

        return compact('category', 'subject', 'description', 'invoice');
    }

    public function workflowPanel(string $user, mixed $channel, array $roles): ?array
    {
        if (! $this->enabled() || ! DiscordSettings::snowflake($channel)
            || ! $this->accounts->staffAuthorized('support', $user, $roles)
            || ! DB::table('discord_support_tickets')->where('channel_id', $channel)->where('status', 'open')->exists()) {
            return null;
        }
        $options = [];
        foreach (self::WORKFLOW as $value => $label) {
            $options[] = compact('value', 'label');
        }

        return ['type' => 4, 'data' => ['flags' => 64, 'content' => 'Choose a ticket status.',
            'components' => [['type' => 1, 'components' => [['type' => 3, 'custom_id' => 'kz:ticket:transition', 'options' => $options]]]],
        ]];
    }

    public function perform(array $interaction, string $action, ?array $intake = null): void
    {
        $user = data_get($interaction, 'member.user.id');
        $reference = $interaction['id'];
        $token = $interaction['token'] ?? null;
        if (! is_string($token) || ! preg_match('/\A[A-Za-z0-9._-]{10,512}\z/', $token)) {
            return;
        }

        try {
            if (! $this->enabled()) {
                $message = 'Tickets are currently closed.';
            } elseif ($action === 'kz:ticket:open' && $intake !== null) {
                $message = $this->open($user, $reference, $intake);
            } elseif ($action === 'kz:ticket:open') {
                $message = 'Open /ticket and complete the support form.';
            } else {
                $roles = data_get($interaction, 'member.roles');
                $roles = is_array($roles) ? $roles : [];
                $channel = $interaction['channel_id'] ?? '';
                $verb = substr($action, 10);
                if (str_starts_with($verb, 'queue:')) {
                    [, $verb, $id] = explode(':', $verb, 3);
                    $channel = $channel === config('discord.tickets.operations_channel_id') && $this->accounts->staffAuthorized('support', $user, $roles)
                        ? (string) DB::table('discord_support_tickets')->where('id', $id)->value('channel_id') : '';
                }
                $message = $channel === '' ? 'Ticket access denied.'
                    : $this->action($user, $reference, $channel, $roles, $verb, data_get($interaction, 'data.values.0'));
            }
        } catch (\Throwable) {
            $message = 'The ticket request failed. Contact the Support Team.';
        }

        try {
            Http::asJson()->withoutRedirecting()->connectTimeout(3)->timeout(5)->patch(
                'https://discord.com/api/v10/webhooks/'.config('discord.application_id').'/'.$token.'/messages/@original',
                ['content' => $message, 'allowed_mentions' => ['parse' => []]]
            );
        } catch (\Throwable) {
            logger()->warning('Discord ticket interaction callback failed.');
        }
    }

    private function open(string $user, string $reference, array $intake): string
    {
        $category = $intake['category'];
        $related = null;
        if ($intake['invoice'] !== '') {
            $owner = $this->accounts->memberLicense($user);
            $related = $owner ? PurchaseOrder::where('owner_license_id', $owner->id)->where('number', $intake['invoice'])->value('id') : null;
            if (! $related) {
                return 'Enter an invoice reference owned by your linked account or leave the field blank.';
            }
        }
        $existing = DB::table('discord_support_tickets')->where('active_owner', $user)->first();
        if ($existing) {
            return $existing->channel_id ? 'Active ticket <#'.$existing->channel_id.'>' : 'Ticket creation is pending.';
        }
        if (DB::table('discord_support_tickets')->where('owner_id', $user)->where('created_at', '>', now()->subMinute())->exists()) {
            return 'Try again in one minute.';
        }

        $bot = $this->bot->identity();
        $guild = (string) config('discord.guild_id');
        $parent = (string) config('discord.tickets.category_id');
        $categoryResult = $this->bot->request('GET', '/channels/'.$parent);
        if (! $categoryResult->successful() || $categoryResult->json('guild_id') !== $guild || $categoryResult->json('type') !== 4) {
            throw new RuntimeException('Invalid support category.');
        }

        try {
            $id = DB::table('discord_support_tickets')->insertGetId(['interaction_id' => $reference, 'owner_id' => $user,
                'active_owner' => $user, 'category' => $category, 'status' => 'creating', 'subject' => $intake['subject'],
                'description' => $intake['description'], 'related_order_id' => $related, 'created_at' => now(), 'updated_at' => now()]);
        } catch (UniqueConstraintViolationException) {
            return 'A ticket already exists.';
        }

        $table = DB::table('discord_support_tickets')->where('id', $id);
        $channel = $this->bot->request('POST', '/guilds/'.$guild.'/channels', [
            'name' => '🎫・ticket-'.$id, 'type' => 0, 'parent_id' => $parent, 'topic' => 'KazuhaDev support case '.$id,
            'permission_overwrites' => $this->overwrites($bot, $user, false),
        ]);
        $channelId = $channel->json('id');
        if (! $channel->successful() || ! DiscordSettings::snowflake($channelId)) {
            if ($channel->clientError()) {
                $table->update(['status' => 'failed', 'active_owner' => null, 'updated_at' => now()]);
            }

            throw new RuntimeException('Ticket channel rejected.');
        }

        $table->update(['status' => 'open', 'channel_id' => $channelId, 'updated_at' => now()]);
        $this->record($id, $reference, $user, 'opened');
        $buttons = [];
        foreach (['claim', 'priority', 'state', 'close', 'reopen'] as $action) {
            $buttons[] = ['type' => 2, 'style' => $action === 'close' ? 4 : 2, 'label' => ucfirst($action), 'custom_id' => 'kz:ticket:'.$action];
        }
        try {
            $welcome = $this->bot->request('POST', '/channels/'.$channelId.'/messages', [
                'embeds' => [['title' => '🎫 '.self::CATEGORIES[$category].' · '.$intake['subject'],
                    'description' => $intake['description'], 'color' => 0x7C3AED]],
                'components' => [['type' => 1, 'components' => $buttons]], 'allowed_mentions' => ['parse' => []],
            ]);
            if (! $welcome->successful()) {
                logger()->warning('Discord ticket welcome rejected.', ['ticket_id' => $id, 'status' => $welcome->status()]);
            }
        } catch (\Throwable) {
            logger()->warning('Discord ticket welcome not delivered.', ['ticket_id' => $id]);
        }
        $this->notifyStaff($guild, $bot, $id);

        return 'Ticket #'.$id.' opened · <#'.$channelId.'>.';
    }

    private function notifyStaff(string $guild, string $bot, int $id): void
    {
        $channel = config('discord.tickets.operations_channel_id');
        if (! DiscordSettings::snowflake($channel)) {
            return;
        }
        try {
            $path = '/channels/'.$channel;
            $response = $this->bot->request('GET', $path);
            $overwrites = $response->json('permission_overwrites');
            if (! $response->successful() || $response->json('guild_id') !== $guild || $response->json('type') !== 0
                || ! str_ends_with((string) $response->json('name'), '・support-operations') || ! is_array($overwrites)) {
                return;
            }
            $everyoneDenied = false;
            $staff = (array) config('discord.tickets.staff_roles');
            foreach ($overwrites as $record) {
                $allowed = ((int) ($record['allow'] ?? 0) & 1024) !== 0;
                $subject = $record['id'] ?? null;
                if ($subject === $guild && ($record['type'] ?? null) === 0) {
                    $everyoneDenied = ! $allowed && (((int) ($record['deny'] ?? 0) & 1024) !== 0);
                }
                if ($allowed && ! (($record['type'] ?? null) === 0 && in_array($subject, $staff, true))
                    && ! (($record['type'] ?? null) === 1 && $subject === $bot)) {
                    return;
                }
            }
            if ($everyoneDenied) {
                $record = DB::table('discord_support_tickets')->where('id', $id);
                $ticket = $record->first();
                if (! $ticket || ! DiscordSettings::snowflake($ticket->channel_id)) {
                    return;
                }

                $actions = [['type' => 2, 'style' => 5, 'label' => 'Open Ticket', 'url' => 'https://discord.com/channels/'.$guild.'/'.$ticket->channel_id]];
                if ($ticket->status === 'open') {
                    if (! $ticket->assignee_id) {
                        $actions[] = ['type' => 2, 'style' => 1, 'label' => 'Claim', 'custom_id' => 'kz:ticket:queue:claim:'.$id];
                    }
                    $actions[] = ['type' => 2, 'style' => 2, 'label' => 'Toggle Priority', 'custom_id' => 'kz:ticket:queue:priority:'.$id];
                }
                $payload = [
                    'embeds' => [['title' => 'Customer Request #'.$id, 'description' => self::CATEGORIES[$ticket->category] ?? 'Support',
                        'color' => $ticket->priority === 'high' ? 0xF59E0B : 0x7C3AED,
                        'fields' => [
                            ['name' => 'State', 'value' => ucfirst(str_replace('_', ' ', $ticket->workflow_state ?? $ticket->status)), 'inline' => true],
                            ['name' => 'Priority', 'value' => ucfirst($ticket->priority), 'inline' => true],
                            ['name' => 'Assigned', 'value' => $ticket->assignee_id ? '<@'.$ticket->assignee_id.'>' : 'Unassigned', 'inline' => true],
                        ],
                    ]],
                    'components' => [['type' => 1, 'components' => $actions]],
                    'allowed_mentions' => ['parse' => []],
                ];
                $existing = $ticket->staff_notification_id;
                $result = DiscordSettings::snowflake($existing)
                    ? $this->bot->request('PATCH', $path.'/messages/'.$existing, $payload)
                    : $this->bot->request('POST', $path.'/messages', $payload + ['nonce' => 'kz-ticket-'.$id, 'enforce_nonce' => true]);
                if (! $result->successful()) {
                    logger()->warning('Discord ticket alert rejected.', ['ticket_id' => $id, 'status' => $result->status()]);
                } elseif ($existing === null && DiscordSettings::snowflake($result->json('id'))) {
                    $record->whereNull('staff_notification_id')->update(['staff_notification_id' => $result->json('id')]);
                }
            }
        } catch (\Throwable) {
            logger()->warning('Discord ticket alert not delivered.', ['ticket_id' => $id]);
        }
    }

    private function action(string $user, string $reference, string $channel, array $roles, string $action, mixed $state): string
    {
        $ticket = DB::table('discord_support_tickets')->where('channel_id', $channel)->first();
        if (! $ticket || (! ($action === 'close' && $user === $ticket->owner_id) && ! $this->accounts->staffAuthorized('support', $user, $roles))) {
            return 'Access denied.';
        }
        if ($action === 'transition' && (! is_string($state) || ! isset(self::WORKFLOW[$state]))) {
            return 'Invalid status.';
        }
        if (! $this->record($ticket->id, $reference, $user, 'requested_'.$action)) {
            return 'This action was already recorded.';
        }

        $query = DB::table('discord_support_tickets')->where('id', $ticket->id);
        if ($action === 'claim') {
            $saved = (clone $query)->where('status', 'open')->whereNull('assignee_id')
                ->update(['assignee_id' => $user, 'workflow_state' => 'assigned', 'updated_at' => now()]);
        } elseif ($action === 'priority') {
            $saved = (clone $query)->where('status', 'open')->where('priority', $ticket->priority)
                ->update(['priority' => $ticket->priority === 'normal' ? 'high' : 'normal', 'updated_at' => now()]);
        } elseif ($action === 'transition') {
            $saved = (clone $query)->where('status', 'open')->where('workflow_state', $ticket->workflow_state)
                ->update(['workflow_state' => $state, 'resolved_at' => $state === 'resolved' ? now() : null, 'updated_at' => now()]);
            $action = $state;
        } else {
            $opening = $action === 'reopen';
            $from = $opening ? 'closed' : 'open';
            $expectedOwner = $opening ? $ticket->owner_id : $ticket->active_owner;
            try {
                $saved = (clone $query)->where('status', $from)->update(['status' => 'changing', 'active_owner' => $expectedOwner, 'updated_at' => now()]);
            } catch (UniqueConstraintViolationException) {
                return 'Pemohon sudah memiliki tiket aktif / Requester has another open ticket.';
            }
            if ($saved) {
                $bot = $this->bot->identity();
                $result = $this->bot->request('PATCH', '/channels/'.$channel, ['permission_overwrites' => $this->overwrites($bot, $ticket->owner_id, ! $opening)]);
                if (! $result->successful()) {
                    if ($result->clientError()) {
                        $query->update(['status' => $from, 'active_owner' => $ticket->active_owner, 'updated_at' => now()]);
                    }

                    throw new RuntimeException('Ticket permission change rejected.');
                }
                $query->update(['status' => $opening ? 'open' : 'closed', 'workflow_state' => $opening ? 'open' : 'closed',
                    'resolved_at' => $opening ? null : $ticket->resolved_at,
                    'active_owner' => $opening ? $ticket->owner_id : null, 'updated_at' => now()]);
            }
        }
        if (! $saved) {
            return 'The ticket state has already changed.';
        }

        DB::table('discord_support_actions')->where('interaction_id', $reference)->update(['action' => $action]);
        if (DiscordSettings::snowflake($ticket->staff_notification_id)) {
            try {
                $this->notifyStaff((string) config('discord.guild_id'), $this->bot->identity(), $ticket->id);
            } catch (RuntimeException) {
                logger()->warning('Discord ticket alert refresh failed.', ['ticket_id' => $ticket->id]);
            }
        }

        return 'Action saved · '.$action;
    }

    private function overwrites(string $bot, string $owner, bool $closed): array
    {
        $overwrites = [
            ['id' => config('discord.guild_id'), 'type' => 0, 'allow' => '0', 'deny' => (string) (1024 | (1 << 35) | (1 << 36) | (1 << 38))],
            ['id' => $bot, 'type' => 1, 'allow' => '68608', 'deny' => '0'],
            ['id' => $owner, 'type' => 1, 'allow' => $closed ? '66560' : '68608', 'deny' => $closed ? '2048' : '0'],
        ];
        foreach ((array) config('discord.tickets.staff_roles') as $role) {
            $overwrites[] = ['id' => $role, 'type' => 0, 'allow' => '68608', 'deny' => '0'];
        }

        return $overwrites;
    }

    private function record(int $id, string $interaction, string $actor, string $action): bool
    {
        return DB::table('discord_support_actions')->insertOrIgnore(['discord_support_ticket_id' => $id, 'interaction_id' => $interaction,
            'actor_id' => $actor, 'action' => $action, 'created_at' => now()]) === 1;
    }
}
