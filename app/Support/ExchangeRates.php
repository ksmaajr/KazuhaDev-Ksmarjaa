<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use RuntimeException;

final class ExchangeRates
{
    private const MAX_AGE_DAYS = 7;

    /** @return array{rate: float, date: string}|null */
    public static function idrQuote(string $base): ?array
    {
        $data = json_decode(Setting::valueFor('exchange_rate_'.$base.'_IDR'), true);
        if (! is_array($data) || ! self::validDate($data['date'] ?? null) || ! self::validRate($data['rate'] ?? null)) {
            return null;
        }

        return ['rate' => (float) $data['rate'], 'date' => $data['date']];
    }

    public static function idrPerUnit(string $base): float
    {
        return self::idrQuote($base)['rate'] ?? 0.0;
    }

    public static function refreshIdrQuote(string $base): void
    {
        if (! preg_match('/^[A-Z]{3}$/D', $base)) {
            throw new RuntimeException('Invalid exchange-rate currency.');
        }

        $data = Http::acceptJson()->withoutRedirecting()->connectTimeout(3)->timeout(8)
            ->get('https://api.frankfurter.dev/v2/rate/'.$base.'/IDR')->throw()->json();

        if (! is_array($data) || ($data['base'] ?? null) !== $base || ($data['quote'] ?? null) !== 'IDR'
            || ! self::validDate($data['date'] ?? null) || ! self::validRate($data['rate'] ?? null)) {
            throw new RuntimeException('Invalid or stale IDR reference rate.');
        }

        $existing = self::idrQuote($base);
        if ($existing !== null && $existing['date'] > $data['date']) {
            return;
        }

        Setting::updateOrCreate(['name' => 'exchange_rate_'.$base.'_IDR'], [
            'value' => json_encode(['rate' => round((float) $data['rate'], 6), 'date' => $data['date']], JSON_THROW_ON_ERROR),
        ]);
    }

    private static function validRate(mixed $rate): bool
    {
        return is_numeric($rate) && is_finite((float) $rate) && (float) $rate >= 0.000001 && (float) $rate <= 1000000000;
    }

    private static function validDate(mixed $date): bool
    {
        return is_string($date) && preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date)
            && $date >= now('UTC')->subDays(self::MAX_AGE_DAYS)->toDateString()
            && $date <= now('UTC')->toDateString();
    }
}
