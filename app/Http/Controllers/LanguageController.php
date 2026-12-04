<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;

class LanguageController extends Controller
{
    /**
     * Switch the application locale and return to the page the user was reading.
     *
     * The return target is taken explicitly from the ?return= query param supplied
     * by the toggle link (not from redirect()->back(), which can resolve to a
     * screenshot/image endpoint via the referer or the session previous URL).
     */
    public function switch(Request $request, string $lang): RedirectResponse
    {
        $lang = in_array($lang, ['id', 'en'], true) ? $lang : 'en';

        $request->session()->put('locale', $lang);
        app()->setLocale($lang);

        return redirect($this->resolveReturnTarget($request->query('return')));
    }

    /**
     * Resolve a safe, same-origin application path to redirect to.
     */
    private function resolveReturnTarget(mixed $candidate): string
    {
        $home = route('home');

        if (! is_string($candidate) || $candidate === '') {
            return $home;
        }

        // Must be a relative path on the same origin.
        if (! str_starts_with($candidate, '/') || str_starts_with($candidate, '//')) {
            return $home;
        }

        $parsed = parse_url($candidate);
        if ($parsed === false || isset($parsed['scheme']) || isset($parsed['host'])) {
            return $home;
        }

        $path = $parsed['path'] ?? '/';
        $query = isset($parsed['query']) ? '?'.$parsed['query'] : '';

        // Reject the language toggle route itself to avoid a redirect loop.
        if (preg_match('#^/lang/(?:id|en)(?:/|\?|$)#i', $path)) {
            return $home;
        }

        // Reject binary / static asset endpoints (images, downloads, files).
        if (preg_match('#\.(?:png|jpe?g|webp|gif|svg|ico|css|js|woff2?|ttf|mp4|webm|pdf|zip)$#i', $path)) {
            return $home;
        }
        if (preg_match('#^/screenshots/[^/]+/image$#i', $path)) {
            return $home;
        }
        if (preg_match('#^/game-artwork/#i', $path)) {
            return $home;
        }
        if (preg_match('#^/(?:free-access|shortlink)/download#i', $path)) {
            return $home;
        }

        // Only allow paths that resolve to a registered GET route, and never to
        // binary/media or language-switch routes.
        try {
            $targetRequest = Request::create($path, 'GET');
            $route = app('router')->getRoutes()->match($targetRequest);
            if (! $route instanceof Route) {
                return $home;
            }
            $name = $route->getName();
            if (in_array($name, [
                'lang.switch',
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
