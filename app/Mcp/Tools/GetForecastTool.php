<?php

namespace App\Mcp\Tools;

use App\Services\Weather\OpenMeteoWeatherClient;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('getForecast')]
#[Title('Get Forecast')]
#[Description('Get a short multi-day forecast summary for a city using Open-Meteo (no API key).')]
#[IsReadOnly]
#[IsIdempotent]
#[IsOpenWorld]
final class GetForecastTool extends Tool
{
    public function handle(Request $request, OpenMeteoWeatherClient $weather): Response|ResponseFactory
    {
        $validated = $request->validate([
            'city' => ['required', 'string', 'max:120'],
            'days' => ['nullable', 'integer', 'min:1', 'max:10'],
            'units' => ['nullable', 'string', 'in:celsius,fahrenheit'],
        ], [
            'city.required' => 'You must provide a city name, e.g. "London" or "New York City".',
            'days.integer' => 'Days must be a whole number between 1 and 10.',
            'units.in' => 'Units must be either "celsius" or "fahrenheit".',
        ]);

        $city = $validated['city'];
        $days = $validated['days'] ?? 5;
        $units = $validated['units'] ?? 'celsius';

        try {
            $data = $weather->forecast($city, $days, $units);
        } catch (\Throwable $e) {
            return Response::error($e->getMessage());
        }

        $unit = $data['units']['temperature'];

        $lines = array_map(function (array $day) use ($unit): string {
            $max = $day['temperature_max'];
            $min = $day['temperature_min'];
            $precip = $day['precipitation_sum'];

            $temp = ($min === null || $max === null)
                ? 'temp n/a'
                : "{$min}{$unit}–{$max}{$unit}";

            $rain = $precip === null ? 'precip n/a' : "{$precip}mm precip";

            return "- {$day['date']}: {$temp}, {$rain}";
        }, $data['daily']);

        $summary = "Forecast for {$data['city']} ({$days} days):\n".implode("\n", $lines);

        return Response::make(
            Response::text($summary)
        )->withStructuredContent($data)->withMeta([
            'source' => 'open-meteo',
            'cached' => true,
        ]);
    }

    /**
     * @return array<string, \Illuminate\JsonSchema\Types\Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'city' => $schema->string()
                ->description('The city name (e.g. "London").')
                ->required(),
            'days' => $schema->integer()
                ->min(1)
                ->max(10)
                ->description('Number of days to include (1–10).')
                ->default(5),
            'units' => $schema->string()
                ->enum(['celsius', 'fahrenheit'])
                ->description('Temperature units.')
                ->default('celsius'),
        ];
    }

    /**
     * @return array<string, \Illuminate\JsonSchema\Types\Type>
     */
    public function outputSchema(JsonSchema $schema): array
    {
        return [
            'city' => $schema->string()->required(),
            'country' => $schema->string()->nullable(),
            'latitude' => $schema->number()->required(),
            'longitude' => $schema->number()->required(),
            'timezone' => $schema->string()->required(),
            'daily' => $schema->array()
                ->items($schema->object([
                    'date' => $schema->string()->required(),
                    'temperature_max' => $schema->number()->nullable(),
                    'temperature_min' => $schema->number()->nullable(),
                    'precipitation_sum' => $schema->number()->nullable(),
                ]))
                ->required(),
            'units' => $schema->object([
                'temperature' => $schema->string()->required(),
                'precipitation' => $schema->string()->required(),
            ])->required(),
        ];
    }
}

