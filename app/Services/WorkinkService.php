<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WorkinkService
{
    public const LINK_API_URL = 'https://dashboard.work.ink/_api/v1/link';

    public const BASE_URL = 'https://work.ink/_api/v2';

    public static function isLink(string $url): bool
    {
        $parts = parse_url($url);

        return ($parts['scheme'] ?? '') === 'https'
            && in_array(strtolower($parts['host'] ?? ''), ['work.ink', 'workink.net'], true)
            && ! isset($parts['user'])
            && ! isset($parts['port'])
            && ! isset($parts['query'])
            && ! isset($parts['fragment'])
            && preg_match('~^/[A-Za-z0-9_-]+/[A-Za-z0-9_-]+/?$~D', $parts['path'] ?? '') === 1;
    }

    public static function isDownloadUrl(string $url): bool
    {
        return self::downloadOrigin($url) !== null;
    }

    public static function downloadOrigin(string $url): ?string
    {
        $parts = parse_url($url);
        $host = strtolower($parts['host'] ?? '');
        $port = $parts['port'] ?? 443;

        if (filter_var($url, FILTER_VALIDATE_URL) === false
            || ($parts['scheme'] ?? '') !== 'https'
            || isset($parts['user'])
            || str_contains($url, '\\')
            || ! filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)
            || $port < 1) {
            return null;
        }

        return 'https://'.$host.($port === 443 ? '' : ':'.$port);
    }

    /** @return array{id: string, url: string}|array{error: string} */
    public function createAccessLink(string $apiKey, string $packageName, int $sessionMinutes): array
    {
        try {
            $response = Http::acceptJson()->withoutRedirecting()->connectTimeout(3)->timeout(8)
                ->withHeaders(['X-Api-Key' => $apiKey])
                ->post(self::LINK_API_URL, [
                    'title' => config('app.name').' - Free Access | '.$packageName.' ('.$this->formatDuration($sessionMinutes).')',
                    'destination' => 'https://work.ink/token',
                ]);
        } catch (ConnectionException) {
            return ['error' => 'connection'];
        }

        if (! $response->successful()) {
            return ['error' => match ($response->status()) {
                401, 403 => 'authentication',
                429 => 'rate_limit',
                default => 'http_'.$response->status(),
            }];
        }

        $body = $response->json();
        $candidates = [$body, data_get($body, 'response'), data_get($body, 'data')];
        if (data_get($body, 'error') !== true) {
            foreach ($candidates as $candidate) {
                if (! is_array($candidate)) {
                    continue;
                }

                $id = $candidate['id'] ?? $candidate['linkId'] ?? null;
                $url = $candidate['url'] ?? $candidate['link'] ?? null;
                if ((is_int($id) || is_string($id))
                    && preg_match('/^[1-9][0-9]{0,19}$/D', (string) $id)
                    && is_string($url) && strlen($url) <= 255 && self::isLink($url)) {
                    return ['id' => (string) $id, 'url' => $url];
                }
            }
        }

        Log::warning('ShortLink: Work.ink returned an unreadable link result.', [
            'status' => $response->status(),
            'format' => get_debug_type($body),
            'wrapped_response' => is_array(data_get($body, 'response')),
            'wrapped_data' => is_array(data_get($body, 'data')),
            'id_types' => array_map(fn ($value) => get_debug_type(data_get($value, 'id') ?? data_get($value, 'linkId')), $candidates),
            'url_types' => array_map(fn ($value) => get_debug_type(data_get($value, 'url') ?? data_get($value, 'link')), $candidates),
            'reported_error' => data_get($body, 'error') === true,
        ]);

        return ['error' => 'unexpected_response'];
    }

    private function formatDuration(int $minutes): string
    {
        if ($minutes % 1440 === 0) {
            $days = intdiv($minutes, 1440);
            return $days.' '.($days === 1 ? 'day' : 'days');
        }

        if ($minutes % 60 === 0) {
            $hours = intdiv($minutes, 60);
            return $hours.' '.($hours === 1 ? 'hour' : 'hours');
        }

        return $minutes.' minutes';
    }

    public function override(string $link, string $destination): ?string
    {
        if (! self::isLink($link)) {
            return null;
        }

        try {
            $response = Http::acceptJson()->withoutRedirecting()->connectTimeout(3)->timeout(6)
                ->get(self::BASE_URL.'/override', ['destination' => $destination]);

            $sr = $response->json('sr');

            return $response->successful() && is_string($sr) && $sr !== '' && strlen($sr) <= 4096
                ? $link.'?'.http_build_query(['sr' => $sr], encoding_type: PHP_QUERY_RFC3986)
                : null;
        } catch (ConnectionException) {
            return null;
        }
    }

    public function verify(string $token, string $apiKey, string $linkId): string
    {
        try {
            $response = Http::acceptJson()->withoutRedirecting()->connectTimeout(3)->timeout(6)
                ->withHeaders(['X-Api-Key' => $apiKey])
                ->get(self::BASE_URL.'/token/verify/'.rawurlencode($token));
        } catch (ConnectionException) {
            return 'provider_unavailable';
        }

        if (in_array($response->status(), [401, 403], true)) {
            return 'provider_unauthorized';
        }

        if (! $response->successful() || ! is_bool($response->json('valid'))) {
            return 'provider_unavailable';
        }

        $actualLink = $response->json('info.linkId');
        $expiry = $response->json('info.expiresAfter');

        if ($response->json('valid') !== true
            || (! is_int($actualLink) && ! is_string($actualLink))
            || (string) $actualLink !== $linkId
            || ! is_int($expiry)
            || $expiry <= now()->getTimestampMs()) {
            return 'verification_failed';
        }

        return 'checkpoint_completed';
    }
}
