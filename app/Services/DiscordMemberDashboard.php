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
use Illuminate\Support\Facades\DB;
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
            || preg_match('/\Akz:member:(confirm|purchase|pay|invoice|cancel|cancel-confirm|buy-page|renew-page|issued-key|orders-page|purchase-orders-page):[1-9][0-9]{0,17}\z/', $action) === 1;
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
                return $this->panel('**Discord account linked.** Open account settings to manage or remove the link.',
                    [$this->link('Manage Account Link', route('discord.account.member'))]);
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
                return $this->panel('This package is no longer available. Choose another package.');
            }
            if (! $owner) {
                if ($verb === 'purchase-package') {
                    return $this->panel('**'.$product->name.'** · '.$this->planSummary($product)
                        ."\n\nPay by QRIS. When the invoice shows Paid, select **Link Discord** to unlock the member dashboard.",
                        [$this->link('Open Checkout', route('home', ['product' => $product->id]))], true);
                }

                return $this->linkPrompt();
            }

            return $this->panel('**'.$product->name.'** · '.$this->planSummary($product)."\n\n"
                .'Review the package and amount. Confirm to create an invoice, then pay by QRIS.',
                [['type' => 1, 'components' => [$this->button('Confirm and Create Invoice', ($verb === 'package' ? 'confirm:' : 'purchase:').$product->id, 1)]]], $verb === 'purchase-package');
        }
        if (! $owner) {
            return $this->linkPrompt(in_array($verb, ['purchase', 'purchase-orders', 'purchase-orders-page'], true));
        }

        if ($verb === 'reveal-key') {
            return $this->licenseKey($owner, 'license');
        }
        if ($verb === 'issued-key') {
            $invoice = $this->ownedOrders($owner->id)->where('purpose', 'purchase')->where('status', 'paid')->find((int) $target);

            return $this->licenseKey($invoice?->issuedLicense, $invoice ? 'invoice:'.$invoice->id : 'purchase-orders', $invoice?->number, true);
        }

        if (in_array($verb, ['confirm', 'purchase'], true) && $interactionId !== null) {
            $invoice = $this->purchases->order($owner, (int) $target,
                Uuid::uuid5(Uuid::NAMESPACE_URL, 'kazuhadev:discord:order:'.$interactionId)->toString(), null, $verb === 'confirm')->refresh();

            return $this->invoice($invoice);
        }
        if ($verb === 'invoice') {
            $invoice = $this->ownedOrders($owner->id)->find((int) $target);

            return $invoice ? $this->invoice($invoice) : $this->panel('Invoice not found.');
        }
        if (in_array($verb, ['cancel', 'cancel-confirm'], true)) {
            $invoice = $this->ownedOrders($owner->id)->find((int) $target);
            if (! $invoice || ! $invoice->canBeCancelled()) {
                return $this->panel('This invoice cannot be canceled. Check its current status.');
            }
            if ($verb === 'cancel') {
                return $this->panel('Cancel invoice '.$invoice->number.' for Rp '.number_format($invoice->amount, 0, ',', '.').'?',
                    [['type' => 1, 'components' => [
                        $this->button('Confirm Cancellation', 'cancel-confirm:'.$invoice->id, 4),
                        $this->button('Back', 'invoice:'.$invoice->id),
                    ]]], $invoice->purpose === 'purchase');
            }
            $accepted = RateLimiter::attempt('discord-cancel:'.$owner->id, 10, function () use ($invoice): bool {
                $this->purchases->cancel($invoice, null, null);

                return true;
            });

            return $accepted ? $this->invoice($invoice->refresh()) : $this->panel('Too many cancellation attempts. Try again in one minute.');
        }
        if (in_array($verb, ['orders', 'purchase-orders', 'orders-page', 'purchase-orders-page'], true)) {
            return $this->orders($owner->id, str_starts_with($verb, 'purchase-'), min((int) ($target ?? 1), 1000));
        }

        $remaining = $owner->expires_at ? LicenseDuration::label((int) max(0, $owner->expires_at->getTimestamp() - now()->getTimestamp())) : 'Not started';
        $expires = $owner->expires_at?->setTimezone('Asia/Jakarta')->format('d M Y H:i').' WIB';
        $games = $owner->games()->pluck('games.name')->join(', ');
        $pending = $this->ownedOrders($owner->id)->where('purpose', 'renewal')->where('status', 'pending')->count();

        $tickets = DB::table('discord_support_tickets')->where('owner_id', $user)->where('status', 'open')->count();

        return $this->panel("**Linked Account**\nActive licenses: ".(int) ($owner->status() === 'active')." / 1\nStatus: ".$owner->status()
            ."\nTime remaining: ".$remaining."\nExpires: ".($owner->expires_at ? $expires : '—')
            ."\nActivation: ".($owner->activated_at ? 'Activated' : 'Not activated')
            ."\nDevice: ".($owner->hwid_hash ? 'Bound' : 'Not bound')
            ."\nEntitlements: ".mb_substr($games ?: '—', 0, 450)."\nPending renewal invoices: ".$pending."\nOpen tickets: ".$tickets,
            [['type' => 1, 'components' => [
                $this->button('License Details', 'reveal-key', 2, '🔐'),
                ['type' => 2, 'style' => 2, 'label' => 'Support', 'custom_id' => 'kz:support'],
            ]], $this->link('Notifications', route('notifications.member'))]);
    }

    private function licenseKey(?LicenseKey $license, string $back, ?string $invoice = null, bool $purchase = false): array
    {
        $hint = $license && ! $license->revoked_at ? $license->key_hint : null;
        $description = $hint
            ? '**License** · '.$hint."\nOpen the official portal to copy the full key."
            : 'License key unavailable.';
        $components = [$this->button('Back', $back, 2, '🔒')];
        if ($hint) {
            $url = $invoice ? route('checkout.receipt', $invoice) : route('member.dashboard');
            $components[] = $this->link('Open Official Portal', $url)['components'][0];
        }

        return $this->panel($description, [['type' => 1, 'components' => $components]], $purchase);
    }

    private function linkPrompt(bool $purchase = false): array
    {
        $description = DiscordSettings::oauthSecret() === ''
            ? 'Account linking is unavailable. An administrator needs to configure Discord OAuth.'
            : 'Link your member account through the official portal to access private account details and invoices.';

        $rows = [$this->link('Verify Key and Link Discord', route('discord.account.member'))];
        if ($purchase) {
            return $this->panel('Open the store in the browser you used for checkout to see your first purchase invoice.',
                [$this->link('Open Store & Invoices', route('home'))], true);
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
                'placeholder' => 'Choose a Package', 'options' => $products->getCollection()->map(fn (LicenseProduct $product): array => [
                    'label' => mb_substr($product->name, 0, 100), 'value' => (string) $product->id,
                    'description' => $this->planSummary($product),
                ])->all(),
            ]]];
        }
        $paging = [];
        $prefix = $renewal ? 'renew-page:' : 'buy-page:';
        if ($page > 1) {
            $paging[] = $this->button('Previous', $prefix.($page - 1));
        }
        if ($products->hasMorePages() && $page < 1000) {
            $paging[] = $this->button('Next', $prefix.($page + 1));
        }
        if ($paging !== []) {
            $rows[] = ['type' => 1, 'components' => $paging];
        }

        return $this->panel(($products->isEmpty() ? 'No packages on this page.' : ($renewal ? 'Renewal Packages' : 'License Catalog')).' · Page '.$page, $rows, ! $renewal);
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

    private function orders(int $owner, bool $purchase, int $page): array
    {
        $orders = $this->ownedOrders($owner)->where('purpose', $purchase ? 'purchase' : 'renewal')->latest('id')
            ->simplePaginate(5, ['id', 'number', 'status'], 'page', $page);
        $rows = [];
        if ($orders->isNotEmpty()) {
            $rows[] = ['type' => 1, 'components' => $orders->getCollection()
                ->map(fn (PurchaseOrder $order): array => $this->button($order->number.' · '.$order->status, 'invoice:'.$order->id))->all()];
        }
        $navigation = [];
        $prefix = $purchase ? 'purchase-orders-page:' : 'orders-page:';
        if ($page > 1) {
            $navigation[] = $this->button('Previous', $prefix.($page - 1));
        }
        if ($orders->hasMorePages() && $page < 1000) {
            $navigation[] = $this->button('Next', $prefix.($page + 1));
        }
        if ($navigation !== []) {
            $rows[] = ['type' => 1, 'components' => $navigation];
        }
        $description = $orders->isEmpty() ? 'No invoices on this page.' : 'Select an invoice to check the status or resume payment.';

        return $this->panel('**Page '.$page."**\n".$description, $rows, $purchase);
    }

    private function invoice(PurchaseOrder $order): array
    {
        $rows = [];
        $actions = [$this->button('Refresh Status', 'invoice:'.$order->id)];
        if ($order->purpose === 'purchase' && $order->status === 'paid' && $order->issued_license_id) {
            $actions[] = $this->button('License Details', 'issued-key:'.$order->id, 1, '🔐');
        }
        if ($order->status === 'pending' && in_array($order->gateway_status, [null, 'pending'], true)) {
            $actions[] = $this->button('Pay or Resume QRIS', 'pay:'.$order->id, 1);
        }
        if ($order->canBeCancelled()) {
            $actions[] = $this->button('Cancel Invoice', 'cancel:'.$order->id, 4);
        }
        $rows[] = ['type' => 1, 'components' => $actions];
        if ($order->purpose === 'purchase' && $order->status === 'paid' && $order->gateway_mode !== 'sandbox') {
            $rows[] = $this->link('Leave a Review (Optional)', 'https://discord.com/channels/'.config('discord.guild_id').'/'.config('discord.review_channel_id'));
        }
        $expires = $order->gateway_expires_at?->setTimezone('Asia/Jakarta')->format('d M Y H:i');

        return $this->panel('Invoice **'.$order->number.'** · Rp '.number_format($order->amount, 0, ',', '.')
            ."\n\n**Paket** · ".$order->product_name."\n**Status** · ".$order->status
            ."\n**Payment** · ".($order->gateway_status ?? 'Not created')
            .($order->gateway_mode === 'sandbox' ? ' · Sandbox' : '')
            .($expires ? "\n**Payment deadline** · ".$expires.' WIB' : ''), $rows, $order->purpose === 'purchase');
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
            $payload = $this->panel('Invoice not found or the session expired.');
            if ($order) {
                $order = $this->payments->createLink($order);
                $payload = $order->gateway_status === 'pending' && $order->gateway_payment_url
                    ? $this->panel('Invoice **'.$order->number.'** · Rp '.number_format($order->amount, 0, ',', '.').' · '.$order->gateway_mode,
                        [$this->link('Pay by QRIS via SumoPod', $order->gateway_payment_url),
                            ['type' => 1, 'components' => [$this->button('View Invoice Status', 'invoice:'.$order->id)]]],
                        $order->purpose === 'purchase')
                    : $this->panel('Payment is unavailable for invoice '.$order->number.'. Check the status before trying again.');
            }
        } catch (ValidationException $error) {
            $payload = $this->panel(collect($error->errors())->flatten()->first() ?? 'Payment is unavailable.');
        } catch (\Throwable $error) {
            logger()->warning('Discord renewal payment failed', ['type' => $error::class]);
            $payload = $this->panel('Payment could not be confirmed. Check the invoice before trying again.');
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
            ? [$this->button('Browse Packages', 'buy', 1, '🛒'), $this->button('Purchase Invoices', 'purchase-orders', 2, '🧾')]
            : [$this->button('My License', 'license', 1, '🔑'), $this->button('Renew License', 'renew', 3, '🔄'),
                $this->button('Invoice', 'orders', 2, '🧾'), $this->button('Discord Account', 'login', 2, '🔗')]];

        return ['type' => 4, 'data' => [
            'flags' => 64,
            'allowed_mentions' => ['parse' => []],
            'embeds' => [[
                'title' => $purchase ? '🛒 New License' : '👤 Member Dashboard',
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
