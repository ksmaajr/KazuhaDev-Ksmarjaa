<?php

namespace App\Services;

use App\Models\LicenseKey;
use App\Models\PurchaseOrder;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DiscordAccountCommands
{
    public const DESCRIPTIONS = [
        'verify' => 'Link member account',
        'profile' => 'View member status',
        'mylicense' => 'View license status',
        'myorders' => 'View your invoices',
        'invoice' => 'View latest invoice',
        'renew' => 'Open official renewal',
        'unlink' => 'Manage member link',
        'admin' => 'Open admin workspace',
        'sales' => 'Today sales summary',
        'revenue' => 'Seven-day revenue',
        'finance-report' => 'Monthly finance',
        'orders' => 'Order overview',
        'licenses' => 'License overview',
        'support-queue' => 'Private support queue',
    ];

    public function response(string $name, string $discordId, array $roles): string
    {
        if (in_array($name, ['verify', 'unlink'], true)) {
            return route('discord.account.member');
        }
        if ($name === 'admin') {
            return route('discord.account.admin');
        }
        if (in_array($name, ['sales', 'revenue', 'finance-report', 'orders', 'licenses'], true)) {
            return $this->staff($name, $discordId, $roles);
        }

        $license = $this->memberLicense($discordId);
        if (! $license) {
            return "Akun member belum tertaut atau akses sudah dicabut. / Member account unlinked or access revoked.\n".route('discord.account.member');
        }

        if ($name === 'renew') {
            return route('member.renew');
        }

        if (in_array($name, ['profile', 'mylicense'], true)) {
            $time = $license->expires_at?->setTimezone('Asia/Jakarta')->format('d M Y H:i');

            return 'Status · '.$license->status().' · Expiry · '.($time ? $time.' WIB' : '—')."\n".route('member.dashboard');
        }

        $orders = PurchaseOrder::where(fn ($query) => $query->where('owner_license_id', $license->id)
            ->orWhere('issued_license_id', $license->id))
            ->where(fn ($query) => $query->whereNull('gateway_mode')->orWhere('gateway_mode', '<>', 'sandbox'))
            ->latest('id')->limit($name === 'invoice' ? 1 : 5)->get(['status', 'number']);
        $lines = $orders->map(fn (PurchaseOrder $order): string => preg_replace('/[^A-Za-z0-9_-]/', '', $order->number).' · '.$order->status);

        return ($lines->isEmpty() ? 'Belum ada invoice / No invoices' : $lines->join("\n"))."\n".route('member.dashboard');
    }

    public function memberLicense(string $discordId): ?LicenseKey
    {
        $id = $this->linked('member', $discordId);

        return $id ? LicenseKey::query()->whereNull('revoked_at')->find($id) : null;
    }

    public function staffPanel(string $screen, string $discordId, array $roles): array
    {
        $admin = $this->linkedAdmin($discordId);
        $finance = $admin && $this->hasStaffRole('finance', $roles);
        $licenses = $admin && $this->hasStaffRole('licenses', $roles);
        $support = $admin && $this->hasStaffRole('support', $roles);
        $publication = $admin && $this->hasStaffRole('administration', $roles);
        $description = 'Staff access denied. Link a website administrator account and use the required Discord role.';
        $buttons = [['type' => 2, 'style' => 5, 'label' => 'Link Admin Account', 'url' => route('discord.account.admin')]];
        $links = [];
        if ($finance || $licenses || $support || $publication) {
            $description = '**Choose a Workspace**';
            if ($screen === 'home') {
                if ($licenses) {
                    $description .= "\nNon-revoked licenses · ".LicenseKey::whereNull('revoked_at')->count();
                }
                if ($finance) {
                    $orders = PurchaseOrder::where('gateway_mode', 'production');
                    $description .= "\nPaid orders · ".(clone $orders)->where('status', 'paid')->count()
                        .' · Pending · '.(clone $orders)->where('status', 'pending')->count();
                }
                if ($support) {
                    $description .= "\nOpen tickets · ".DB::table('discord_support_tickets')->where('status', 'open')->count();
                }
            }
            if (str_starts_with($screen, 'finance') && $finance) {
                $description = $this->finance(match ($screen) {
                    'finance-today' => 'sales',
                    'finance-yesterday' => 'yesterday',
                    'finance-week' => 'revenue',
                    'finance-last-month' => 'last-month',
                    default => 'finance-report',
                });
            } elseif ($screen === 'licenses' && $licenses) {
                $description = 'Non-revoked licenses · '.LicenseKey::whereNull('revoked_at')->count();
            } elseif ($screen === 'orders' && $finance) {
                $description = 'Pending production orders · '.PurchaseOrder::where('gateway_mode', 'production')->where('status', 'pending')->count();
            } elseif ($screen === 'delivery' && $finance) {
                $counts = DB::table('discord_deliveries')->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
                $description = 'Delivered · '.($counts['sent'] ?? 0).' · Retry scheduled · '.($counts['retry'] ?? 0)
                    .' · Needs review · '.(($counts['failed'] ?? 0) + ($counts['uncertain'] ?? 0) + ($counts['sending'] ?? 0));
            } elseif ($screen === 'publication' && $publication) {
                $description = 'Draft, review, and publish updates in the official admin dashboard.';
                $buttons[0] = ['type' => 2, 'style' => 5, 'label' => 'Open Publication Editor', 'url' => route('discord.publications.create')];
            } elseif (str_starts_with($screen, 'support') && $support) {
                $tickets = DB::table('discord_support_tickets');
                $open = (clone $tickets)->where('status', 'open');
                $description = 'Open · '.(clone $open)->count().' · Unassigned · '.(clone $open)->whereNull('assignee_id')->count()
                    .' · High priority · '.(clone $open)->where('priority', 'high')->count()
                    ."\nWaiting for customer · ".(clone $open)->where('workflow_state', 'waiting_customer')->count()
                    .' · Resolved today · '.(clone $tickets)->whereDate('resolved_at', now('Asia/Jakarta')->toDateString())->count();
                $queue = match ($screen) {
                    'support-mine' => (clone $open)->where('assignee_id', $discordId),
                    'support-unassigned' => (clone $open)->whereNull('assignee_id'),
                    default => $open,
                };
                $description .= match ($screen) {
                    'support-mine' => "\n\n**My Tickets**",
                    'support-unassigned' => "\n\n**Unassigned Tickets**",
                    default => "\n\n**Open Queue**",
                };
                foreach ($queue->whereNotNull('channel_id')->orderByRaw("CASE WHEN priority = 'high' THEN 0 ELSE 1 END")
                    ->orderBy('id')->limit(5)->get(['channel_id', 'category', 'workflow_state']) as $ticket) {
                    $description .= "\n<#".$ticket->channel_id.'> · '.$ticket->category.' · '.$ticket->workflow_state;
                }
            } elseif ($screen !== 'home') {
                $description = 'You do not have access to this workspace.';
            }

            foreach (['finance' => ['Finance', $finance], 'orders' => ['Order', $finance], 'licenses' => ['Licenses', $licenses], 'support' => ['Ticket Queue', $support]] as $key => [$label, $allowed]) {
                if ($allowed && (! in_array($key, ['finance', 'support'], true) || ! str_starts_with($screen, $key))) {
                    $buttons[] = ['type' => 2, 'style' => 2, 'label' => $label, 'custom_id' => 'kz:staff:'.$key];
                }
            }
            $filters = match (true) {
                str_starts_with($screen, 'finance') && $finance => [
                    'finance-today' => 'Today', 'finance-yesterday' => 'Yesterday', 'finance-week' => 'Last 7 Days',
                    'finance' => 'This Month', 'finance-last-month' => 'Last Month',
                ],
                str_starts_with($screen, 'support') && $support => [
                    'support' => 'Open Queue', 'support-mine' => 'My Tickets', 'support-unassigned' => 'Unassigned',
                ],
                default => [],
            };
            foreach ($filters as $key => $label) {
                $links[] = ['type' => 2, 'style' => $screen === $key ? 1 : 2, 'label' => $label, 'custom_id' => 'kz:staff:'.$key];
            }
            $modules = [
                ['Licenses', 'licenses', $licenses],
                ['Orders', 'orders.index', $finance],
                ['Finance', 'finance.index', $finance],
                ['Products', 'products.index', $publication],
                ['Payments', 'payments.settings', $publication],
                ['Releases', 'games.index', $publication],
                ['Operations', 'discord.settings', $publication],
                ['Activity', 'notifications.admin', $publication],
            ];
            foreach ($modules as [$label, $routeName, $allowed]) {
                if ($allowed) {
                    $links[] = ['type' => 2, 'style' => 5, 'label' => $label, 'url' => route($routeName)];
                }
            }
        }

        return ['type' => 4, 'data' => [
            'flags' => 64, 'allowed_mentions' => ['parse' => []],
            'embeds' => [['title' => 'KazuhaDev Staff Workspace', 'description' => $description, 'color' => 0x7C3AED]],
            'components' => array_map(fn (array $row): array => ['type' => 1, 'components' => $row], array_chunk([...$buttons, ...$links], 5)),
        ]];
    }

    private function staff(string $name, string $discordId, array $roles): string
    {
        $scope = $name === 'licenses' ? 'licenses' : 'finance';
        if (! $this->staffAuthorized($scope, $discordId, $roles)) {
            return 'Akses staf ditolak. / Staff access denied.';
        }

        $record = match ($name) {
            'sales', 'revenue', 'finance-report' => $this->finance($name),
            'orders' => 'Production pending · '.PurchaseOrder::where('gateway_mode', 'production')->where('status', 'pending')->count(),
            'licenses' => 'Non-revoked licenses · '.LicenseKey::whereNull('revoked_at')->count(),
        };

        return $record."\n".route(match ($name) {
            'sales', 'revenue', 'finance-report' => 'finance.index',
            'orders' => 'orders.index',
            'licenses' => 'licenses',
        });
    }

    public function staffAuthorized(string $scope, string $discordId, array $roles): bool
    {
        return $this->hasStaffRole($scope, $roles) && $this->linkedAdmin($discordId);
    }

    private function hasStaffRole(string $scope, array $roles): bool
    {
        $permitted = (array) config($scope === 'support' ? 'discord.tickets.staff_roles' : 'discord.staff_roles.'.$scope);
        $staffRoles = array_filter($roles, static fn (mixed $role): bool => is_string($role));

        return (bool) array_intersect($permitted, $staffRoles);
    }

    private function linkedAdmin(string $discordId): bool
    {
        $id = $this->linked('admin', $discordId);
        $admin = $id ? User::find($id) : null;

        return $admin?->isAdmin() === true;
    }

    private function finance(string $name): string
    {
        $today = now('Asia/Jakarta')->toImmutable();
        [$from, $to] = match ($name) {
            'revenue' => [$today->subDays(6), $today],
            'finance-report' => [$today->startOfMonth(), $today],
            'yesterday' => [$today->subDay(), $today->subDay()],
            'last-month' => [$today->startOfMonth()->subMonth(), $today->startOfMonth()->subDay()],
            default => [$today, $today],
        };
        $report = app(FinanceReportService::class)->report($from->toDateString(), $to->toDateString());

        return 'Gross · Rp'.number_format($report['income'], 0, ',', '.')
            .' · Fees · Rp'.number_format($report['fees'], 0, ',', '.')
            .' · Expenses · Rp'.number_format($report['expenses'], 0, ',', '.')
            .' · Net · Rp'.number_format($report['net'], 0, ',', '.')
            .' · '.$from->toDateString().' – '.$to->toDateString().' WIB';
    }

    private function linked(string $scope, string $discord): ?int
    {
        $id = DB::table('discord_account_links')->where('scope', $scope)->where('discord_user_id', $discord)->value('account_id');

        return $id === null ? null : (int) $id;
    }
}
