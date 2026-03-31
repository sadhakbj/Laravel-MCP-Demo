<?php

namespace App\Services\Weather;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

final class OpenMeteoWeatherClient
{
    private const GEOCODING_API_URL = 'https://geocoding-api.open-meteo.com/v1/search';
    /**
     * @return array{
     *   city: string,
     *   country: string|null,
     *   latitude: float,
     *   longitude: float,
     *   timezone: string,
     *   current: array{
     *     temperature: float|null,
     *     apparent_temperature: float|null,
     *     relative_humidity: int|null,
     *     wind_speed: float|null,
     *     precipitation: float|null,
     *     weather_code: int|null,
     *     conditions: string|null,
     *     observed_at: string|null
     *   },
     *   units: array{
     *     temperature: string,
     *     wind_speed: string,
     *     precipitation: string
     *   }
     * }
     */
    public function current(string $city, string $units = 'celsius'): array
    {
        $place = $this->geocode($city);

        $temperatureUnit = $units === 'fahrenheit' ? 'fahrenheit' : 'celsius';
        $windSpeedUnit = $units === 'imperial' ? 'mph' : 'kmh';

        $cacheKey = sprintf(
            'weather:open-meteo:current:%s:%s:%s:%s',
            strtolower(trim($city)),
            $place['latitude'],
            $place['longitude'],
            $temperatureUnit
        );

        return Cache::remember($cacheKey, now()->addMinutes(10), function () use ($place, $temperatureUnit, $windSpeedUnit): array {
            $response = Http::retry(2, 200)
                ->timeout(8)
                ->get('https://api.open-meteo.com/v1/forecast', [
                    'latitude' => $place['latitude'],
                    'longitude' => $place['longitude'],
                    'timezone' => 'auto',
                    'temperature_unit' => $temperatureUnit,
                    'wind_speed_unit' => $windSpeedUnit,
                    'precipitation_unit' => 'mm',
                    'current' => [
                        'temperature_2m',
                        'apparent_temperature',
                        'relative_humidity_2m',
                        'precipitation',
                        'weather_code',
                        'wind_speed_10m',
                    ],
                ])
                ->throw();

            /** @var array<string, mixed> $json */
            $json = $response->json();

            /** @var array<string, mixed>|null $current */
            $current = is_array($json['current'] ?? null) ? $json['current'] : null;

            $code = is_int($current['weather_code'] ?? null) ? $current['weather_code'] : null;

            return [
                'city' => $place['city'],
                'country' => $place['country'],
                'latitude' => $place['latitude'],
                'longitude' => $place['longitude'],
                'timezone' => is_string($json['timezone'] ?? null) ? $json['timezone'] : $place['timezone'],
                'current' => [
                    'temperature' => is_numeric($current['temperature_2m'] ?? null) ? (float) $current['temperature_2m'] : null,
                    'apparent_temperature' => is_numeric($current['apparent_temperature'] ?? null) ? (float) $current['apparent_temperature'] : null,
                    'relative_humidity' => is_numeric($current['relative_humidity_2m'] ?? null) ? (int) $current['relative_humidity_2m'] : null,
                    'wind_speed' => is_numeric($current['wind_speed_10m'] ?? null) ? (float) $current['wind_speed_10m'] : null,
                    'precipitation' => is_numeric($current['precipitation'] ?? null) ? (float) $current['precipitation'] : null,
                    'weather_code' => $code,
                    'conditions' => $code === null ? null : WeatherCode::describe($code),
                    'observed_at' => is_string($current['time'] ?? null) ? $current['time'] : null,
                ],
                'units' => [
                    'temperature' => $temperatureUnit === 'fahrenheit' ? '°F' : '°C',
                    'wind_speed' => $windSpeedUnit === 'mph' ? 'mph' : 'km/h',
                    'precipitation' => 'mm',
                ],
            ];
        });
    }

    /**
     * @return array{
     *   city: string,
     *   country: string|null,
     *   latitude: float,
     *   longitude: float,
     *   timezone: string,
     *   daily: array<int, array{date: string, temperature_max: float|null, temperature_min: float|null, precipitation_sum: float|null}>,
     *   units: array{temperature: string, precipitation: string}
     * }
     */
    public function forecast(string $city, int $days = 5, string $units = 'celsius'): array
    {
        $days = max(1, min(10, $days));
        $place = $this->geocode($city);

        $temperatureUnit = $units === 'fahrenheit' ? 'fahrenheit' : 'celsius';

        $cacheKey = sprintf(
            'weather:open-meteo:forecast:%s:%s:%s:%s:%d',
            strtolower(trim($city)),
            $place['latitude'],
            $place['longitude'],
            $temperatureUnit,
            $days
        );

        return Cache::remember($cacheKey, now()->addMinutes(30), function () use ($place, $temperatureUnit, $days): array {
            $response = Http::retry(2, 200)
                ->timeout(8)
                ->get('https://api.open-meteo.com/v1/forecast', [
                    'latitude' => $place['latitude'],
                    'longitude' => $place['longitude'],
                    'timezone' => 'auto',
                    'temperature_unit' => $temperatureUnit,
                    'precipitation_unit' => 'mm',
                    'daily' => [
                        'temperature_2m_max',
                        'temperature_2m_min',
                        'precipitation_sum',
                    ],
                ])
                ->throw();

            /** @var array<string, mixed> $json */
            $json = $response->json();

            /** @var array<string, mixed>|null $daily */
            $daily = is_array($json['daily'] ?? null) ? $json['daily'] : null;

            /** @var array<int, string> $dates */
            $dates = is_array($daily['time'] ?? null) ? $daily['time'] : [];
            /** @var array<int, mixed> $maxes */
            $maxes = is_array($daily['temperature_2m_max'] ?? null) ? $daily['temperature_2m_max'] : [];
            /** @var array<int, mixed> $mins */
            $mins = is_array($daily['temperature_2m_min'] ?? null) ? $daily['temperature_2m_min'] : [];
            /** @var array<int, mixed> $precips */
            $precips = is_array($daily['precipitation_sum'] ?? null) ? $daily['precipitation_sum'] : [];

            $items = [];

            for ($i = 0; $i < min(count($dates), $days); $i++) {
                $items[] = [
                    'date' => (string) $dates[$i],
                    'temperature_max' => is_numeric($maxes[$i] ?? null) ? (float) $maxes[$i] : null,
                    'temperature_min' => is_numeric($mins[$i] ?? null) ? (float) $mins[$i] : null,
                    'precipitation_sum' => is_numeric($precips[$i] ?? null) ? (float) $precips[$i] : null,
                ];
            }

            return [
                'city' => $place['city'],
                'country' => $place['country'],
                'latitude' => $place['latitude'],
                'longitude' => $place['longitude'],
                'timezone' => is_string($json['timezone'] ?? null) ? $json['timezone'] : $place['timezone'],
                'daily' => $items,
                'units' => [
                    'temperature' => $temperatureUnit === 'fahrenheit' ? '°F' : '°C',
                    'precipitation' => 'mm',
                ],
            ];
        });
    }

    /**
     * @return array{city: string, country: string|null, latitude: float, longitude: float, timezone: string}
     */
    private function geocode(string $city): array
    {
        $normalized = trim($city);

        if ($normalized === '') {
            throw new \InvalidArgumentException('City must not be empty.');
        }

        $cacheKey = sprintf('weather:open-meteo:geocode:%s', strtolower($normalized));

        return Cache::remember($cacheKey, now()->addDays(7), function () use ($normalized): array {
            try {
                $response = Http::retry(2, 200)
                    ->timeout(8)
                    ->get(self::GEOCODING_API_URL, [
                        'name' => $normalized,
                        'count' => 1,
                        'language' => 'en',
                        'format' => 'json',
                    ])
                    ->throw();
            } catch (ConnectionException | RequestException $e) {
                throw new \RuntimeException('Unable to reach Open-Meteo geocoding service.', previous: $e);
            }

            /** @var array<string, mixed> $json */
            $json = $response->json();
            /** @var array<int, mixed> $results */
            $results = is_array($json['results'] ?? null) ? $json['results'] : [];

            if ($results === []) {
                throw new \RuntimeException("No geocoding results found for city: {$normalized}.");
            }

            /** @var array<string, mixed> $first */
            $first = is_array($results[0]) ? $results[0] : [];

            $latitude = is_numeric($first['latitude'] ?? null) ? (float) $first['latitude'] : null;
            $longitude = is_numeric($first['longitude'] ?? null) ? (float) $first['longitude'] : null;

            if ($latitude === null || $longitude === null) {
                throw new \RuntimeException("Invalid geocoding result for city: {$normalized}.");
            }

            return [
                'city' => is_string($first['name'] ?? null) ? $first['name'] : $normalized,
                'country' => is_string($first['country'] ?? null) ? $first['country'] : null,
                'latitude' => $latitude,
                'longitude' => $longitude,
                'timezone' => is_string($first['timezone'] ?? null) ? $first['timezone'] : 'auto',
            ];
        });
    }
}

