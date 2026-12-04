<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Routing\Route;

/**
 * Resolve a safe, same-origin application path for "stay on the same page"
 * redirects (language/currency switches). Mirrors the original LanguageController
 * guard: relative path only, rejects binary/asset/media routes, and always
 * falls back to the named `home` route.
 */
final class SafeReturn
{
    public static function target(mixed $candidate): string
    {
        $home = route('home');

        if (! is_string($candidate) || $candidate === '') {
            return $home;
        }

        if (! str_starts_with($candidate, '/') || str_starts_with($candidate, '//')) {
            return $home;
        }

        $parsed = parse_url($candidate);
        if ($parsed === false || isset($parsed['scheme']) || isset($parsed['host'])) {
            return $home;
        }

        $path = $parsed['path'] ?? '/';
        $query = isset($parsed['query']) ? '?'.$parsed['query'] : '';

        if (preg_match('#^/lang/(?:id|en)(?:/|\?|$)#i', $path)
            || preg_match('#^/currency/(?:idr|usd)(?:/|\?|$)#i', $path)) {
            return $home;
        }

        if (preg_match('#\.(?:png|jpe?g|webp|gif|svg|ico|css|js|woff2?|ttf|mp4|webm|pdf|zip)$#i', $path)) {
            return $home;
        }
        if (preg_match('#^/screenshots/[^/]+/image$#i', $path)
            || preg_match('#^/game-artwork/#i', $path)
            || preg_match('#^/(?:free-access|shortlink)/download#i', $path)) {
            return $home;
        }

        try {
            $targetRequest = Request::create($path, 'GET');
            $route = app('router')->getRoutes()->match($targetRequest);
            if (! $route instanceof Route) {
                return $home;
            }
            $name = $route->getName();
            if (in_array($name, [
                'lang.switch',
                'currency.switch',
                'screenshots.image',
                'games.artwork',
                'games.download',
                'member.games.download',
                'api.console',
            ], true)) {
                return $home;
            }
        } catch (\Throwable) {
            return $home;
        }

        return $path.$query;
    }
}
