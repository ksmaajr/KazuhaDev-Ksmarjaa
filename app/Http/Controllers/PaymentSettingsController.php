<?php

namespace App\Http\Controllers;

use App\Models\LicenseEvent;
use App\Models\PaymentGateway;
use App\Models\Setting;
use App\Support\ExchangeRates;
use App\Support\PaymentSettings;
use App\Support\PaypalSettings;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PaymentSettingsController extends Controller
{
    public function edit(): View
    {
        $gateways = PaymentGateway::query()->orderBy('priority')->orderBy('name')->get();

        return view('payment-settings', [
            'gateways' => $gateways,
            'usdQuote' => ExchangeRates::idrQuote('USD'),
            'sumopodMode' => PaymentSettings::mode(),
            'paypalMode' => PaypalSettings::mode(),
        ]);
    }

    public function updateMode(Request $request): RedirectResponse
    {
        $mode = $request->validate(['mode' => ['required', 'in:sandbox,production']])['mode'];

        DB::transaction(function () use ($mode, $request): void {
            $issues = [];
            if (PaypalSettings::mode() !== $mode && PaypalSettings::enabled() && ($issue = PaypalSettings::unavailableReason($mode)) !== null) {
                $issues[] = $issue;
            }
            if (PaymentSettings::mode() !== $mode && PaymentGateway::where('provider', 'sumopod')->where('enabled', true)->exists()
                && ($issue = PaymentSettings::unavailableReason($mode)) !== null) {
                $issues[] = 'SumoPod: '.$issue;
            }
            if ($issues !== []) {
                throw ValidationException::withMessages(['mode' => $issues]);
            }

            Setting::updateOrCreate(['name' => 'payment_mode'], ['value' => $mode]);
            Setting::updateOrCreate(['name' => 'paypal_mode'], ['value' => $mode]);
            LicenseEvent::create([
                'user_id' => $request->user()->id,
                'action' => 'payment_mode_updated',
                'ip_address' => $request->ip(),
                'metadata' => ['mode' => $mode],
            ]);
        });

        return redirect()->route('payments.settings')->with('success', 'Payment environment updated.');
    }

    public function configure(string $gateway): View
    {
        $provider = PaymentGateway::where('provider', $gateway)->firstOrFail();
        abort_unless($provider->adapter_available, 404);

        if ($gateway === 'paypal') {
            $configured = [];
            foreach (['sandbox', 'production'] as $environment) {
                foreach (['client_id', 'client_secret', 'webhook_id'] as $key) {
                    $configured[$environment][$key] = \App\Support\PaypalSettings::secret($key, $environment) !== '';
                }
                $configured[$environment]['connection_verified'] = \App\Support\PaypalSettings::connectionVerified($environment);
            }

            return view('payment-gateway-paypal', [
                'gateway' => $provider,
                'configured' => $configured,
                'currencies' => \App\Support\PaypalSettings::CURRENCIES,
                'paypalCurrency' => \App\Support\PaypalSettings::currency(),
                'paypalIssue' => \App\Support\PaypalSettings::unavailableReason(),
            ]);
        }

        $configured = [];
        foreach (['sandbox', 'production'] as $mode) {
            foreach (['api_key', 'webhook_secret', 'webhook_token'] as $key) {
                $configured[$mode][$key] = PaymentSettings::secret($key, $mode) !== '';
            }
        }

        return view('payment-gateway-configure', [
            'gateway' => $provider,
            'enabled' => $provider->enabled,
            'configured' => $configured,
            'gatewayIssue' => PaymentSettings::unavailableReason(),
        ]);
    }

    public function update(Request $request, string $gateway = 'sumopod'): RedirectResponse
    {
        $provider = PaymentGateway::where('provider', $gateway)->firstOrFail();
        abort_unless($provider->adapter_available, 404);

        if ($gateway === 'paypal') {
            if ($request->has('region_codes')) {
                $request->validate(['region_codes' => ['required', 'string', 'max:750']]);
                $request->merge(['regions' => preg_split('/[\s,]+/', strtoupper($request->string('region_codes')->trim()->toString()), -1, PREG_SPLIT_NO_EMPTY)]);
            }
            $data = $request->validate([
                'regions' => ['sometimes', 'required', 'array', 'min:1', 'max:250'],
                'regions.*' => ['string', 'regex:/^(?:GLOBAL|[A-Z]{2})$/D', 'distinct'],
                'enabled' => ['nullable', 'boolean'],
                'currency' => ['required', 'in:'.implode(',', \App\Support\PaypalSettings::CURRENCIES)],
                'sandbox_client_id' => ['nullable', 'string', 'max:2048'],
                'sandbox_client_secret' => ['nullable', 'string', 'max:2048'],
                'sandbox_webhook_id' => ['nullable', 'string', 'max:2048'],
                'production_client_id' => ['nullable', 'string', 'max:2048'],
                'production_client_secret' => ['nullable', 'string', 'max:2048'],
                'production_webhook_id' => ['nullable', 'string', 'max:2048'],
            ]);

            if ($data['currency'] !== PaypalSettings::currency() && ExchangeRates::idrPerUnit($data['currency']) <= 0) {
                try {
                    ExchangeRates::refreshIdrQuote($data['currency']);
                } catch (\Throwable $exception) {
                    report($exception);
                    throw ValidationException::withMessages(['currency' => 'Kurs mata uang ini belum tersedia. Coba lagi setelah sinkronisasi kurs.']);
                }
            }

            DB::transaction(function () use ($data, $request, $provider): void {
                foreach (['sandbox', 'production'] as $environment) {
                    foreach (['client_id', 'client_secret', 'webhook_id'] as $key) {
                        $value = $data[$environment.'_'.$key] ?? null;
                        if (filled($value)) {
                            \App\Support\PaypalSettings::saveSecret($key, trim($value), $environment);
                            Setting::where('name', 'paypal_'.$environment.'_connection_verified_at')->delete();
                        }
                    }
                }
                Setting::updateOrCreate(['name' => 'paypal_currency'], ['value' => $data['currency']]);
                $provider->update([
                    'enabled' => ! empty($data['enabled']),
                    'regions' => $data['regions'] ?? $provider->regions,
                    'currencies' => [$data['currency']],
                    'payment_methods' => ['PayPal'],
                ]);
                if (! empty($data['enabled'])) {
                    $issue = \App\Support\PaypalSettings::unavailableReason();
                    if ($issue !== null) {
                        throw \Illuminate\Validation\ValidationException::withMessages(['enabled' => $issue]);
                    }
                }
                LicenseEvent::create([
                    'user_id' => $request->user()->id,
                    'action' => 'payment_gateway_updated',
                    'ip_address' => $request->ip(),
                    'metadata' => ['provider' => 'paypal', 'enabled' => ! empty($data['enabled']), 'mode' => PaypalSettings::mode(), 'currency' => $data['currency']],
                ]);
            });

            $message = 'Konfigurasi PayPal berhasil disimpan. Secret kosong mempertahankan kredensial sebelumnya.';
            if ($provider->fresh()->enabled && ($issue = \App\Support\PaypalSettings::unavailableReason()) !== null) {
                $message .= ' Perlu dilengkapi: '.$issue;
            }
            return redirect()->route('payments.gateway.configure', ['gateway' => 'paypal'])->with('success', $message);
        }

        abort_unless($provider->provider === 'sumopod', 404);
        $rules = [
            'enabled' => ['nullable', 'boolean'],
            'regions' => ['required', 'array', 'min:1'],
            'regions.*' => ['required', 'string', 'in:ID'],
        ];
        foreach (['sandbox', 'production'] as $mode) {
            foreach (['api_key', 'webhook_secret', 'webhook_token'] as $key) {
                $rules[$mode.'_'.$key] = ['nullable', 'string', 'max:1024'];
            }
        }
        $data = $request->validate($rules);

        DB::transaction(function () use ($data, $request, $provider): void {
            foreach (['sandbox', 'production'] as $mode) {
                foreach (['api_key', 'webhook_secret', 'webhook_token'] as $key) {
                    if (filled($data[$mode.'_'.$key] ?? null)) {
                        PaymentSettings::saveSecret($key, trim($data[$mode.'_'.$key]), $mode);
                    }
                }
            }
            $provider->update([
                'enabled' => ! empty($data['enabled']),
                'regions' => array_values(array_unique(array_map('strtoupper', $data['regions']))),
            ]);
            Setting::updateOrCreate(['name' => 'payment_enabled'], ['value' => ! empty($data['enabled']) ? '1' : '0']);
            LicenseEvent::create([
                'user_id' => $request->user()->id,
                'action' => 'payment_gateway_updated',
                'ip_address' => $request->ip(),
                'metadata' => ['provider' => $provider->provider, 'enabled' => ! empty($data['enabled']), 'regions' => $provider->fresh()->regions, 'mode' => PaymentSettings::mode()],
            ]);
        });

        $message = 'Konfigurasi '.$provider->name.' berhasil disimpan. Secret kosong mempertahankan kredensial sebelumnya.';
        if ($provider->fresh()->enabled && ($issue = PaymentSettings::unavailableReason()) !== null) {
            $message .= ' Perlu dilengkapi: '.$issue;
        }
        return redirect()->route('payments.gateway.configure', ['gateway' => $provider->provider])->with('success', $message);
    }

    public function testPaypal(Request $request, \App\Services\PaypalService $paypal): RedirectResponse
    {
        $mode = $request->validate(['mode' => ['required', 'in:sandbox,production']])['mode'];
        try {
            $paypal->testConnection($mode);
            Setting::updateOrCreate(['name' => 'paypal_'.$mode.'_connection_verified_at'], ['value' => now()->toIso8601String()]);
        } catch (\Illuminate\Validation\ValidationException $exception) {
            throw $exception;
        } catch (\Throwable) {
            return redirect()->route('payments.gateway.configure', ['gateway' => 'paypal'])->withErrors(['paypal' => 'PayPal connection test failed. Check server connectivity and credentials.']);
        }
        return redirect()->route('payments.gateway.configure', ['gateway' => 'paypal'])->with('success', 'PayPal '.$mode.' OAuth connection berhasil.');
    }
}
