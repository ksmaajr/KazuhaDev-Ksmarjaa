<?php

namespace App\Support;

use App\Models\PaymentGateway;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\IpUtils;

final class StorefrontPricing
{
    // https://www.cloudflare.com/ips/
    private const CLOUDFLARE_NETWORKS = [
        '173.245.48.0/20', '103.21.244.0/22', '103.22.200.0/22',
        '103.31.4.0/22', '141.101.64.0/18', '108.162.192.0/18',
        '190.93.240.0/20', '188.114.96.0/20', '197.234.240.0/22',
        '198.41.128.0/17', '162.158.0.0/15', '104.16.0.0/13',
        '104.24.0.0/14', '172.64.0.0/13', '131.0.72.0/22',
        '2400:cb00::/32', '2606:4700::/32', '2803:f800::/32',
        '2405:b500::/32', '2405:8100::/32', '2a06:98c0::/29', '2c0f:f248::/32',
    ];

    public static function country(Request $request): ?string
    {
        $country = strtoupper((string) $request->header('CF-IPCountry'));

        return preg_match('/^[A-Z]{2}$/D', $country) && ! in_array($country, ['XX', 'ZZ'], true)
            && IpUtils::checkIp((string) $request->server('REMOTE_ADDR'), self::CLOUDFLARE_NETWORKS)
            ? $country : null;
    }

    public static function gatewayAllowed(string $provider, ?string $country): bool
    {
        $gateway = PaymentGateway::where('provider', $provider)->first();
        $regions = $gateway?->regions ?? [];

        return $gateway?->isOperational() && (in_array('GLOBAL', $regions, true)
            || ($country !== null && in_array($country, $regions, true)));
    }

    public static function usdRate(Request $request): ?float
    {
        $country = self::country($request);
        if ($country === null || $country === 'ID' || ! self::gatewayAllowed('paypal', $country)
            || PaypalSettings::currency() !== 'USD') {
            return null;
        }

        $rate = round(PaypalSettings::idrPerUnit(), 6);

        return $rate > 0 ? $rate : null;
    }

    public static function wholeUsd(int $idr, float $rate): int
    {
        return (int) ceil($idr / $rate);
    }

    public static function label(int $idr, ?float $rate = null): string
    {
        return $rate === null
            ? 'Rp '.number_format($idr, 0, ',', '.')
            : '$'.number_format(self::wholeUsd($idr, $rate));
    }
}
