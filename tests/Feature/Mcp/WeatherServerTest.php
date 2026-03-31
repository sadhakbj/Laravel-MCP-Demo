<?php

namespace Tests\Feature\Mcp;

use App\Mcp\Servers\WeatherServer;
use App\Mcp\Tools\GetWeatherTool;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class WeatherServerTest extends TestCase
{
    #[Test]
    public function it_can_get_weather_for_a_city(): void
    {
        Http::fake([
            'https://geocoding-api.open-meteo.com/v1/search*' => Http::response([
                'results' => [
                    [
                        'name' => 'London',
                        'country' => 'United Kingdom',
                        'latitude' => 51.5072,
                        'longitude' => -0.1276,
                        'timezone' => 'Europe/London',
                    ],
                ],
            ], 200),
            'https://api.open-meteo.com/v1/forecast*' => Http::response([
                'timezone' => 'Europe/London',
                'current' => [
                    'time' => '2026-03-19T12:00',
                    'temperature_2m' => 12.3,
                    'apparent_temperature' => 10.9,
                    'relative_humidity_2m' => 65,
                    'precipitation' => 0.0,
                    'weather_code' => 2,
                    'wind_speed_10m' => 14.8,
                ],
            ], 200),
        ]);

        $response = WeatherServer::tool(GetWeatherTool::class, [
            'city' => 'London',
            'units' => 'celsius',
        ]);

        $response
            ->assertOk()
            ->assertName('getWeather')
            ->assertSee('London');
    }
}

