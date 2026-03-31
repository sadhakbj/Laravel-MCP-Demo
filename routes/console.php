<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('weather:forecast-json {city} {days=3} {--units=celsius} {--path=}', function () {
    /** @var string $city */
    $city = $this->argument('city');
    /** @var int|string $days */
    $days = $this->argument('days');
    /** @var string $units */
    $units = (string) $this->option('units');
    /** @var string|null $path */
    $path = $this->option('path') ?: null;

    $days = (int) $days;

    $data = app(\App\Services\Weather\OpenMeteoWeatherClient::class)->forecast(
        city: $city,
        days: $days,
        units: $units,
    );

    $path ??= sprintf(
        'mcp/weather/forecast_%s_%ddays_%s.json',
        str($city)->slug('_'),
        $days,
        $units
    );

    Storage::disk('local')->put(
        $path,
        json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
    );

    $this->info("Wrote forecast JSON to storage/app/{$path}");
})->purpose('Write a city forecast JSON file (Open-Meteo, no API key)');
