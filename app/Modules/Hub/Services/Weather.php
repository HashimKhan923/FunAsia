<?php

namespace App\Modules\Hub\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * US weather from the National Weather Service (api.weather.gov): "free to use for any
 * purpose", no key, a User-Agent required. Canada from Environment and Climate Change
 * Canada's MSC GeoMet city forecasts (free, no key; ECCC must be credited as the source).
 */
class Weather
{
    private const USER_AGENT = 'FunAsia/1.0 (+https://funasia.net)';

    private const ECCC_CITIES = 'https://api.weather.gc.ca/collections/citypageweather-realtime/items';

    /**
     * Next forecast periods ("Tonight", "Wednesday", ...), or null outside the US and Canada or on failure.
     *
     * @return list<array{name: string, temperature: int, unit: string, summary: string, icon: string|null, daytime: bool}>|null
     */
    public function forecast(float $latitude, float $longitude, string $countryCode): ?array
    {
        if ($countryCode === 'CA') {
            return $this->canada($latitude, $longitude);
        }
        if ($countryCode !== 'US') {
            return null;
        }

        $key = sprintf('hub.weather.%.2f,%.2f', $latitude, $longitude);

        $periods = Cache::remember($key, now()->addMinutes(30), function () use ($latitude, $longitude) {
            try {
                $forecastUrl = Cache::rememberForever(sprintf('hub.weather.point.%.2f,%.2f', $latitude, $longitude), fn () => Http::timeout(4)
                    ->withHeaders(['User-Agent' => self::USER_AGENT, 'Accept' => 'application/geo+json'])
                    ->get(sprintf('https://api.weather.gov/points/%.4f,%.4f', $latitude, $longitude))
                    ->throw()
                    ->json('properties.forecast'));

                if (! is_string($forecastUrl)) {
                    return false;
                }

                $periods = Http::timeout(4)
                    ->withHeaders(['User-Agent' => self::USER_AGENT, 'Accept' => 'application/geo+json'])
                    ->get($forecastUrl)
                    ->throw()
                    ->json('properties.periods');

                return is_array($periods) ? array_slice($periods, 0, 6) : false;
            } catch (Throwable) {
                return false; // cached briefly too, so a down API is not hammered
            }
        });

        if (! is_array($periods)) {
            return null;
        }

        return array_values(array_map(fn (array $p) => [
            'name' => (string) ($p['name'] ?? ''),
            'temperature' => (int) ($p['temperature'] ?? 0),
            'unit' => (string) ($p['temperatureUnit'] ?? 'F'),
            'summary' => (string) ($p['shortForecast'] ?? ''),
            'icon' => is_string($p['icon'] ?? null) && str_starts_with($p['icon'], 'https://') ? $p['icon'] : null,
            'daytime' => (bool) ($p['isDaytime'] ?? true),
        ], $periods));
    }

    /**
     * Environment Canada: the forecast of the nearest city page to a point.
     *
     * @return list<array{name: string, temperature: int, unit: string, summary: string, icon: string|null, daytime: bool}>|null
     */
    private function canada(float $latitude, float $longitude): ?array
    {
        $lang = app()->getLocale() === 'fr' ? 'fr' : 'en';
        $key = sprintf('hub.weather.ca.%s.%.2f,%.2f', $lang, $latitude, $longitude);

        $forecasts = Cache::remember($key, now()->addMinutes(45), function () use ($latitude, $longitude) {
            try {
                // City pages near the point (a wider box when none is close), then the nearest one.
                foreach ([0.5, 1.5] as $span) {
                    $features = Http::timeout(10)->withHeaders(['User-Agent' => self::USER_AGENT])
                        ->get(self::ECCC_CITIES, [
                            'f' => 'json',
                            'limit' => 20,
                            'bbox' => sprintf('%.4f,%.4f,%.4f,%.4f', $longitude - $span, $latitude - $span, $longitude + $span, $latitude + $span),
                        ])->throw()->json('features');
                    if (is_array($features) && $features !== []) {
                        usort($features, fn ($a, $b) => self::distance($a, $latitude, $longitude) <=> self::distance($b, $latitude, $longitude));

                        $periods = $features[0]['properties']['forecastGroup']['forecasts'] ?? null;

                        return is_array($periods) ? array_slice($periods, 0, 6) : false;
                    }
                }

                return false;
            } catch (Throwable) {
                return false; // cached too, so a slow or down service is not hammered
            }
        });

        if (! is_array($forecasts)) {
            return null;
        }

        return array_values(array_map(function (array $f) use ($lang) {
            $temperature = $f['temperatures']['temperature'][0] ?? [];
            $name = $f['period']['textForecastName'][$lang] ?? $f['period']['value'][$lang] ?? '';
            $icon = $f['abbreviatedForecast']['icon']['url'] ?? null;

            return [
                'name' => (string) $name,
                'temperature' => (int) round((float) ($temperature['value'][$lang] ?? 0)),
                'unit' => 'C',
                'summary' => (string) ($f['abbreviatedForecast']['textSummary'][$lang] ?? ''),
                'icon' => is_string($icon) && str_starts_with($icon, 'https://') ? $icon : null,
                'daytime' => ($temperature['class']['en'] ?? 'high') === 'high',
            ];
        }, $forecasts));
    }

    /** @param array<string, mixed> $feature */
    private static function distance(array $feature, float $latitude, float $longitude): float
    {
        [$lng, $lat] = $feature['geometry']['coordinates'] ?? [999, 999];

        return ((float) $lat - $latitude) ** 2 + ((float) $lng - $longitude) ** 2;
    }
}
