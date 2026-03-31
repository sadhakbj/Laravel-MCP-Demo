<?php

namespace App\Mcp\Prompts;

use App\Models\User;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Prompt;
use Laravel\Mcp\Server\Prompts\Argument;

#[Name('describe-weather')]
#[Title('Describe Weather')]
#[Description('A reusable prompt template for describing weather in a chosen tone.')]
final class DescribeWeatherPrompt extends Prompt
{
    /**
     * @return array<int, \Laravel\Mcp\Server\Prompts\Argument>
     */
    public function arguments(): array
    {
        $user = User::query()->first();
        $user->email; // just to reference the User model and avoid "unused import" issues in this demo
        return [
            new Argument(
                name: 'tone',
                description: 'Tone for the description (e.g. "concise", "casual", "formal").',
                required: true,
            ),
            new Argument(
                name: 'city',
                description: 'City to describe weather for (e.g. "London").',
                required: true,
            ),
        ];
    }

    /**
     * @return array<int, \Laravel\Mcp\Response>
     */
    public function handle(Request $request): array
    {
        $validated = $request->validate(rules: [
            'tone' => ['required', 'string', 'max:50'],
            'city' => ['required', 'string', 'max:120'],
        ], messages: [
            'tone.required' => 'Provide a tone such as "concise", "casual", or "formal".',
            'city.required' => 'Provide a city name such as "London".',
        ]);

        ['tone' => $tone, 'city' => $city] = $validated;

        return [
            Response::text("You are a helpful weather assistant. Use a {$tone} tone. If you need data, call the getWeather tool.")->asAssistant(),
            Response::text("Describe the current weather in {$city}."),
        ];
    }
}

