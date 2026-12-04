<?php

namespace App\Http\Middleware;

use App\Support\CurrencyContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolve the active currency once per request and share it with all views
 * and the container. Runs after the session has started (web group).
 */
class SetActiveCurrency
{
    public function handle(Request $request, Closure $next): Response
    {
        $currency = CurrencyContext::resolve($request);

        app()->instance('active_currency', $currency);
        View::share('currency', $currency);

        $response = $next($request);

        // Price responses are personal (geo + manual preference). Mark them
        // private without adding a global Vary header, so one visitor's
        // currency rendering is never cached and served to another.
        if (! $response->headers->has('Cache-Control')) {
            $response->headers->set('Cache-Control', 'private, max-age=0, must-revalidate');
        }

        return $response;
    }
}
