<?php

namespace App\Services;

use App\Models\LicenseKey;
use App\Models\LicenseProduct;
use App\Models\PurchaseOrder;
use App\Models\Setting;
use App\Support\DiscordSettings;
use App\Support\LicenseDuration;
use Illuminate\Support\Facades\Cache;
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
        if (Setting::valueFor('discord_member_panel_version') === '1' || DiscordSettings::token() === ''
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
        $embed['description'] = '**Masuk dengan license key di formulir privat.** Setelah masuk, cek status lisensi, lihat invoice, atau pilih paket dan buat invoice renewal langsung dari Discord.';
        foreach ($embed['fields'] ?? [] as $index => $field) {
            if (($field['name'] ?? null) === 'English') {
                $embed['fields'][$index]['value'] = 'Sign in through the private form. Check your license and invoices, or choose a renewal plan and create an invoice in Discord.';
            }
        }
        if (! $bot->request('PATCH', $messagePath, [
            'embeds' => [$embed], 'allowed_mentions' => ['parse' => []],
            'components' => [['type' => 1, 'components' => [
                ['type' => 2, 'style' => 1, 'label' => 'Buka Customer Dashboard', 'custom_id' => 'kz:member:open'],
                $this->button('Masuk dengan license key', 'login'),
                $this->button('Pilih paket renewal', 'renew'),
            ]]],
        ])->successful()) {
            throw new RuntimeException('Discord menolak pembaruan panel member.');
        }
        $bot->syncCommands();
        Setting::updateOrCreate(['name' => 'discord_member_panel_version'], ['value' => '1']);

        return true;
    }

    public function handles(string $action): bool
    {
        return in_array($action, ['kz:member:open', 'kz:member:license', 'kz:member:orders', 'kz:member:renew', 'kz:member:package', 'kz:member:login', 'kz:member:logout'], true)
            || preg_match('/\Akz:member:(confirm|pay):[1-9][0-9]{0,17}\z/', $action) === 1;
    }

    public function login(string $user, string $interactionId, mixed $key): array
    {
        if (! Cache::add('discord-login-interaction:'.$interactionId, true, now()->addMinutes(6))) {
            return $this->panel('Formulir ini sudah diproses.');
        }
        $limit = 'discord-member-login:'.$user;
        if (RateLimiter::tooManyAttempts($limit, 5)) {
            return $this->panel('Terlalu banyak percobaan. Coba lagi dalam satu menit.');
        }
        RateLimiter::hit($limit, 60);
        $license = is_string($key) && strlen($key) <= 80 && $key !== ''
            ? LicenseKey::where('key_hash', hash('sha256', trim($key)))->whereNull('revoked_at')->first()
            : null;
        if (! $license) {
            return $this->panel('License key tidak valid atau akses telah dicabut.');
        }
        Cache::put('discord-member-session:'.$user, $license->id, now()->addMinutes(15));

        return $this->panel('Berhasil masuk. Sesi lisensi Discord berlaku 15 menit.');
    }

    public function respond(string $action, string $user, mixed $selection = null, ?string $interactionId = null): array
    {
        if ($action === 'kz:member:login') {
            return ['type' => 9, 'data' => ['custom_id' => 'kz:member:login:v1', 'title' => 'Masuk ke Customer Dashboard',
                'components' => [['type' => 18, 'label' => 'License key · formulir privat', 'component' => [
                    'type' => 4, 'custom_id' => 'license_key', 'style' => 1, 'max_length' => 80, 'required' => true,
                ]]],
            ]];
        }
        if ($action === 'kz:member:logout') {
            Cache::forget('discord-member-session:'.$user);

            return $this->panel('Sesi license key Discord sudah diakhiri.');
        }
        if (str_starts_with($action, 'kz:member:confirm:')) {
            $owner = $this->accounts->memberLicense($user);
            if (! $owner || $interactionId === null) {
                return $this->panel('Masuk dulu dengan license key sebelum membuat invoice.');
            }
            $invoice = $this->purchases->order($owner, (int) substr($action, strlen('kz:member:confirm:')),
                Uuid::uuid5(Uuid::NAMESPACE_URL, 'kazuhadev:discord:renewal:'.$interactionId)->toString(), null, true)->refresh();

            return $this->panel('Invoice **'.$invoice->number.'** · Rp '.number_format($invoice->amount, 0, ',', '.').' · '.$invoice->status,
                $invoice->status === 'pending' ? [['type' => 1, 'components' => [$this->button('Bayar QRIS', 'pay:'.$invoice->id)]]] : []);
        }
        $description = match ($action) {
            'kz:member:license' => $this->summary('mylicense', $user),
            'kz:member:orders' => $this->summary('myorders', $user),
            'kz:member:renew' => 'Pilih paket perpanjangan dari daftar.',
            'kz:member:package' => 'Konfirmasi untuk membuat invoice. Pembayaran dilakukan terpisah.',
            default => 'Masuk lewat formulir privat, cek lisensi dan invoice, atau pilih paket perpanjangan.',
        };
        $rows = [];

        if ($action === 'kz:member:renew') {
            $options = LicenseProduct::where('is_active', true)->orderBy('price')->orderBy('id')->limit(25)->get()
                ->map(fn (LicenseProduct $product): array => [
                    'label' => mb_substr($product->name, 0, 100),
                    'value' => (string) $product->id,
                    'description' => mb_substr('Rp '.number_format($product->price, 0, ',', '.').' · '.LicenseDuration::label($product->duration_seconds ?? $product->days * 86400), 0, 100),
                ])->all();
            if ($options === []) {
                $description = 'Belum ada paket perpanjangan aktif.';
            } else {
                $rows[] = ['type' => 1, 'components' => [['type' => 3, 'custom_id' => 'kz:member:package', 'placeholder' => 'Pilih paket renewal / Choose a plan', 'options' => $options]]];
            }
        } elseif ($action === 'kz:member:orders' && ($owner = $this->accounts->memberLicense($user))) {
            $pending = PurchaseOrder::where('owner_license_id', $owner->id)->where('purpose', 'renewal')
                ->where('status', 'pending')->latest('id')->limit(4)->get(['id', 'number']);
            if ($pending->isNotEmpty()) {
                $rows[] = ['type' => 1, 'components' => $pending->map(
                    fn (PurchaseOrder $order): array => $this->button('Bayar '.$order->number, 'pay:'.$order->id)
                )->all()];
            }
        } elseif ($action === 'kz:member:package') {
            $product = is_string($selection) && preg_match('/\A[1-9][0-9]{0,17}\z/', $selection)
                ? LicenseProduct::where('is_active', true)->find($selection)
                : null;
            if ($product) {
                $description = '**'.mb_substr($product->name, 0, 100).'** · Rp '.number_format($product->price, 0, ',', '.')."\n".$description;
                $rows[] = ['type' => 1, 'components' => [$this->button('Buat invoice', 'confirm:'.$product->id)]];
            } else {
                $description = 'Paket sudah tidak tersedia. Pilih paket lain.';
            }
        }

        return $this->panel($description, $rows);
    }

    public function pay(string $action, string $user, mixed $token): void
    {
        if (! is_string($token) || ! preg_match('/\A[A-Za-z0-9._-]{10,512}\z/', $token)) {
            return;
        }
        try {
            $owner = $this->accounts->memberLicense($user);
            $order = $owner ? PurchaseOrder::where('owner_license_id', $owner->id)->where('purpose', 'renewal')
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
            $this->button('Masuk', 'login'), $this->button('Lisensi', 'license'),
            $this->button('Invoice', 'orders'), $this->button('Perpanjang', 'renew'),
            $this->button('Keluar sesi', 'logout'),
        ]];

        return ['type' => 4, 'data' => [
            'flags' => 64,
            'allowed_mentions' => ['parse' => []],
            'embeds' => [['title' => 'Customer Dashboard', 'description' => $description, 'color' => 0x7C3AED]],
            'components' => [$navigation, ...$rows],
        ]];
    }

    private function summary(string $name, string $user): string
    {
        $summary = $this->accounts->response($name, $user, []);

        return explode("\nhttp", $summary, 2)[0];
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
