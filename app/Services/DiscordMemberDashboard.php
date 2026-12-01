<?php

namespace App\Services;

use App\Models\LicenseKey;
use App\Models\LicenseProduct;
use App\Models\PurchaseOrder;
use App\Support\DiscordSettings;
use App\Support\LicenseDuration;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Ramsey\Uuid\Uuid;

class DiscordMemberDashboard
{
    public function __construct(
        private readonly DiscordAccountCommands $accounts,
        private readonly PurchaseService $purchases,
        private readonly SumoPodService $payments,
    ) {}

    public function handles(string $action): bool
    {
        return in_array($action, ['kz:member:open', 'kz:member:license', 'kz:member:orders', 'kz:member:purchase-orders', 'kz:member:buy',
            'kz:member:renew', 'kz:member:package', 'kz:member:purchase-package', 'kz:member:login', 'kz:member:logout', 'kz:member:reveal-key'], true)
            || preg_match('/\Akz:member:(confirm|purchase|pay|invoice|cancel|cancel-confirm|buy-page|renew-page|issued-key):[1-9][0-9]{0,17}\z/', $action) === 1;
    }

    public function retainLatestCard(string $user, array $interaction): void
    {
        $channel = $interaction['channel_id'] ?? data_get($interaction, 'channel.id');
        $id = $interaction['id'] ?? null;
        $token = $interaction['token'] ?? null;
        if (! DiscordSettings::snowflake($channel) || ! DiscordSettings::snowflake($id)
            || ! is_string($token) || ! preg_match('/\A[A-Za-z0-9._-]{10,512}\z/', $token)) {
            return;
        }

        $key = 'discord:member-card:'.$channel.':'.$user;
        defer(function () use ($key, $id, $token): void {
            try {
                $discard = Cache::lock($key.':lock', 5)->block(2, function () use ($key, $id, $token): ?string {
                    $previous = Cache::get($key);
                    if (($previous['id'] ?? null) === $id) {
                        return null;
                    }
                    if ($previous && (int) $previous['id'] > (int) $id) {
                        return $token;
                    }

                    Cache::put($key, ['id' => $id, 'token' => Crypt::encryptString($token)], now()->addMinutes(14));

                    return $previous ? Crypt::decryptString($previous['token']) : null;
                });
                if ($discard) {
                    Http::withoutRedirecting()->connectTimeout(3)->timeout(5)->delete(
                        'https://discord.com/api/v10/webhooks/'.config('discord.application_id').'/'.$discard.'/messages/@original'
                    );
                }
            } catch (\Throwable $error) {
                logger()->warning('Discord dashboard card cleanup failed.', ['type' => $error::class]);
            }
        });
    }

    public function respond(string $action, string $user, mixed $selection = null, ?string $interactionId = null): array
    {
        if (in_array($action, ['kz:member:login', 'kz:member:logout'], true)) {
            if ($this->accounts->memberLicense($user)) {
                return $this->panel('**Akun Discord sudah tertaut.** Buka pengaturan akun untuk mengelola atau melepas tautan.',
                    [$this->link('Kelola tautan / Manage link', route('discord.account.member'))]);
            }

            return $this->linkPrompt();
        }

        $owner = $this->accounts->memberLicense($user);
        $name = substr($action, strlen('kz:member:'));
        [$verb, $target] = array_pad(explode(':', $name, 2), 2, null);

        if (in_array($verb, ['renew', 'buy', 'renew-page', 'buy-page'], true)) {
            return $this->catalog(str_starts_with($verb, 'renew'), min((int) ($target ?? 1), 1000));
        }
        if (in_array($verb, ['package', 'purchase-package'], true)) {
            $product = is_string($selection) && preg_match('/\A[1-9][0-9]{0,17}\z/', $selection)
                ? LicenseProduct::where('is_active', true)->find($selection)
                : null;
            if (! $product) {
                return $this->panel('Paket sudah tidak tersedia. Pilih paket lain.');
            }
            if (! $owner) {
                if ($verb === 'purchase-package') {
                    return $this->panel('**'.$product->name.'** · '.$this->planSummary($product)
                        ."\n\nSelesaikan pembayaran QRIS. Setelah lunas, pilih **Tautkan Discord** di halaman invoice untuk membuka akses member.",
                        [$this->link('Buka checkout / Open checkout', route('shop', ['product' => $product->id]))], true);
                }

                return $this->linkPrompt();
            }

            return $this->panel('**'.$product->name.'** · '.$this->planSummary($product)."\n\n"
                .'Periksa paket dan nominal. Mengonfirmasi akan membuat invoice. Pembayaran QRIS dilakukan terpisah.',
                [['type' => 1, 'components' => [$this->button('Konfirmasi paket dan buat invoice', ($verb === 'package' ? 'confirm:' : 'purchase:').$product->id, 1)]]], $verb === 'purchase-package');
        }
        if (! $owner) {
            return $this->linkPrompt(in_array($verb, ['purchase', 'purchase-orders'], true));
        }

        if ($verb === 'reveal-key') {
            return $this->licenseKey($owner, 'license');
        }
        if ($verb === 'issued-key') {
            $invoice = $this->ownedOrders($owner->id)->where('purpose', 'purchase')->where('status', 'paid')->find((int) $target);

            return $this->licenseKey($invoice?->issuedLicense, $invoice ? 'invoice:'.$invoice->id : 'purchase-orders', true);
        }

        if (in_array($verb, ['confirm', 'purchase'], true) && $interactionId !== null) {
            $invoice = $this->purchases->order($owner, (int) $target,
                Uuid::uuid5(Uuid::NAMESPACE_URL, 'kazuhadev:discord:order:'.$interactionId)->toString(), null, $verb === 'confirm')->refresh();

            return $this->invoice($invoice);
        }
        if ($verb === 'invoice') {
            $invoice = $this->ownedOrders($owner->id)->find((int) $target);

            return $invoice ? $this->invoice($invoice) : $this->panel('Invoice tidak ditemukan.');
        }
        if (in_array($verb, ['cancel', 'cancel-confirm'], true)) {
            $invoice = $this->ownedOrders($owner->id)->find((int) $target);
            if (! $invoice || ! $invoice->canBeCancelled()) {
                return $this->panel('Invoice tidak tersedia untuk pembatalan. Periksa status melalui Invoice.');
            }
            if ($verb === 'cancel') {
                return $this->panel('Batalkan invoice '.$invoice->number.' senilai Rp '.number_format($invoice->amount, 0, ',', '.').'?',
                    [['type' => 1, 'components' => [
                        $this->button('Konfirmasi pembatalan', 'cancel-confirm:'.$invoice->id, 4),
                        $this->button('Kembali', 'invoice:'.$invoice->id),
                    ]]], $invoice->purpose === 'purchase');
            }
            $accepted = RateLimiter::attempt('discord-cancel:'.$owner->id, 10, function () use ($invoice): bool {
                $this->purchases->cancel($invoice, null, null);

                return true;
            });

            return $accepted ? $this->invoice($invoice->refresh()) : $this->panel('Batas pembatalan tercapai. Coba lagi dalam satu menit.');
        }
        if (in_array($verb, ['orders', 'purchase-orders'], true)) {
            $purchase = $verb === 'purchase-orders';
            $orders = $this->ownedOrders($owner->id)->where('purpose', $purchase ? 'purchase' : 'renewal')->latest('id')->limit(5)->get();
            if ($orders->isEmpty()) {
                return $this->panel('Belum ada invoice untuk akun ini.', purchase: $purchase);
            }

            return $this->panel('Pilih invoice untuk memeriksa status atau melanjutkan pembayaran.',
                [['type' => 1, 'components' => $orders->map(fn (PurchaseOrder $order): array => $this->button($order->number.' · '.$order->status, 'invoice:'.$order->id))->all()]], $purchase);
        }

        $remaining = $owner->expires_at ? LicenseDuration::label((int) max(0, $owner->expires_at->getTimestamp() - now()->getTimestamp())) : 'Belum dimulai';
        $expires = $owner->expires_at?->setTimezone('Asia/Jakarta')->format('d M Y H:i').' WIB';
        $games = $owner->games()->pluck('games.name')->join(', ');
        $pending = $this->ownedOrders($owner->id)->where('purpose', 'renewal')->where('status', 'pending')->count();

        return $this->panel("Akun tertaut · 1 lisensi\nStatus: ".$owner->status()
            ."\nSisa durasi: ".$remaining."\nKedaluwarsa: ".($owner->expires_at ? $expires : '—')
            ."\nAktivasi: ".($owner->activated_at ? 'Sudah aktif' : 'Belum aktif')
            ."\nPerangkat: ".($owner->hwid_hash ? 'Terikat' : 'Belum terikat')
            ."\nAkses: ".mb_substr($games ?: '—', 0, 450)."\nInvoice tertunda: ".$pending,
            [['type' => 1, 'components' => [$this->button('Tampilkan license key / Show key', 'reveal-key', 2, '🔐')]]]);
    }

    private function licenseKey(?LicenseKey $license, string $back, bool $purchase = false): array
    {
        $key = $license && ! $license->revoked_at ? $license->key_value : null;
        $description = $key
            ? "**License key Anda / Your license key**\n```\n".$key."\n```\nSimpan key ini secara pribadi. / Keep this key private."
            : 'License key tidak tersedia. / License key unavailable.';

        return $this->panel($description, [['type' => 1, 'components' => [
            $this->button($key ? 'Sembunyikan key / Hide key' : 'Kembali / Back', $back, 2, '🔒'),
        ]]], $purchase);
    }

    private function linkPrompt(bool $purchase = false): array
    {
        $description = DiscordSettings::oauthSecret() === ''
            ? 'Pengaitan akun belum aktif. Admin perlu menyelesaikan konfigurasi OAuth Discord.'
            : 'Tautkan akun member melalui portal resmi untuk melihat data pribadi atau membuat invoice.';

        $rows = [$this->link('Tautkan akun di portal', route('discord.account.member'))];
        if ($purchase) {
            return $this->panel('Buka toko di browser yang dipakai saat checkout untuk melihat invoice pembelian pertama.',
                [$this->link('Buka toko dan invoice / Store & invoices', route('shop'))], true);
        }

        return $this->panel($description, $rows, $purchase);
    }

    private function catalog(bool $renewal, int $page): array
    {
        $products = LicenseProduct::where('is_active', true)->orderBy('price')->orderBy('id')
            ->simplePaginate(20, ['*'], 'page', $page);
        $rows = [];
        if ($products->isNotEmpty()) {
            $rows[] = ['type' => 1, 'components' => [['type' => 3,
                'custom_id' => $renewal ? 'kz:member:package' : 'kz:member:purchase-package',
                'placeholder' => 'Pilih paket', 'options' => $products->getCollection()->map(fn (LicenseProduct $product): array => [
                    'label' => mb_substr($product->name, 0, 100), 'value' => (string) $product->id,
                    'description' => $this->planSummary($product),
                ])->all(),
            ]]];
        }
        $paging = [];
        $prefix = $renewal ? 'renew-page:' : 'buy-page:';
        if ($page > 1) {
            $paging[] = $this->button('Sebelumnya', $prefix.($page - 1));
        }
        if ($products->hasMorePages() && $page < 1000) {
            $paging[] = $this->button('Berikutnya', $prefix.($page + 1));
        }
        if ($paging !== []) {
            $rows[] = ['type' => 1, 'components' => $paging];
        }

        return $this->panel(($products->isEmpty() ? 'Tidak ada paket pada halaman ini.' : ($renewal ? 'Paket perpanjangan' : 'Katalog lisensi')).' · Halaman '.$page, $rows, ! $renewal);
    }

    private function planSummary(LicenseProduct $product): string
    {
        return mb_substr('Rp '.number_format($product->price, 0, ',', '.').' · '
            .LicenseDuration::label($product->duration_seconds ?? $product->days * 86400), 0, 100);
    }

    private function ownedOrders(int $owner): Builder
    {
        return PurchaseOrder::where('owner_license_id', $owner);
    }

    private function invoice(PurchaseOrder $order): array
    {
        $rows = [];
        $actions = [$this->button('Perbarui status', 'invoice:'.$order->id)];
        if ($order->purpose === 'purchase' && $order->status === 'paid' && $order->issued_license_id) {
            $actions[] = $this->button('Tampilkan license key / Show key', 'issued-key:'.$order->id, 1, '🔐');
        }
        if ($order->status === 'pending' && in_array($order->gateway_status, [null, 'pending'], true)) {
            $actions[] = $this->button('Bayar atau lanjutkan QRIS', 'pay:'.$order->id, 1);
        }
        if ($order->canBeCancelled()) {
            $actions[] = $this->button('Batalkan invoice', 'cancel:'.$order->id, 4);
        }
        $rows[] = ['type' => 1, 'components' => $actions];
        $expires = $order->gateway_expires_at?->setTimezone('Asia/Jakarta')->format('d M Y H:i');

        return $this->panel('Invoice **'.$order->number.'** · Rp '.number_format($order->amount, 0, ',', '.')
            ."\n\n**Paket** · ".$order->product_name."\n**Status** · ".$order->status
            ."\n**Pembayaran** · ".($order->gateway_status ?? 'Belum dibuat')
            .($order->gateway_mode === 'sandbox' ? ' · Sandbox' : '')
            .($expires ? "\n**Batas pembayaran** · ".$expires.' WIB' : ''), $rows, $order->purpose === 'purchase');
    }

    public function pay(string $action, string $user, mixed $token): void
    {
        if (! is_string($token) || ! preg_match('/\A[A-Za-z0-9._-]{10,512}\z/', $token)) {
            return;
        }
        try {
            $owner = $this->accounts->memberLicense($user);
            $order = $owner ? $this->ownedOrders($owner->id)
                ->where('status', 'pending')->find((int) substr($action, strlen('kz:member:pay:'))) : null;
            $payload = $this->panel('Invoice tidak ditemukan atau sesi sudah berakhir.');
            if ($order) {
                $order = $this->payments->createLink($order);
                $payload = $order->gateway_status === 'pending' && $order->gateway_payment_url
                    ? $this->panel('Invoice **'.$order->number.'** · Rp '.number_format($order->amount, 0, ',', '.').' · '.$order->gateway_mode,
                        [$this->link('Bayar QRIS lewat SumoPod', $order->gateway_payment_url),
                            ['type' => 1, 'components' => [$this->button('Lihat status invoice', 'invoice:'.$order->id)]]],
                        $order->purpose === 'purchase')
                    : $this->panel('Pembayaran belum tersedia untuk invoice '.$order->number.'. Periksa status sebelum mencoba lagi.');
            }
        } catch (ValidationException $error) {
            $payload = $this->panel(collect($error->errors())->flatten()->first() ?? 'Pembayaran belum tersedia.');
        } catch (\Throwable $error) {
            logger()->warning('Discord renewal payment failed', ['type' => $error::class]);
            $payload = $this->panel('Pembayaran belum dapat dipastikan. Periksa invoice sebelum mencoba lagi.');
        }

        try {
            Http::asJson()->withoutRedirecting()->connectTimeout(3)->timeout(5)->patch(
                'https://discord.com/api/v10/webhooks/'.config('discord.application_id').'/'.$token.'/messages/@original',
                collect($payload['data'])->except('flags')->all()
            );
        } catch (\Throwable) {
            logger()->warning('Discord renewal response failed.');
        }
    }

    private function panel(string $description, array $rows = [], bool $purchase = false): array
    {
        $navigation = ['type' => 1, 'components' => $purchase
            ? [$this->button('Paket baru', 'buy', 1, '🛒'), $this->button('Invoice pembelian', 'purchase-orders', 2, '🧾')]
            : [$this->button('Lisensi saya', 'license', 1, '🔑'), $this->button('Perpanjang', 'renew', 3, '🔄'),
                $this->button('Invoice', 'orders', 2, '🧾'), $this->button('Akun Discord', 'login', 2, '🔗')]];

        return ['type' => 4, 'data' => [
            'flags' => 64,
            'allowed_mentions' => ['parse' => []],
            'embeds' => [[
                'title' => $purchase ? '🛒 Lisensi Baru / New License' : '👤 Member Dashboard',
                'description' => $description,
                'color' => $purchase ? 0x2563EB : 0x7C3AED,
                'footer' => ['text' => 'KazuhaDev · Customer Portal'],
            ]],
            'components' => [$navigation, ...$rows],
        ]];
    }

    private function button(string $label, string $action, int $style = 2, ?string $emoji = null): array
    {
        return ['type' => 2, 'style' => $style, 'label' => $label, 'custom_id' => 'kz:member:'.$action]
            + ($emoji ? ['emoji' => ['name' => $emoji]] : []);
    }

    private function link(string $label, string $url): array
    {
        return ['type' => 1, 'components' => [['type' => 2, 'style' => 5, 'label' => $label, 'url' => $url]]];
    }
}
