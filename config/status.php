<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Public service status checks
    |--------------------------------------------------------------------------
    |
    | Trusted diagnostic targets used by the public /status page. Endpoints are
    | read from configuration (env-backed) and are never taken from user input.
    | The license API probe is unauthenticated and read-only; it does not
    | activate keys, bind HWID, or modify data.
    |
    */

    'license_api_url' => env('STATUS_LICENSE_API_URL', rtrim((string) config('app.url'), '/').'/api/v1/licenses/status'),

    'timeout_seconds' => (int) env('STATUS_CHECK_TIMEOUT', 4),

    'cache_ttl_seconds' => (int) env('STATUS_CACHE_TTL', 60),

];
