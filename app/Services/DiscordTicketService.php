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
            return ['type' => 4, 'data' => ['flags' => 64, 'content' => 'Tiket sedang ditutup / Tickets are disabled.']];
        }
        $options = [];
        foreach (self::CATEGORIES as $value => $label) {
            $options[] = compact('value', 'label');
        }

        return ['type' => 4, 'data' => ['flags' => 64, 'allowed_mentions' => ['parse' => []],
            'embeds' => [['title' => '🎫 Private Support', 'description' => 'Pilih kategori bantuan. Rahasiakan license key, HWID dan kredensial. / Choose a category. Keep license keys, hardware identifiers, and credentials private.', 'color' => 0x7C3AED]],
            'components' => [['type' => 1, 'components' => [['type' => 3, 'custom_id' => 'kz:ticket:open', 'placeholder' => 'Pilih kategori / Choose a category', 'options' => $options]]]],
        ]];
    }

    public function accepts(string $action): bool
    {
        return str_starts_with($action, 'kz:ticket:')
            && in_array(substr($action, strlen('kz:ticket:')), ['open', 'state', ...self::ACTIONS], true);
    }

    public function intakeModal(mixed $category): ?array
    {
        if (! $this->enabled() || ! is_string($category) || ! isset(self::CATEGORIES[$category])) {
            return null;
        }

        return ['type' => 9, 'data' => ['custom_id' => 'kz:ticket:intake:'.$category, 'title' => 'Support · '.self::CATEGORIES[$category],
            'components' => [
                ['type' => 18, 'label' => 'Subjek / Subject', 'component' => ['type' => 4, 'custom_id' => 'subject', 'style' => 1, 'min_length' => 5, 'max_length' => 100]],
                ['type' => 18, 'label' => 'Uraian / Description', 'description' => 'Jangan masukkan password, license key, token, atau HWID.',
                    'component' => ['type' => 4, 'custom_id' => 'description', 'style' => 2, 'min_length' => 20, 'max_length' => 1000]],
                ['type' => 18, 'label' => 'Nomor invoice (opsional)', 'component' => ['type' => 4, 'custom_id' => 'invoice', 'style' => 1, 'max_length' => 40, 'required' => false]],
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

        return ['type' => 4, 'data' => ['flags' => 64, 'content' => 'Pilih status penanganan tiket.',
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
                $message = 'Tiket sedang ditutup / Tickets are disabled.';
            } elseif ($action === 'kz:ticket:open' && $intake !== null) {
                $message = $this->open($user, $reference, $intake);
            } elseif ($action === 'kz:ticket:open') {
                $message = 'Buka /ticket dan isi formulir tiket.';
            } else {
                $roles = data_get($interaction, 'member.roles');
                $message = $this->action($user, $reference, $interaction['channel_id'] ?? '', is_array($roles) ? $roles : [], substr($action, 10), data_get($interaction, 'data.values.0'));
            }
        } catch (\Throwable) {
            $message = 'Gagal memproses tiket. Hubungi Support Team. / Ticket request failed. Contact Support Team.';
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
                return 'Gunakan nomor invoice milik akun tertaut atau kosongkan kolom invoice.';
            }
        }
        $existing = DB::table('discord_support_tickets')->where('active_owner', $user)->first();
        if ($existing) {
            return $existing->channel_id ? 'Tiket aktif / Active ticket <#'.$existing->channel_id.'>' : 'Tiket sedang dibuat / Ticket pending.';
        }
        if (DB::table('discord_support_tickets')->where('owner_id', $user)->where('created_at', '>', now()->subMinute())->exists()) {
            return 'Coba lagi dalam satu menit / Try again in one minute.';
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
            return 'Tiket sudah ada / Ticket already exists.';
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
        $this->notifyStaff($guild, $bot, $id, $category, $channelId);

        return 'Tiket dibuka / Ticket opened <#'.$channelId.'>.';
    }

    private function notifyStaff(string $guild, string $bot, int $id, string $category, string $caseChannel): void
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
                $result = $this->bot->request('POST', $path.'/messages', [
                    'embeds' => [['title' => 'Tiket baru #'.$id, 'description' => self::CATEGORIES[$category]."\n<#".$caseChannel.'> · Belum diambil', 'color' => 0x7C3AED]],
                    'allowed_mentions' => ['parse' => []],
                ]);
                if (! $result->successful()) {
                    logger()->warning('Discord ticket alert rejected.', ['ticket_id' => $id, 'status' => $result->status()]);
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
            return 'Akses ditolak / Access denied.';
        }
        if ($action === 'transition' && (! is_string($state) || ! isset(self::WORKFLOW[$state]))) {
            return 'Status tidak valid / Invalid status.';
        }
        if (! $this->record($ticket->id, $reference, $user, 'requested_'.$action)) {
            return 'Tindakan sudah dicatat / Action already recorded.';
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
            return 'Status tiket sudah berubah / Ticket state already changed.';
        }

        DB::table('discord_support_actions')->where('interaction_id', $reference)->update(['action' => $action]);

        return 'Tindakan tersimpan / Action saved · '.$action;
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
