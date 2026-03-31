<?php

namespace App\Mcp\Resources;

use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\MimeType;
use Laravel\Mcp\Server\Attributes\Uri;
use Laravel\Mcp\Server\Resource;

#[Uri('weather://resources/usage')]
#[MimeType('text/markdown')]
#[Description('Usage guidance, examples, and output shapes for the Weather Server tools.')]
final class WeatherUsageResource extends Resource
{
    public function handle(Request $request): Response
    {
        $text = <<<'MD'
## Weather Server (demo)

This server uses [Open‑Meteo](https://open-meteo.com/) for geocoding + forecasts (no API key).

### Tools

#### `getWeather`

- **Purpose**: Current conditions for a city.
- **Inputs**:
  - `city` (string, required)
  - `units` (`celsius` | `fahrenheit`, default `celsius`)
- **Output**:
  - Text summary (human-friendly)
  - Structured content with `city`, `latitude`, `longitude`, `timezone`, and a `current` object

Example call:

```json
{ "city": "London", "units": "celsius" }
```

#### `getForecast`

- **Purpose**: Simple multi-day daily forecast for a city.
- **Inputs**:
  - `city` (string, required)
  - `days` (int 1–10, default 5)
  - `units` (`celsius` | `fahrenheit`, default `celsius`)

Example call:

```json
{ "city": "Nairobi", "days": 5 }
```

### Notes

- Results are cached briefly to keep the demo fast.
- If Open‑Meteo is unreachable or the city can’t be found, tools return an MCP error response.
MD;

        return Response::text($text);
    }
}

