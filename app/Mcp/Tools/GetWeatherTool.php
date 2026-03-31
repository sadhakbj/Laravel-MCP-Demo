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

#[Name('getWeather')]
#[Title('Get Weather')]
#[Description('Get current weather for a city using Open-Meteo (no API key). Returns structured data + a friendly text summary.')]
#[IsReadOnly]
#[IsIdempotent]
#[IsOpenWorld]
final class GetWeatherTool extends Tool
{
    /**
     * Handle the tool request.
     */
    public function handle(Request $request, OpenMeteoWeatherClient $weather): Response|ResponseFactory
    {
        $validated = $request->validate([
            'city' => ['required', 'string', 'max:120'],
            'units' => ['nullable', 'string', 'in:celsius,fahrenheit'],
        ], [
            'city.required' => 'You must provide a city name, e.g. "London" or "New York City".',
            'units.in' => 'Units must be either "celsius" or "fahrenheit".',
        ]);

        $city = $validated['city'];
        $units = $validated['units'] ?? 'celsius';

        try {
            $data = $weather->current($city, $units);
        } catch (\Throwable $e) {
            return Response::error($e->getMessage());
        }

        $temp = $data['current']['temperature'];
        $conditions = $data['current']['conditions'] ?? 'Unknown';
        $unitSymbol = $data['units']['temperature'];

        $summary = $temp === null
            ? "Weather in {$data['city']}: {$conditions}."
            : "Weather in {$data['city']}: {$conditions}, {$temp}{$unitSymbol}.";

        return Response::make(
            Response::text($summary)
        )->withStructuredContent($data)->withMeta([
            'source' => 'open-meteo',
            'cached' => true,
        ]);
    }

    /**
     * Get the tool's input schema.
     *
     * @return array<string, \Illuminate\JsonSchema\Types\Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'city' => $schema->string()
                ->description('The city name (e.g. "London" or "Nairobi").')
                ->required(),
            'units' => $schema->string()
                ->enum(['celsius', 'fahrenheit'])
                ->description('Temperature units.')
                ->default('celsius'),
        ];
    }

    /**
     * Get the tool's output schema.
     *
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
            'current' => $schema->object([
                'temperature' => $schema->number()->nullable(),
                'apparent_temperature' => $schema->number()->nullable(),
                'relative_humidity' => $schema->integer()->nullable(),
                'wind_speed' => $schema->number()->nullable(),
                'precipitation' => $schema->number()->nullable(),
                'weather_code' => $schema->integer()->nullable(),
                'conditions' => $schema->string()->nullable(),
                'observed_at' => $schema->string()->nullable(),
            ])->required(),
            'units' => $schema->object([
                'temperature' => $schema->string()->required(),
                'wind_speed' => $schema->string()->required(),
                'precipitation' => $schema->string()->required(),
            ])->required(),
        ];
    }
}

