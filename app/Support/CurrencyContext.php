<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Resolve the active currency for a request.
 *
 * Order of precedence:
 *   1. Manual IDR/USD preference stored in the session.
 *   2. Country from a trusted geolocation source (ID → IDR, other → USD).
 *   3. A previously detected country currency for this session.
 *   4. Fallback: Money::defaultCurrency() (IDR).
 *
 * The detected value is remembered in the session so a later lookup failure
 * does not flip a visitor's currency mid-session. Language (ID/EN) and
 * currency remain fully independent.
 */
final class CurrencyContext
{
    public static function resolve(Request $request): string
    {
        $pref = $request->session()->get('currency');
        if (is_string($pref) && in_array($pref, ['IDR', 'USD'], true)) {
            return $pref;
        }

        if ($country = GeoCountry::resolve($request)) {
            $detected = $country === 'ID' ? 'IDR' : 'USD';
            $request->session()->put('geo_currency', $detected);

            return $detected;
        }

        $geo = $request->session()->get('geo_currency');
        if (is_string($geo) && in_array($geo, ['IDR', 'USD'], true)) {
            return $geo;
        }

        return Money::defaultCurrency();
    }

    public static function current(): string
    {
        return app()->bound('active_currency') ? (string) app('active_currency') : Money::defaultCurrency();
    }
}
