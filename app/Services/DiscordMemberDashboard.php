<?php

namespace App\Services;

use App\Models\LicenseProduct;
use App\Models\PurchaseOrder;
use App\Models\Setting;
use App\Support\DiscordSettings;
use App\Support\LicenseDuration;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Ramsey\Uuid\Uuid;
use RuntimeException;

class DiscordMemberDashboard
{
    public function __construct(
        private readonly DiscordAccountCommands $accounts,
        private readonly PurchaseService $purchases,
        private readonly SumoPodService $payments,
    ) {}

    public function publish(DiscordBotService $bot): bool
    {
        if (Setting::valueFor('discord_member_panel_version') === '2' || DiscordSettings::token() === ''
            || DiscordSettings::publicKey() === '' || app()->environment('local', 'testing')) {
            return false;
        }
        $application = $bot->request('GET', '/applications/@me');
        $applicationId = config('discord.application_id');
        if (! $application->successful() || $application->json('id') !== $applicationId
            || $application->json('interactions_endpoint_url') !== route('discord.interactions')) {
            return false;
        }

        $guild = config('discord.guild_id');
        $channelId = config('discord.member_panel.channel_id');
        $messageId = config('discord.member_panel.message_id');
        abort_unless(DiscordSettings::snowflake($channelId) && DiscordSettings::snowflake($messageId), 500);
        $channel = $bot->request('GET', '/channels/'.$channelId);
        $messagePath = '/channels/'.$channelId.'/messages/'.$messageId;
        $message = $bot->request('GET', $messagePath);
        if (! $channel->successful() || $channel->json('guild_id') !== $guild || $channel->json('type') !== 0
            || ! str_ends_with((string) $channel->json('name'), '・member-dashboard') || ! $message->successful()
            || $message->json('author.id') !== $applicationId || ! is_array($message->json('embeds.0'))) {
            throw new RuntimeException('Panel terkelola member-dashboard tidak dapat diverifikasi.');
        }

        $embed = collect($message->json('embeds.0'))->only(['title', 'color', 'author', 'footer', 'fields'])->all();
        $image = $message->json('embeds.0.image.url');
        if (is_string($image) && str_starts_with($image, 'https://')) {
            $embed['image'] = ['url' => $image];
        }
        $embed['description'] = '**Tautkan akun melalui portal resmi.** Setelah tertaut, lihat lisensi, pilih paket pembelian atau perpanjangan, dan kelola invoice di Discord.';
        foreach ($embed['fields'] ?? [] as $index => $field) {
            if (($field['name'] ?? null) === 'English') {
                $embed['fields'][$index]['value'] = 'Link your account through the official portal. Then check licenses, select plans and manage invoices in Discord.';
            }
        }
        if (! $bot->request('PATCH', $messagePath, [
            'embeds' => [$embed], 'allowed_mentions' => ['parse' => []],
            'components' => [['type' => 1, 'components' => [
                ['type' => 2, 'style' => 1, 'label' => 'Buka Customer Dashboard', 'custom_id' => 'kz:member:open'],
                $this->button('Tautkan akun', 'login'),
                $this->button('Pilih paket renewal', 'renew'),
                $this->button('Beli lisensi', 'buy'),
            ]]],
        ])->successful()) {
            throw new RuntimeException('Discord menolak pembaruan panel member.');
        }
        $bot->syncCommands();
        Setting::updateOrCreate(['name' => 'discord_member_panel_version'], ['value' => '2']);

        return true;
    }

    public function handles(string $action): bool
    {
        return in_array($action, ['kz:member:open', 'kz:member:license', 'kz:member:orders', 'kz:member:buy',
            'kz:member:renew', 'kz:member:package', 'kz:member:purchase-package', 'kz:member:login', 'kz:member:logout'], true)
            || preg_match('/\Akz:member:(confirm|purchase|pay|invoice|cancel|cancel-confirm|buy-page|renew-page):[1-9][0-9]{0,17}\z/', $action) === 1;
    }

    public function respond(string $action, string $user, mixed $selection = null, ?string $interactionId = null): array
    {
        if (in_array($action, ['kz:member:login', 'kz:member:logout'], true)) {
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
                return $this->linkPrompt();
            }

            return $this->panel($product->name.' · '.$this->planSummary($product)."\n"
                .'Periksa paket dan nominal. Mengonfirmasi akan membuat invoice. Pembayaran QRIS dilakukan terpisah.',
                [['type' => 1, 'components' => [$this->button('Konfirmasi paket dan buat invoice', ($verb === 'package' ? 'confirm:' : 'purchase:').$product->id)]]]);
        }
        if (! $owner) {
            return $this->linkPrompt();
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
            if (! $invoice || ! $this->canCancel($invoice)) {
                return $this->panel('Invoice tidak tersedia untuk pembatalan. Periksa status melalui Invoice.');
            }
            if ($verb === 'cancel') {
                return $this->panel('Batalkan invoice '.$invoice->number.' senilai Rp '.number_format($invoice->amount, 0, ',', '.').'?',
                    [['type' => 1, 'components' => [
                        $this->button('Konfirmasi pembatalan', 'cancel-confirm:'.$invoice->id),
                        $this->button('Kembali', 'invoice:'.$invoice->id),
                    ]]]);
            }
            $accepted = RateLimiter::attempt('discord-cancel:'.$owner->id, 10, function () use ($invoice): bool {
                $this->purchases->cancel($invoice, null, null);

                return true;
            });

            return $accepted ? $this->invoice($invoice->refresh()) : $this->panel('Batas pembatalan tercapai. Coba lagi dalam satu menit.');
        }
        if ($verb === 'orders') {
            $orders = $this->ownedOrders($owner->id)->latest('id')->limit(5)->get();
            if ($orders->isEmpty()) {
                return $this->panel('Belum ada invoice untuk akun ini.');
            }

            return $this->panel('Pilih invoice untuk memeriksa status atau melanjutkan pembayaran.',
                [['type' => 1, 'components' => $orders->map(fn (PurchaseOrder $order): array => $this->button($order->number.' · '.$order->status, 'invoice:'.$order->id))->all()]]);
        }

        $remaining = $owner->expires_at ? LicenseDuration::label((int) max(0, $owner->expires_at->getTimestamp() - now()->getTimestamp())) : 'Belum dimulai';
        $expires = $owner->expires_at?->setTimezone('Asia/Jakarta')->format('d M Y H:i').' WIB';
        $games = $owner->games()->pluck('games.name')->join(', ');
        $pending = $this->ownedOrders($owner->id)->where('status', 'pending')->count();

        return $this->panel("Akun tertaut · 1 lisensi\nStatus: ".$owner->status()
            ."\nSisa durasi: ".$remaining."\nKedaluwarsa: ".($owner->expires_at ? $expires : '—')
            ."\nAktivasi: ".($owner->activated_at ? 'Sudah aktif' : 'Belum aktif')
            ."\nPerangkat: ".($owner->hwid_hash ? 'Terikat' : 'Belum terikat')
            ."\nAkses: ".mb_substr($games ?: '—', 0, 450)."\nInvoice tertunda: ".$pending);
    }

    private function linkPrompt(): array
    {
        return $this->panel('Tautkan akun member melalui portal resmi untuk melihat data pribadi atau membuat invoice.',
            [$this->link('Tautkan akun di portal', route('discord.account.member'))]);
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

        return $this->panel(($products->isEmpty() ? 'Tidak ada paket pada halaman ini.' : ($renewal ? 'Paket perpanjangan' : 'Katalog lisensi')).' · Halaman '.$page, $rows);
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
        if ($order->status === 'pending') {
            $actions[] = $this->button('Bayar atau lanjutkan QRIS', 'pay:'.$order->id);
        }
        if ($this->canCancel($order)) {
            $actions[] = $this->button('Batalkan invoice', 'cancel:'.$order->id);
        }
        $rows[] = ['type' => 1, 'components' => $actions];
        $expires = $order->gateway_expires_at?->setTimezone('Asia/Jakarta')->format('d M Y H:i');

        return $this->panel('Invoice **'.$order->number.'** · Rp '.number_format($order->amount, 0, ',', '.')
            ."\nPaket: ".$order->product_name."\nOrder: ".$order->status
            ."\nGateway: ".($order->gateway_status ?? 'Belum dibuat').' · '.($order->gateway_mode ?? 'Belum dipilih')
            ."\nKedaluwarsa: ".($expires ? $expires.' WIB' : '—'), $rows);
    }

    private function canCancel(PurchaseOrder $order): bool
    {
        return $order->status === 'pending' && ! $order->gateway_payment_id
            && ! in_array($order->gateway_status, ['creating', 'uncertain'], true);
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
                        [$this->link('Bayar QRIS lewat SumoPod', $order->gateway_payment_url)])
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

    private function panel(string $description, array $rows = []): array
    {
        $navigation = ['type' => 1, 'components' => [
            $this->button('Tautkan', 'login'), $this->button('Lisensi', 'license'),
            $this->button('Invoice', 'orders'), $this->button('Perpanjang', 'renew'),
            $this->button('Beli lisensi', 'buy'),
        ]];

        return ['type' => 4, 'data' => [
            'flags' => 64,
            'allowed_mentions' => ['parse' => []],
            'embeds' => [['title' => 'Customer Dashboard', 'description' => $description, 'color' => 0x7C3AED]],
            'components' => [$navigation, ...$rows],
        ]];
    }

    private function button(string $label, string $action): array
    {
        return ['type' => 2, 'style' => 2, 'label' => $label, 'custom_id' => 'kz:member:'.$action];
    }

    private function link(string $label, string $url): array
    {
        return ['type' => 1, 'components' => [['type' => 2, 'style' => 5, 'label' => $label, 'url' => $url]]];
    }
}
