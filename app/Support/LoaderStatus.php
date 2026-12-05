<?php

namespace App\Support;

use App\Models\Game;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

/**
 * Lightweight, read-only service probes for the public /status page.
 *
 * Checks either make an unauthenticated request to a trusted, configured
 * endpoint and interpret the response against its documented contract, or
 * inspect read-only configuration (stored DLL releases). Guards never
 * activate keys, bind HWID, run logins, or mutate data. Results are cached for
 * a short TTL so public traffic does not hammer the probed services.
 */
class LoaderStatus
{
    public const OPERATIONAL = 'operational';

    public const DEGRADED = 'degraded';

    public const UNAVAILABLE = 'unavailable';

    public const UNKNOWN = 'unknown';

    /**
     * @return array{summary: string, checked_at: CarbonImmutable, components: array}
     */
    public function summary(): array
    {
        $components = [
            'license_api' => $this->remember('license_api', fn () => $this->checkLicenseApi()),
            'loader_download' => $this->remember('loader_download', fn () => $this->checkLoaderDownload()),
        ];

        $severity = [self::UNAVAILABLE => 3, self::DEGRADED => 2, self::OPERATIONAL => 1, self::UNKNOWN => 0];
        $summary = self::UNKNOWN;
        $checkedAt = null;

        foreach ($components as $component) {
            if ($severity[$component['status']] > $severity[$summary]) {
                $summary = $component['status'];
            }
            $at = $component['checked_at'] ?? null;
            if ($at && ($checkedAt === null || $at->greaterThan($checkedAt))) {
                $checkedAt = $at;
            }
        }

        return [
            'summary' => $summary,
            'checked_at' => $checkedAt ?? CarbonImmutable::now('Asia/Jakarta'),
            'components' => $components,
        ];
    }

    public function forget(): void
    {
        Cache::forget('status.check.license_api');
        Cache::forget('status.check.loader_download');
    }

    /**
     * @return array{status: string, detail_key: string, data: array, checked_at: CarbonImmutable}
     */
    private function remember(string $name, callable $probe): array
    {
        $ttl = max(5, (int) config('status.cache_ttl_seconds', 60));

        return Cache::remember('status.check.'.$name, $ttl, function () use ($probe): array {
            $state = $probe();
            $state['checked_at'] = CarbonImmutable::now('Asia/Jakarta');

            return $state;
        });
    }

    /**
     * @return array{status: string, detail_key: string, data: array}
     */
    private function checkLicenseApi(): array
    {
        $url = (string) config('status.license_api_url', rtrim((string) config('app.url'), '/').'/api/v1/licenses/status');
        $timeout = max(1, (int) config('status.timeout_seconds', 4));

        try {
            $response = Http::withoutRedirecting()->timeout($timeout)->get($url);
        } catch (\Throwable) {
            return ['status' => self::UNAVAILABLE, 'detail_key' => 'status.license.unreachable', 'data' => []];
        }

        $isJson = str_contains($response->header('Content-Type', ''), 'application/json');
        $status = $response->status();

        if ($isJson && $status === 200) {
            return ['status' => self::OPERATIONAL, 'detail_key' => 'status.license.ok', 'data' => []];
        }

        if ($isJson && in_array($status, [401, 422], true)) {
            return ['status' => self::OPERATIONAL, 'detail_key' => 'status.license.ok_auth', 'data' => []];
        }

        if ($status >= 500) {
            return ['status' => self::UNAVAILABLE, 'detail_key' => 'status.license.server_error', 'data' => []];
        }

        return ['status' => self::DEGRADED, 'detail_key' => 'status.license.out_of_contract', 'data' => []];
    }

    /**
     * @return array{status: string, detail_key: string, data: array}
     */
    private function checkLoaderDownload(): array
    {
        $games = $this->gamesWithReleases();

        if ($games->isEmpty()) {
            return ['status' => self::UNKNOWN, 'detail_key' => 'status.download.none_configured', 'data' => []];
        }

        $paths = [];

        foreach ($games as $game) {
            $variants = is_array($game->dll_variants ?? null) ? $game->dll_variants : [];

            foreach ($variants as $variant) {
                if (! empty($variant['path']) && is_string($variant['path'])) {
                    $paths[] = $variant['path'];
                }
            }

            if (! empty($game->dll_path) && is_string($game->dll_path)) {
                $paths[] = $game->dll_path;
            }
        }

        if ($paths === []) {
            return ['status' => self::UNKNOWN, 'detail_key' => 'status.download.no_files', 'data' => []];
        }

        $missing = 0;

        foreach ($paths as $path) {
            if (! Storage::disk('local')->exists($path)) {
                $missing++;
            }
        }

        $total = count($paths);

        if ($missing === 0) {
            return ['status' => self::OPERATIONAL, 'detail_key' => 'status.download.ok', 'data' => ['count' => $total]];
        }

        return ['status' => self::DEGRADED, 'detail_key' => 'status.download.partial', 'data' => ['ok' => $total - $missing, 'total' => $total]];
    }

    private function gamesWithReleases(): Collection
    {
        try {
            return Game::query()
                ->where(fn ($q) => $q
                    ->whereNotNull('dll_path')->where('dll_path', '!=', '')
                    ->orWhereNotNull('dll_variants'))
                ->get(['id', 'name', 'code', 'dll_path', 'dll_variants']);
        } catch (\Throwable) {
            return collect();
        }
    }
}
