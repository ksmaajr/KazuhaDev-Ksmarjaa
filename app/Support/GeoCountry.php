<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Resolve a visitor's country from a trusted source only.
 *
 * No source is trusted implicitly: the proxy country header is honoured only
 * when (a) a provider is configured and (b) the request's socket peer is one of
 * the configured trusted proxies. Everything else falls back to null, letting
 * the caller use the default currency.
 */
final class GeoCountry
{
    public static function resolve(Request $request): ?string
    {
        return match (config('geo.provider')) {
            'cloudflare' => self::fromTrustedHeader($request),
            'maxmind' => self::fromMaxMind($request),
            default => null,
        };
    }

    private static function fromTrustedHeader(Request $request): ?string
    {
        if (! self::fromTrustedProxy($request)) {
            return null;
        }

        $code = strtoupper(trim((string) $request->header(config('geo.country_header'))));

        return preg_match('/^[A-Z]{2}$/', $code) === 1 ? $code : null;
    }

    private static function fromTrustedProxy(Request $request): bool
    {
        $proxies = config('geo.trusted_proxies', []);
        if ($proxies === []) {
            return false;
        }

        $peer = (string) $request->server('REMOTE_ADDR');
        if ($peer === '') {
            return false;
        }

        foreach ($proxies as $proxy) {
            if ($proxy === '*' || $peer === $proxy || self::ipInCidr($peer, $proxy)) {
                return true;
            }
        }

        return false;
    }

    private static function fromMaxMind(Request $request): ?string
    {
        $db = config('geo.maxmind_db');
        if (! is_string($db) || $db === '' || ! is_file($db)) {
            return null;
        }

        try {
            $reader = new \GeoIp2\Database\Reader($db);
            $record = $reader->country($request->ip());
            $iso = strtoupper((string) $record->country->isoCode);

            return preg_match('/^[A-Z]{2}$/', $iso) === 1 ? $iso : null;
        } catch (\Throwable) {
            return null;
        }
    }

    private static function ipInCidr(string $ip, string $cidr): bool
    {
        if (! str_contains($cidr, '/')) {
            return false;
        }

        [$subnet, $bits] = explode('/', $cidr, 2);
        if (! filter_var($subnet, FILTER_VALIDATE_IP) || ! ctype_digit($bits)) {
            return false;
        }
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) && filter_var($subnet, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            $ipLong = ip2long($ip);
            $subnetLong = ip2long($subnet);
            $mask = $bits === '0' ? 0 : (-1 << (32 - (int) $bits)) & 0xFFFFFFFF;

            return ($ipLong & $mask) === ($subnetLong & $mask);
        }
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) && filter_var($subnet, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
            $ipBin = inet_pton($ip);
            $subnetBin = inet_pton($subnet);
            $bytes = (int) $bits;

            return substr($ipBin, 0, intdiv($bytes, 8)) === substr($subnetBin, 0, intdiv($bytes, 8))
                && substr($ipBin, intdiv($bytes, 8), 1) === substr($subnetBin, intdiv($bytes, 8), 1);
        }

        return false;
    }
}
