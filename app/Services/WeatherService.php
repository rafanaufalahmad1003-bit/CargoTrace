<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

class WeatherService
{
    private const CONDITIONS = [
        0 => ['Clear sky', 'sun'],
        1 => ['Mainly clear', 'sun'],
        2 => ['Partly cloudy', 'cloud-sun'],
        3 => ['Overcast', 'cloud'],
        45 => ['Fog', 'fog'],
        48 => ['Depositing rime fog', 'fog'],
        51 => ['Light drizzle', 'rain'],
        53 => ['Drizzle', 'rain'],
        55 => ['Dense drizzle', 'rain'],
        61 => ['Slight rain', 'rain'],
        63 => ['Rain', 'rain'],
        65 => ['Heavy rain', 'rain'],
        66 => ['Freezing rain', 'rain'],
        67 => ['Freezing rain', 'rain'],
        71 => ['Slight snow', 'snow'],
        73 => ['Snow', 'snow'],
        75 => ['Heavy snow', 'snow'],
        77 => ['Snow grains', 'snow'],
        80 => ['Slight showers', 'rain'],
        81 => ['Showers', 'rain'],
        82 => ['Violent showers', 'storm'],
        85 => ['Snow showers', 'snow'],
        86 => ['Heavy snow showers', 'snow'],
        95 => ['Thunderstorm', 'storm'],
        96 => ['Thunderstorm with hail', 'storm'],
        99 => ['Thunderstorm with heavy hail', 'storm'],
    ];

    public function current(float $latitude, float $longitude): array
    {
        $key = sprintf('weather:%0.1f:%0.1f', $latitude, $longitude);

        return Cache::remember($key, (int) config('services.open_meteo.weather_ttl', 600), function () use ($latitude, $longitude) {
            try {
                $response = Http::timeout((int) config('services.open_meteo.timeout', 4))
                    ->retry(1, 200)
                    ->acceptJson()
                    ->get(config('services.open_meteo.forecast_url'), [
                        'latitude' => $latitude,
                        'longitude' => $longitude,
                        'current' => 'temperature_2m,relative_humidity_2m,wind_speed_10m,precipitation,weather_code',
                        'wind_speed_unit' => 'kmh',
                        'timezone' => 'UTC',
                    ]);

                if (! $response->successful()) {
                    return $this->unavailable('Weather provider returned HTTP ' . $response->status() . '.');
                }

                $payload = $response->json();
                $current = $payload['current'] ?? null;

                if (! is_array($current) || ! array_key_exists('temperature_2m', $current)) {
                    return $this->unavailable('Weather provider returned an empty payload.');
                }

                $code = (int) ($current['weather_code'] ?? 0);
                [$condition, $icon] = self::CONDITIONS[$code] ?? ['Unknown conditions', 'cloud'];

                return [
                    'available' => true,
                    'latitude' => $latitude,
                    'longitude' => $longitude,
                    'temperature_c' => round((float) $current['temperature_2m'], 1),
                    'humidity' => isset($current['relative_humidity_2m']) ? (int) $current['relative_humidity_2m'] : null,
                    'wind_kmh' => isset($current['wind_speed_10m']) ? round((float) $current['wind_speed_10m'], 1) : null,
                    'precipitation_mm' => isset($current['precipitation']) ? round((float) $current['precipitation'], 1) : null,
                    'code' => $code,
                    'condition' => $condition,
                    'icon' => $icon,
                    'observed_at' => $current['time'] ?? null,
                    'provider' => 'Open-Meteo',
                ];
            } catch (Throwable $e) {
                return $this->unavailable('Weather service unreachable: ' . $e->getMessage());
            }
        });
    }

    public function geocode(string $query, int $count = 5): array
    {
        $query = trim($query);

        if ($query === '') {
            return ['available' => false, 'results' => [], 'reason' => 'Provide a place name to search.'];
        }

        return Cache::remember('geocode:' . md5(mb_strtolower($query)) . ':' . $count, 3600, function () use ($query, $count) {
            try {
                $response = Http::timeout((int) config('services.open_meteo.timeout', 4))
                    ->retry(1, 200)
                    ->acceptJson()
                    ->get(config('services.open_meteo.geocode_url'), [
                        'name' => $query,
                        'count' => $count,
                        'language' => 'en',
                        'format' => 'json',
                    ]);

                if (! $response->successful()) {
                    return ['available' => false, 'results' => [], 'reason' => 'Geocoding provider returned HTTP ' . $response->status() . '.'];
                }

                $rows = $response->json('results') ?? [];

                $results = collect($rows)->map(fn ($row) => [
                    'name' => $row['name'] ?? null,
                    'country' => $row['country'] ?? null,
                    'region' => $row['admin1'] ?? null,
                    'latitude' => isset($row['latitude']) ? round((float) $row['latitude'], 6) : null,
                    'longitude' => isset($row['longitude']) ? round((float) $row['longitude'], 6) : null,
                    'timezone' => $row['timezone'] ?? null,
                ])->filter(fn ($row) => $row['latitude'] !== null)->values()->all();

                return [
                    'available' => true,
                    'results' => $results,
                    'reason' => count($results) === 0 ? 'No locations matched that query.' : null,
                ];
            } catch (Throwable $e) {
                return ['available' => false, 'results' => [], 'reason' => 'Geocoding service unreachable: ' . $e->getMessage()];
            }
        });
    }

    private function unavailable(string $reason): array
    {
        return [
            'available' => false,
            'reason' => $reason,
            'provider' => 'Open-Meteo',
        ];
    }
}
