<?php

namespace App\Services;

use App\Models\LicenseEvent;
use App\Models\PurchaseOrder;
use App\Support\ExchangeRates;
use App\Support\PaypalSettings;
use App\Support\StorefrontPricing;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class PaypalService
{
    private function baseUrl(string $mode): string
    {
        return $mode === 'production' ? 'https://api-m.paypal.com' : 'https://api-m.sandbox.paypal.com';
    }

    private function accessToken(string $mode, int $timeout = 15): string
    {
        $clientId = PaypalSettings::secret('client_id', $mode);
        $clientSecret = PaypalSettings::secret('client_secret', $mode);
        if ($clientId === '' || $clientSecret === '') {
            throw ValidationException::withMessages(['payment' => 'PayPal Client ID dan Client Secret belum dikonfigurasi.']);
        }

        $response = Http::acceptJson()->asForm()->withBasicAuth($clientId, $clientSecret)
            ->connectTimeout(min(5, $timeout))->timeout($timeout)
            ->post($this->baseUrl($mode).'/v1/oauth2/token', ['grant_type' => 'client_credentials']);

        $token = $response->json('access_token');
        if (! $response->successful() || ! is_string($token) || $token === '') {
            Log::warning('paypal.oauth.failed', ['mode' => $mode, 'http_status' => $response->status()]);
            throw ValidationException::withMessages(['payment' => 'PayPal authentication gagal. Periksa Client ID dan Client Secret.']);
        }

        return $token;
    }

    public function testConnection(string $mode): void
    {
        $this->accessToken($mode);
    }

    public function createOrder(PurchaseOrder $order): PurchaseOrder
    {
        $mode = PaypalSettings::mode();
        if (! PaypalSettings::ready($mode)) {
            throw ValidationException::withMessages(['payment' => PaypalSettings::unavailableReason($mode)]);
        }

        $claimed = DB::transaction(function () use ($order, $mode): bool {
            $locked = PurchaseOrder::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'pending') {
                throw ValidationException::withMessages(['payment' => 'Pesanan ini tidak lagi menunggu pembayaran.']);
            }
            if ($locked->payment_provider === 'PayPal' && $locked->gateway_status === 'pending' && $locked->gateway_payment_url) {
                return false;
            }
            if ($locked->gateway_status !== null || $locked->gateway_payment_id !== null) {
                throw ValidationException::withMessages(['payment' => 'Pesanan sudah memiliki proses pembayaran. Gunakan invoice yang sama atau hubungi admin.']);
            }
            if ($locked->purpose === 'renewal') {
                $demo = PurchaseOrder::where('issued_license_id', $locked->target_license_id)->where('gateway_mode', 'sandbox')->where('purpose', 'purchase')->where('status', 'paid')->exists();
                if ($demo !== ($mode === 'sandbox')) {
                    throw ValidationException::withMessages(['payment' => 'Mode PayPal tidak sesuai dengan jenis lisensi. Gunakan Sandbox untuk key demo dan Live untuk key produksi.']);
                }
            }
            $usdRate = $locked->checkout_usd_rate;
            $currency = $usdRate === null ? PaypalSettings::currency() : 'USD';
            $rate = $usdRate === null ? ExchangeRates::idrPerUnit($currency) : (float) $usdRate;
            $amount = $usdRate === null
                ? PaypalSettings::amountInPaypalCurrency((int) $locked->amount, $rate)
                : number_format(StorefrontPricing::wholeUsd($locked->amount, (float) $usdRate), 2, '.', '');
            if ((float) $amount <= 0) {
                throw ValidationException::withMessages(['payment' => 'Invalid PayPal amount.']);
            }
            $locked->update([
                'gateway_mode' => $mode,
                'gateway_status' => 'creating',
                'payment_provider' => 'PayPal',
                'payment_method' => 'paypal',
                'gateway_currency' => $currency,
                'gateway_amount' => $amount,
                'gateway_exchange_rate' => $rate,
            ]);
            return true;
        }, 3);

        if (! $claimed) return $order->fresh();

        $mode = $order->fresh()->gateway_mode;
        try {
            $token = $this->accessToken($mode);
            $amount = (string) $order->fresh()->gateway_amount;
            $currency = $order->fresh()->gateway_currency;
            $payload = [
                'intent' => 'CAPTURE',
                'purchase_units' => [[
                    'reference_id' => $order->number,
                    'custom_id' => $order->number,
                    'invoice_id' => $order->number,
                    'description' => substr($order->product_name, 0, 127),
                    'amount' => ['currency_code' => $currency, 'value' => $amount],
                ]],
                'application_context' => [
                    'brand_name' => config('app.name', 'KazuhaDev'),
                    'shipping_preference' => 'NO_SHIPPING',
                    'user_action' => 'PAY_NOW',
                    'return_url' => route('payments.paypal.return', ['order' => $order->number]),
                    'cancel_url' => route('payments.paypal.cancel', ['order' => $order->number]),
                ],
            ];
            $response = Http::acceptJson()->asJson()->withToken($token)
                ->withHeaders(['PayPal-Request-Id' => substr(hash('sha256', 'create:'.$order->number), 0, 32)])
                ->connectTimeout(5)->timeout(20)
                ->post($this->baseUrl($mode).'/v2/checkout/orders', $payload);

            $paypalOrderId = $response->json('id');
            $links = $response->json('links', []);
            $approval = collect($links)->first(fn ($link) => in_array($link['rel'] ?? '', ['approve', 'payer-action'], true))['href'] ?? null;
            $parts = is_string($approval) ? parse_url($approval) : [];
            $host = strtolower($parts['host'] ?? '');
            $validHost = $host === 'paypal.com' || str_ends_with($host, '.paypal.com');
            $validUrl = is_string($approval) && ($parts['scheme'] ?? '') === 'https'
                && $validHost && filter_var($approval, FILTER_VALIDATE_URL) !== false
                && ! isset($parts['user']) && ! isset($parts['pass']) && ! isset($parts['port']);

            if (! $response->successful() || ! is_string($paypalOrderId) || $paypalOrderId === '' || ! $validUrl) {
                Log::warning('paypal.order.create_failed', ['order_number' => $order->number, 'mode' => $mode, 'http_status' => $response->status()]);
                throw new \RuntimeException('PayPal order creation was not confirmed.');
            }

            PurchaseOrder::whereKey($order->id)->where('gateway_status', 'creating')->update([
                'gateway_payment_id' => $paypalOrderId,
                'gateway_payment_url' => $approval,
                'gateway_status' => 'pending',
            ]);
            LicenseEvent::create([
                'license_key_id' => $order->owner_license_id,
                'action' => 'paypal_order_created',
                'metadata' => ['order_number' => $order->number, 'mode' => $mode, 'currency' => $currency],
            ]);
            Log::info('paypal.order.created', ['order_number' => $order->number, 'mode' => $mode, 'currency' => $currency]);
            return $order->fresh();
        } catch (\Throwable $exception) {
            Log::warning('paypal.order.uncertain', ['order_number' => $order->number, 'mode' => $mode, 'exception_type' => $exception::class]);
            PurchaseOrder::whereKey($order->id)->where('gateway_status', 'creating')->update(['gateway_status' => 'uncertain']);
            if ($exception instanceof ValidationException) {
                // OAuth rejection happens before a PayPal order is created, so it is safe to retry after fixing credentials.
                PurchaseOrder::whereKey($order->id)->where('gateway_status', 'creating')->update([
                    'gateway_status' => null, 'gateway_mode' => null, 'payment_provider' => null,
                    'payment_method' => 'manual', 'gateway_currency' => null, 'gateway_amount' => null, 'gateway_exchange_rate' => null,
                ]);
                throw $exception;
            }
            throw ValidationException::withMessages(['payment' => 'Respons PayPal belum dapat dipastikan. Pesanan tetap tersimpan; jangan membuat pembayaran ulang. Hubungi admin dengan nomor pesanan.']);
        }
    }

    public function captureApproved(PurchaseOrder $order, string $paypalOrderId, ?string $ip = null): PurchaseOrder
    {
        if ($order->payment_provider !== 'PayPal' || ! $order->gateway_payment_id || ! hash_equals($order->gateway_payment_id, $paypalOrderId)) {
            abort(409, 'PayPal order does not match this invoice.');
        }
        if ($order->status === 'paid') return $order;
        if ($order->status !== 'pending' || $order->created_at->lte(now()->subHours(24))) {
            abort(409, 'This PayPal invoice has expired or is no longer active.');
        }
        if (! in_array($order->gateway_status, ['pending', 'pending_review', 'uncertain'], true)) {
            abort(409, 'PayPal invoice is not ready for capture.');
        }

        $mode = $order->gateway_mode;
        $token = $this->accessToken($mode);
        $response = Http::acceptJson()->asJson()->withToken($token)
            ->withHeaders(['PayPal-Request-Id' => substr(hash('sha256', 'capture:'.$order->number), 0, 32)])
            ->connectTimeout(5)->timeout(25)
            ->post($this->baseUrl($mode).'/v2/checkout/orders/'.$paypalOrderId.'/capture', (object) []);

        // The capture endpoint response may omit purchase-unit identifiers or contain a
        // partial representation. Always reconcile against PayPal's canonical order resource.
        // The order can be COMPLETED while its individual capture is still PENDING_REVIEW.
        $lookup = Http::acceptJson()->withToken($token)->connectTimeout(5)->timeout(15)
            ->get($this->baseUrl($mode).'/v2/checkout/orders/'.$paypalOrderId);
        $payload = $lookup->successful() ? $lookup->json() : null;

        if (! is_array($payload) && $response->successful()) {
            $candidate = $response->json();
            if (is_array($candidate) && ($candidate['id'] ?? null) === $paypalOrderId) {
                $payload = $candidate;
            }
        }

        if (! $lookup->successful()) {
            Log::warning('paypal.order.reconciliation_failed', [
                'order_number' => $order->number,
                'mode' => $mode,
                'http_status' => $lookup->status(),
                'capture_http_status' => $response->status(),
            ]);
        }

        return $this->settleCapturedOrder($order, $paypalOrderId, $payload, $ip);
    }

    public function refreshPendingReview(PurchaseOrder $order, ?string $ip = null): void
    {
        $paypalOrderId = $order->gateway_payment_id;
        if ($order->payment_provider !== 'PayPal' || $order->status !== 'pending'
            || $order->gateway_status !== 'pending_review' || ! $paypalOrderId
            || ! Cache::add('paypal:review:'.$order->id, true, 8)) {
            return;
        }

        $mode = $order->gateway_mode;
        $token = $this->accessToken($mode, 3);
        $lookup = Http::acceptJson()->withToken($token)->connectTimeout(2)->timeout(3)
            ->get($this->baseUrl($mode).'/v2/checkout/orders/'.rawurlencode($paypalOrderId));

        if ($lookup->successful() && $lookup->json('purchase_units.0.payments.captures.0.status') === 'COMPLETED') {
            $this->settleCapturedOrder($order, $paypalOrderId, $lookup->json(), $ip);
        }
    }

    private function settleCapturedOrder(PurchaseOrder $order, string $paypalOrderId, mixed $payload, ?string $ip): PurchaseOrder
    {
        if (! is_array($payload) || ($payload['id'] ?? null) !== $paypalOrderId || ($payload['status'] ?? null) !== 'COMPLETED') {
            PurchaseOrder::whereKey($order->id)->where('status', 'pending')->update(['gateway_status' => 'uncertain']);
            throw ValidationException::withMessages(['payment' => 'PayPal belum mengonfirmasi pembayaran. Jangan membayar ulang; invoice sedang menunggu rekonsiliasi.']);
        }

        $unit = $payload['purchase_units'][0] ?? [];
        $amount = $unit['payments']['captures'][0]['amount'] ?? [];
        $capture = $unit['payments']['captures'][0] ?? [];
        $expectedAmount = (string) $order->gateway_amount;
        $captureValue = $amount['value'] ?? null;
        $actualAmount = is_string($captureValue) && preg_match('/^[0-9]+(?:\.[0-9]{1,2})?$/D', $captureValue)
            ? number_format((float) $captureValue, 2, '.', '')
            : null;
        $captureId = $capture['id'] ?? null;
        $captureStatus = $capture['status'] ?? null;
        $valid = ($unit['reference_id'] ?? null) === $order->number
            && ($unit['custom_id'] ?? null) === $order->number
            && ($amount['currency_code'] ?? null) === $order->gateway_currency
            && $actualAmount === $expectedAmount
            && is_string($captureId) && $captureId !== '';
        if (! $valid) {
            Log::warning('paypal.capture.mismatch', ['order_number' => $order->number, 'paypal_order_id' => $paypalOrderId]);
            abort(409, 'PayPal capture does not match the invoice.');
        }

        if ($order->status === 'paid') return $order->fresh();

        // PayPal may complete the checkout order while holding the capture for review.
        // Keep the invoice unpaid and reconcile it again when PayPal releases the capture.
        if ($captureStatus === 'PENDING') {
            PurchaseOrder::whereKey($order->id)->where('status', 'pending')->update(['gateway_status' => 'pending_review']);
            Log::info('paypal.capture.pending_review', ['order_number' => $order->number, 'mode' => $order->gateway_mode]);
            return $order->fresh();
        }

        if ($captureStatus !== 'COMPLETED') {
            PurchaseOrder::whereKey($order->id)->where('status', 'pending')->update(['gateway_status' => 'uncertain']);
            Log::warning('paypal.capture.not_completed', ['order_number' => $order->number, 'mode' => $order->gateway_mode, 'capture_status' => is_string($captureStatus) ? $captureStatus : 'missing']);
            throw ValidationException::withMessages(['payment' => 'PayPal belum menyelesaikan capture pembayaran. Invoice tetap belum dibayar dan akan menunggu konfirmasi PayPal.']);
        }
        $paidAt = $capture['create_time'] ?? now()->toIso8601String();
        if ($order->gateway_mode === 'sandbox') {
            DB::transaction(function () use ($order, $captureId, $paidAt): void {
                $locked = PurchaseOrder::whereKey($order->id)->lockForUpdate()->firstOrFail();
                if ($locked->status === 'paid') return;
                abort_unless($locked->status === 'pending' && $locked->created_at->gt(now()->subHours(24)), 409, 'This PayPal invoice has expired or is no longer active.');
                $license = null;
                if ($locked->purpose === 'renewal') {
                    $license = app(PurchaseService::class)->applyRenewal($locked, null, request()->ip(), true);
                } else {
                    $seconds = $locked->duration_seconds ?? $locked->days * 86400;
                    [$license] = app(LicenseService::class)->issue([
                        'label' => '[DEMO] '.$locked->product_name.' · '.$locked->number,
                        'member_name' => $locked->member_name,
                        'notes' => 'PayPal sandbox: portal member testing only.',
                        'hours' => intdiv($seconds, 3600),
                        'minutes' => intdiv($seconds % 3600, 60),
                        'game_ids' => $locked->game_ids ?? [],
                    ], null, request()->ip(), null, 'paid', $locked->product_name);
                }
                $locked->update([
                    'status' => 'paid', 'gateway_status' => 'completed',
                    'paid_at' => \Carbon\CarbonImmutable::parse($paidAt)->utc(),
                    'verified_at' => now(), 'payment_reference' => 'paypal-sandbox:'.$captureId,
                    'issued_license_id' => $license?->id,
                    'payment_notes' => 'PayPal sandbox; demo license only, no real revenue.',
                ]);
                LicenseEvent::create(['license_key_id' => $locked->owner_license_id, 'action' => 'paypal_sandbox_payment_completed', 'metadata' => ['order_number' => $locked->number, 'mode' => 'sandbox']]);
            }, 3);
            return $order->fresh();
        }

        $rate = (float) ($order->gateway_exchange_rate ?: ExchangeRates::idrPerUnit($order->gateway_currency));
        $paypalFee = $capture['seller_receivable_breakdown']['paypal_fee'] ?? [];
        $feeIdr = ($paypalFee['currency_code'] ?? null) === $order->gateway_currency && is_numeric($paypalFee['value'] ?? null)
            ? (int) round((float) $paypalFee['value'] * $rate)
            : 0;

        return app(PurchaseService::class)->settle($order, null, 'paypal:'.$captureId, $ip, [
            'gateway_verified' => true,
            'payment_method' => 'paypal',
            'payment_provider' => 'PayPal',
            'gateway_paid_at' => $paidAt,
            'fee' => $feeIdr,
            'gross_amount_idr' => $rate > 0 ? (int) round((float) $actualAmount * $rate) : $order->amount,
            'paypal_capture_amount' => $actualAmount,
        ]);
    }

    public function handleWebhook(\Illuminate\Http\Request $request, string $mode): void
    {
        $rawEvent = $request->getContent();
        $event = json_decode($rawEvent, true);

        abort_unless(is_array($event) && str_starts_with(ltrim($rawEvent), '{'), 400, 'Invalid PayPal webhook JSON.');

        $verification = [
            'auth_algo' => $request->header('paypal-auth-algo'),
            'cert_url' => $request->header('paypal-cert-url'),
            'transmission_id' => $request->header('paypal-transmission-id'),
            'transmission_sig' => $request->header('paypal-transmission-sig'),
            'transmission_time' => $request->header('paypal-transmission-time'),
            'webhook_id' => PaypalSettings::secret('webhook_id', $mode),
        ];
        Log::warning('paypal.webhook.verification_diagnostics', [
            'mode' => $mode,
            'event_id' => $event['id'] ?? null,
            'event_type' => $event['event_type'] ?? null,
            'resource_type' => $event['resource_type'] ?? null,
            'headers_present' => [
                'auth_algo' => is_string($verification['auth_algo']) && $verification['auth_algo'] !== '',
                'cert_url' => is_string($verification['cert_url']) && $verification['cert_url'] !== '',
                'transmission_id' => is_string($verification['transmission_id']) && $verification['transmission_id'] !== '',
                'transmission_sig' => is_string($verification['transmission_sig']) && $verification['transmission_sig'] !== '',
                'transmission_time' => is_string($verification['transmission_time']) && $verification['transmission_time'] !== '',
            ],
            'auth_algo' => $verification['auth_algo'],
            'cert_scheme' => is_string($verification['cert_url']) ? parse_url($verification['cert_url'], PHP_URL_SCHEME) : null,
            'cert_host' => is_string($verification['cert_url']) ? parse_url($verification['cert_url'], PHP_URL_HOST) : null,
            'cert_path_prefix' => is_string($verification['cert_url']) ? substr((string) parse_url($verification['cert_url'], PHP_URL_PATH), 0, 48) : null,
            'transmission_time' => $verification['transmission_time'],
            'transmission_id_length' => is_string($verification['transmission_id']) ? strlen($verification['transmission_id']) : 0,
            'transmission_sig_length' => is_string($verification['transmission_sig']) ? strlen($verification['transmission_sig']) : 0,
            'webhook_id_configured' => $verification['webhook_id'] !== '',
            'webhook_id_sha256' => hash('sha256', (string) $verification['webhook_id']),
            'raw_body_sha256' => hash('sha256', $rawEvent),
            'raw_body_length' => strlen($rawEvent),
        ]);
        if (in_array(null, array_slice($verification, 0, 5), true) || $verification['webhook_id'] === '') {
            Log::warning('paypal.webhook.verification_headers_missing', [
                'mode' => $mode,
                'missing' => array_keys(array_filter(array_slice($verification, 0, 5), fn ($value) => $value === null)),
                'webhook_id_configured' => $verification['webhook_id'] !== '',
            ]);
            abort(401, 'Missing PayPal webhook verification headers.');
        }
        // PayPal requires the original JSON bytes for webhook_event during verification.
        $verificationBody = substr(json_encode($verification, JSON_THROW_ON_ERROR), 0, -1)
            .',"webhook_event":'.$rawEvent.'}';
        $token = $this->accessToken($mode);
        $verified = Http::acceptJson()->withBody($verificationBody, 'application/json')->withToken($token)
            ->connectTimeout(5)->timeout(15)
            ->post($this->baseUrl($mode).'/v1/notifications/verify-webhook-signature');
        if (! $verified->successful() || $verified->json('verification_status') !== 'SUCCESS') {
            Log::warning('paypal.webhook.signature_verification_failed', [
                'mode' => $mode,
                'http_status' => $verified->status(),
                'verification_status' => $verified->json('verification_status'),
                'paypal_error' => $verified->json('name'),
                'paypal_message' => is_string($verified->json('message')) ? substr($verified->json('message'), 0, 240) : null,
            ]);
            abort(401, 'Invalid PayPal webhook signature.');
        }

        $eventType = $event['event_type'] ?? '';
        $resource = $event['resource'] ?? [];

        // Capture server-side when PayPal reports buyer approval, even if the browser never returns.
        if ($eventType === 'CHECKOUT.ORDER.APPROVED') {
            $paypalOrderId = $resource['id'] ?? null;
            if (! is_string($paypalOrderId) || $paypalOrderId === '') return;
            $order = PurchaseOrder::where('gateway_payment_id', $paypalOrderId)->where('payment_provider', 'PayPal')->first();
            if (! $order || $order->gateway_mode !== $mode || $order->status === 'paid') return;
            $this->captureApproved($order, $paypalOrderId, $request->ip());
            return;
        }

        if (! in_array($eventType, ['PAYMENT.CAPTURE.PENDING', 'PAYMENT.CAPTURE.COMPLETED'], true)) return;
        $paypalOrderId = $resource['supplementary_data']['related_ids']['order_id'] ?? null;
        if (! is_string($paypalOrderId) || $paypalOrderId === '') return;
        $order = PurchaseOrder::where('gateway_payment_id', $paypalOrderId)->where('payment_provider', 'PayPal')->first();
        if (! $order || $order->gateway_mode !== $mode || $order->status === 'paid') return;
        $lookup = Http::acceptJson()->withToken($token)->connectTimeout(5)->timeout(15)
            ->get($this->baseUrl($mode).'/v2/checkout/orders/'.$paypalOrderId);
        abort_unless($lookup->successful(), 503, 'Unable to reconcile PayPal order.');
        $this->settleCapturedOrder($order, $paypalOrderId, $lookup->json(), $request->ip());
    }
}
