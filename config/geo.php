<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Country → landing currency source
    |--------------------------------------------------------------------------
    |
    | Determines the default landing currency for visitors who have not
    | expressed a manual IDR/USD preference.
    |
    | Supported providers:
    |   - 'cloudflare' : trusts the proxy country header (e.g. CF-IPCountry)
    |                    ONLY when the request actually arrived from a proxy in
    |                    `trusted_proxies`. Unlisted peers never get to supply
    |                    a country.
    |   - 'maxmind'    : local GeoIP lookup (DB file path in `maxmind_db`).
    |   - 'none'       : no trusted source → fallback to the default currency.
    |
    */
    'provider' => env('GEO_PROVIDER', 'none'),

    'country_header' => env('GEO_COUNTRY_HEADER', 'CF-IPCountry'),

    'maxmind_db' => env('MAXMIND_DB'),

    /*
    |--------------------------------------------------------------------------
    | Trusted proxies (Cloudflare ranges / internal LB)
    |--------------------------------------------------------------------------
    |
    | Comma-separated IPs or CIDRs. Used both to (a) trust forwarded headers
    | for client IP resolution and (b) gate the proxy country header. Empty by
    | default — nothing is trusted until you configure it.
    |
    */
    'trusted_proxies' => array_values(array_filter(array_map('trim', explode(',', (string) env('TRUSTED_PROXIES', ''))))),
];
