<?php

namespace Tests\Feature\Console;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class WeatherForecastJsonCommandTest extends TestCase
{
    #[Test]
    public function it_writes_a_forecast_json_file(): void
    {
        Storage::fake('local');

        Http::fake([
            'https://geocoding-api.open-meteo.com/v1/search*' => Http::response([
                'results' => [
                    [
                        'name' => 'Tokyo',
                        'country' => 'Japan',
                        'latitude' => 35.6895,
                        'longitude' => 139.6917,
                        'timezone' => 'Asia/Tokyo',
                    ],
                ],
            ], 200),
            'https://api.open-meteo.com/v1/forecast*' => Http::response([
                'timezone' => 'Asia/Tokyo',
                'daily' => [
                    'time' => ['2026-03-19', '2026-03-20', '2026-03-21'],
                    'temperature_2m_max' => [18.1, 17.4, 16.9],
                    'temperature_2m_min' => [9.2, 8.8, 7.9],
                    'precipitation_sum' => [0.0, 2.1, 0.4],
                ],
            ], 200),
        ]);

        $path = 'mcp/weather/tokyo_3days.json';

        $this->artisan('weather:forecast-json', [
            'city' => 'Tokyo',
            'days' => 3,
            '--units' => 'celsius',
            '--path' => $path,
        ])->assertExitCode(0);

        Storage::disk('local')->assertExists($path);

        $decoded = json_decode(Storage::disk('local')->get($path), true);

        $this->assertIsArray($decoded);
        $this->assertSame('Tokyo', $decoded['city']);
        $this->assertCount(3, $decoded['daily']);
    }
}

