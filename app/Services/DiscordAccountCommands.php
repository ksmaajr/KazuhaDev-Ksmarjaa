<?php

namespace App\Services;

use App\Models\LicenseKey;
use App\Models\PurchaseOrder;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DiscordAccountCommands
{
    public const DESCRIPTIONS = [
        'verify' => 'Tautkan akun member / Link member account',
        'profile' => 'Lihat status member / View member status',
        'mylicense' => 'Lihat status lisensi / View license status',
        'myorders' => 'Lihat invoice sendiri / View your invoices',
        'invoice' => 'Lihat invoice terakhir / View latest invoice',
        'renew' => 'Buka renewal resmi / Open official renewal',
        'unlink' => 'Kelola tautan member / Manage member link',
        'admin' => 'Buka workspace admin / Open admin workspace',
        'sales' => 'Ringkasan penjualan hari ini / Today sales summary',
        'revenue' => 'Pendapatan tujuh hari / Seven-day revenue',
        'finance-report' => 'Ringkasan keuangan bulan ini / Monthly finance',
        'orders' => 'Ringkasan order / Order overview',
        'licenses' => 'Ringkasan lisensi / License overview',
        'support-queue' => 'Antrean tiket privat staf / Private support queue',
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
        $description = 'Akses staf ditolak. Tautkan administrator website dan gunakan role yang sesuai.';
        $buttons = [['type' => 2, 'style' => 5, 'label' => 'Tautkan akun admin', 'url' => route('discord.account.admin')]];
        if ($finance || $licenses || $support || $publication) {
            $description = 'Pilih area kerja sesuai akses Anda.';
            if ($screen === 'finance' && $finance) {
                $description = $this->finance('finance-report');
            } elseif ($screen === 'licenses' && $licenses) {
                $description = 'Lisensi belum dicabut · '.LicenseKey::whereNull('revoked_at')->count();
            } elseif ($screen === 'orders' && $finance) {
                $description = 'Order production tertunda · '.PurchaseOrder::where('gateway_mode', 'production')->where('status', 'pending')->count();
            } elseif ($screen === 'delivery' && $finance) {
                $counts = DB::table('discord_deliveries')->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
                $description = 'Terkirim · '.($counts['sent'] ?? 0).' · Menunggu retry · '.($counts['retry'] ?? 0)
                    .' · Perlu review · '.(($counts['failed'] ?? 0) + ($counts['uncertain'] ?? 0) + ($counts['sending'] ?? 0));
            } elseif ($screen === 'publication' && $publication) {
                $description = 'Siapkan, tinjau, dan konfirmasi publikasi bilingual di dashboard admin resmi.';
                $buttons[0] = ['type' => 2, 'style' => 5, 'label' => 'Buka editor publikasi', 'url' => route('discord.publications.create')];
            } elseif ($screen === 'support' && $support) {
                $tickets = DB::table('discord_support_tickets');
                $open = (clone $tickets)->where('status', 'open');
                $description = 'Terbuka · '.(clone $open)->count().' · Belum diambil · '.(clone $open)->whereNull('assignee_id')->count()
                    .' · Prioritas tinggi · '.(clone $open)->where('priority', 'high')->count()
                    ."\nMenunggu pelanggan · ".(clone $open)->where('workflow_state', 'waiting_customer')->count()
                    .' · Selesai hari ini · '.(clone $tickets)->whereDate('resolved_at', now('Asia/Jakarta')->toDateString())->count();
                foreach ((clone $open)->whereNotNull('channel_id')->orderByRaw("CASE WHEN priority = 'high' THEN 0 ELSE 1 END")
                    ->orderBy('id')->limit(5)->get(['channel_id', 'category', 'workflow_state']) as $ticket) {
                    $description .= "\n<#".$ticket->channel_id.'> · '.$ticket->category.' · '.$ticket->workflow_state;
                }
            } elseif ($screen !== 'home') {
                $description = 'Akses untuk area ini ditolak.';
            }

            foreach (['finance' => ['Finance', $finance], 'orders' => ['Order', $finance], 'licenses' => ['Lisensi', $licenses], 'support' => ['Antrean tiket', $support]] as $key => [$label, $allowed]) {
                if ($allowed) {
                    $buttons[] = ['type' => 2, 'style' => 2, 'label' => $label, 'custom_id' => 'kz:staff:'.$key];
                }
            }
        }

        return ['type' => 4, 'data' => [
            'flags' => 64, 'allowed_mentions' => ['parse' => []],
            'embeds' => [['title' => 'KazuhaDev Staff Workspace', 'description' => $description, 'color' => 0x7C3AED]],
            'components' => $buttons ? [['type' => 1, 'components' => $buttons]] : [],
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
        $from = match ($name) {
            'revenue' => $today->subDays(6),
            'finance-report' => $today->startOfMonth(),
            default => $today,
        };
        $report = app(FinanceReportService::class)->report($from->toDateString(), $today->toDateString());

        return 'Gross · Rp'.number_format($report['income'], 0, ',', '.')
            .' · Fees · Rp'.number_format($report['fees'], 0, ',', '.')
            .' · Expenses · Rp'.number_format($report['expenses'], 0, ',', '.')
            .' · Net · Rp'.number_format($report['net'], 0, ',', '.')
            .' · '.$from->toDateString().' – '.$today->toDateString().' WIB';
    }

    private function linked(string $scope, string $discord): ?int
    {
        $id = DB::table('discord_account_links')->where('scope', $scope)->where('discord_user_id', $discord)->value('account_id');

        return $id === null ? null : (int) $id;
    }
}
