<?php

namespace App\Support;

use App\Models\PaymentGateway;
use App\Models\Setting;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;

class PaypalSettings
{
    public const CURRENCIES = ['USD', 'EUR', 'GBP', 'SGD', 'PHP', 'AUD', 'CAD', 'CHF', 'HKD', 'NZD', 'THB'];

    public static function mode(): string
    {
        return Setting::valueFor('paypal_mode', 'sandbox') === 'production' ? 'production' : 'sandbox';
    }

    public static function secret(string $key, ?string $mode = null): string
    {
        $value = Setting::valueFor('paypal_'.($mode ?? self::mode()).'_'.$key);
        if ($value === '') return '';
        try { return Crypt::decryptString($value); }
        catch (DecryptException) { return ''; }
    }

    public static function saveSecret(string $key, string $value, string $mode): void
    {
        Setting::updateOrCreate(
            ['name' => 'paypal_'.$mode.'_'.$key],
            ['value' => Crypt::encryptString($value)]
        );
    }

    public static function currency(): string
    {
        $currency = strtoupper(Setting::valueFor('paypal_currency', 'USD'));
        return in_array($currency, self::CURRENCIES, true) ? $currency : 'USD';
    }

    public static function connectionVerified(?string $mode = null): bool
    {
        return Setting::valueFor('paypal_'.($mode ?? self::mode()).'_connection_verified_at') !== '';
    }

    public static function idrPerUnit(): float
    {
        $rate = (float) Setting::valueFor('paypal_idr_per_unit', '0');
        return is_finite($rate) && $rate > 0 ? $rate : 0;
    }

    public static function enabled(): bool
    {
        return (bool) PaymentGateway::where('provider', 'paypal')->value('enabled');
    }

    public static function ready(?string $mode = null): bool
    {
        $mode ??= self::mode();
        return self::enabled()
            && self::secret('client_id', $mode) !== ''
            && self::secret('client_secret', $mode) !== ''
            && self::secret('webhook_id', $mode) !== ''
            && self::idrPerUnit() > 0
            && self::connectionVerified($mode)
            && in_array(self::currency(), self::CURRENCIES, true)
            && ! ($mode === 'production' && app()->environment('local'));
    }

    public static function unavailableReason(?string $mode = null): ?string
    {
        $mode ??= self::mode();
        if (! self::enabled()) return 'PayPal belum diaktifkan oleh admin.';
        if (self::secret('client_id', $mode) === '') return 'PayPal Client ID belum diatur untuk '.($mode === 'sandbox' ? 'Sandbox' : 'Live').'.';
        if (self::secret('client_secret', $mode) === '') return 'PayPal Client Secret belum diatur untuk '.($mode === 'sandbox' ? 'Sandbox' : 'Live').'.';
        if (self::secret('webhook_id', $mode) === '') return 'PayPal Webhook ID belum diatur untuk '.($mode === 'sandbox' ? 'Sandbox' : 'Live').'.';
        if (self::idrPerUnit() <= 0) return 'Kurs konversi IDR per unit mata uang PayPal harus diisi lebih dari 0.';
        if (! self::connectionVerified($mode)) return 'Uji koneksi OAuth PayPal '.($mode === 'sandbox' ? 'Sandbox' : 'Live').' belum berhasil. Jalankan Test connection sebelum mengaktifkan gateway.';
        if ($mode === 'production' && app()->environment('local')) return 'PayPal Live tidak tersedia di server lokal.';
        return null;
    }

    public static function amountInPaypalCurrency(int $idr): string
    {
        $rate = self::idrPerUnit();
        if ($rate <= 0) throw new \RuntimeException('PayPal exchange rate is not configured.');
        $converted = round($idr / $rate, 2);
        if ($converted < 0.01) {
            throw \Illuminate\Validation\ValidationException::withMessages(['payment' => 'Nominal pesanan terlalu kecil setelah konversi PayPal. Periksa kurs atau hubungi admin.']);
        }
        return number_format($converted, 2, '.', '');
    }
}
