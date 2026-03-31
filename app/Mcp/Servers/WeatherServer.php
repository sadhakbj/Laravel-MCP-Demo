<?php

namespace App\Mcp\Servers;

use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

#[Name('Weather Server')]
#[Version('1.0.0')]
#[Instructions(<<<'TXT'
This server provides demo-friendly weather data using Open-Meteo (no API key required).

Use tools:
- getWeather: current conditions for a city (optionally choose units).
- getForecast: a short multi-day summary for a city.

Use resources:
- weather://resources/usage: guidance + examples for the tools and outputs.
TXT)]
class WeatherServer extends Server
{
    protected array $tools = [
        \App\Mcp\Tools\GetWeatherTool::class,
        \App\Mcp\Tools\GetForecastTool::class,
    ];

    protected array $resources = [
        \App\Mcp\Resources\WeatherUsageResource::class,
    ];

    protected array $prompts = [
        \App\Mcp\Prompts\DescribeWeatherPrompt::class,
    ];
}
