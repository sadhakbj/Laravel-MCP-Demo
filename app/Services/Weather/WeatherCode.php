<?php

namespace App\Services\Weather;

final class WeatherCode
{
    public static function describe(int $code): string
    {
        return match (true) {
            $code === 0 => 'Clear sky',
            $code === 1 => 'Mainly clear',
            $code === 2 => 'Partly cloudy',
            $code === 3 => 'Overcast',

            in_array($code, [45, 48], true) => 'Fog',

            in_array($code, [51, 53, 55], true) => 'Drizzle',
            in_array($code, [56, 57], true) => 'Freezing drizzle',

            in_array($code, [61, 63, 65], true) => 'Rain',
            in_array($code, [66, 67], true) => 'Freezing rain',

            in_array($code, [71, 73, 75], true) => 'Snow fall',
            $code === 77 => 'Snow grains',

            in_array($code, [80, 81, 82], true) => 'Rain showers',
            in_array($code, [85, 86], true) => 'Snow showers',

            $code === 95 => 'Thunderstorm',
            in_array($code, [96, 99], true) => 'Thunderstorm with hail',

            default => 'Unknown conditions',
        };
    }
}

