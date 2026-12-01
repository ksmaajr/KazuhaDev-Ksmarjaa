<?php

namespace App\Services;

use App\Models\LicenseKey;
use App\Models\PurchaseOrder;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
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
        $id = Cache::get('discord-member-session:'.$discordId) ?? $this->linked('member', $discordId);

        return $id ? LicenseKey::query()->whereNull('revoked_at')->find($id) : null;
    }

    private function staff(string $name, string $discordId, array $roles): string
    {
        $scope = $name === 'licenses' ? 'licenses' : 'finance';
        $permitted = (array) config('discord.staff_roles.'.$scope);
        $staffRoles = array_filter($roles, static fn (mixed $role): bool => is_string($role));
        $id = $this->linked('admin', $discordId);
        $admin = $id ? User::find($id) : null;
        if (! $admin?->isAdmin() || ! array_intersect($permitted, $staffRoles)) {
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
