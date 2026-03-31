# Laravel MCP Weather Demo

A demonstration application showcasing [Laravel MCP](https://github.com/laravel/mcp) - a package that enables AI clients to interact with Laravel applications through the [Model Context Protocol](https://modelcontextprotocol.io/).

This demo implements a fully-functional **Weather Server** that provides real-time weather data using the [Open-Meteo API](https://open-meteo.com/) (no API key required).

## Features

- **Tools**: Execute weather-related actions
  - `getWeather` - Get current weather conditions for any city
  - `getForecast` - Get multi-day weather forecasts

- **Prompts**: Reusable prompt templates
  - `describe-weather` - Generate weather descriptions in custom tones

- **Resources**: Documentation and guidance
  - `weather://resources/usage` - Usage documentation for the weather tools

## Prerequisites

- PHP 8.3 or higher
- Composer
- Node.js & npm (for frontend assets)
- SQLite (default) or any database supported by Laravel

## Installation

### 1. Clone the Repository

```bash
git clone https://github.com/your-username/laravel-mcp.git
cd laravel-mcp
```

### 2. Install Dependencies

```bash
composer install
npm install
```

### 3. Environment Setup

```bash
cp .env.example .env
php artisan key:generate
```

### 4. Database Setup

The application uses SQLite by default. Create the database and run migrations:

```bash
touch database/database.sqlite
php artisan migrate
```

### 5. Build Frontend Assets

```bash
npm run build
```

## Running the Application

### Development Mode

Start the development server with all services:

```bash
composer run dev
```

This concurrently runs:
- Laravel development server
- Queue worker
- Log tailing (Pail)
- Vite development server

### Access the Application

The application runs at `http://localhost:8000`

## MCP Server Configuration

The Weather MCP server is registered in `routes/ai.php`:

```php
use App\Mcp\Servers\WeatherServer;
use Laravel\Mcp\Facades\Mcp;

// Web server (HTTP-accessible)
Mcp::web('/mcp/weather', WeatherServer::class);

// Local server (Artisan command)
Mcp::local('weather', WeatherServer::class);
```

## Using the MCP Server

### Via MCP Inspector

Laravel MCP includes an interactive inspector tool for testing your servers:

```bash
php artisan mcp:inspector weather
```

This opens an interactive session where you can:
- List available tools, prompts, and resources
- Test tool invocations with sample arguments
- View tool schemas and responses

### Via cURL

Test the HTTP endpoint directly with cURL:

```bash
curl --location --request POST '127.0.0.1:8000/mcp/weather' \
--header 'Accept: application/json' \
--header 'Content-Type: application/json' \
--data-raw '{
  "jsonrpc": "2.0",
  "id": 2,
  "method": "tools/call",
  "params": {
    "name": "getWeather",
    "arguments": {
      "city": "Tokyo",
      "units": "celsius"
    }
  }
}'
```

### Via Postman

1. Create a new POST request to `http://127.0.0.1:8000/mcp/weather`
2. Set headers:
   - `Accept: application/json`
   - `Content-Type: application/json`
3. Set body to raw JSON:
```json
{
  "jsonrpc": "2.0",
  "id": 2,
  "method": "tools/call",
  "params": {
    "name": "getWeather",
    "arguments": {
      "city": "Tokyo",
      "units": "celsius"
    }
  }
}
```

### IDE Integration (VS Code, Cursor, etc.)

Add the MCP server to your IDE's MCP settings. For VS Code, create or edit `mcp.json` in your workspace or global configuration:

```json
{
  "mcp": {
    "servers": {
      "laravel-mcp-weather-local": {
        "type": "stdio",
        "command": "php",
        "args": ["/path/to/laravel-mcp/artisan", "mcp:start", "weather"]
      },
      "laravel-mcp-weather-http": {
        "type": "http",
        "url": "http://127.0.0.1:8000/mcp/weather"
      }
    }
  }
}
```

**Configuration Options:**

| Server | Type | Use Case |
|--------|------|----------|
| `laravel-mcp-weather-local` | stdio | Run locally via Artisan command (no HTTP server needed) |
| `laravel-mcp-weather-http` | http | Connect to running Laravel development server |

**Setup Steps:**

1. **For local (stdio) server:**
   - Ensure `php` is in your PATH or use the full path (e.g., `/opt/homebrew/bin/php`)
   - Update the `args` path to point to your project's `artisan` file

2. **For HTTP server:**
   - Start your Laravel dev server: `php artisan serve`
   - The MCP endpoint will be available at `http://127.0.0.1:8000/mcp/weather`

3. **Restart your IDE** after updating MCP settings

### Example Tool Calls

#### Get Current Weather

```json
{
  "tool": "getWeather",
  "arguments": {
    "city": "London",
    "units": "celsius"
  }
}
```

**Response:**
```
Weather in London: Partly cloudy, 12.3°C.
```

#### Get Weather Forecast

```json
{
  "tool": "getForecast",
  "arguments": {
    "city": "New York",
    "days": 5,
    "units": "fahrenheit"
  }
}
```

**Response:**
```
Forecast for New York (5 days):
- 2026-03-23: 45°F–58°F, 2.5mm precip
- 2026-03-24: 42°F–55°F, 0mm precip
- 2026-03-25: 48°F–62°F, 5mm precip
...
```

### Using Prompts

The `describe-weather` prompt generates reusable prompt templates:

```json
{
  "prompt": "describe-weather",
  "arguments": {
    "tone": "casual",
    "city": "Paris"
  }
}
```

**Response:**
```
Assistant: You are a helpful weather assistant. Use a casual tone. If you need data, call the getWeather tool.
User: Describe the current weather in Paris.
```

### Accessing Resources

Resources provide documentation accessible via MCP clients:

```
weather://resources/usage
```

Returns markdown documentation about tool usage, input schemas, and examples.

## Project Structure

```
laravel-mcp/
├── app/
│   ├── Mcp/
│   │   ├── Servers/
│   │   │   └── WeatherServer.php      # Main MCP server definition
│   │   ├── Tools/
│   │   │   ├── GetWeatherTool.php     # Current weather tool
│   │   │   └── GetForecastTool.php    # Forecast tool
│   │   ├── Prompts/
│   │   │   └── DescribeWeatherPrompt.php  # Weather description prompt
│   │   └── Resources/
│   │       └── WeatherUsageResource.php   # Usage documentation
│   └── Services/Weather/
│       ├── OpenMeteoWeatherClient.php  # Open-Meteo API client
│       └── WeatherCode.php             # Weather code descriptions
├── routes/
│   └── ai.php                          # MCP server routes
├── tests/
│   └── Feature/Mcp/
│       └── WeatherServerTest.php       # Feature tests
└── storage/app/                        # Output directory for saved forecasts
```

## Key Concepts

### MCP Server

A server is the central communication point that exposes MCP capabilities. Define it using attributes:

```php
#[Name('Weather Server')]
#[Version('1.0.0')]
#[Instructions('This server provides weather information.')]
class WeatherServer extends Server
{
    protected array $tools = [GetWeatherTool::class];
    protected array $resources = [WeatherUsageResource::class];
    protected array $prompts = [DescribeWeatherPrompt::class];
}
```

### Tools

Tools enable AI clients to execute actions. Each tool defines:
- **Schema**: Input validation using JSON Schema
- **Output Schema**: Response structure
- **Handle Method**: Business logic

```php
#[Description('Get current weather for a city.')]
#[IsReadOnly]
#[IsIdempotent]
class GetWeatherTool extends Tool
{
    public function handle(Request $request): Response
    {
        // Tool logic...
        return Response::text('Weather data...');
    }
    
    public function schema(JsonSchema $schema): array
    {
        return [
            'city' => $schema->string()->required(),
        ];
    }
}
```

### Prompts

Prompts provide reusable prompt templates with arguments:

```php
class DescribeWeatherPrompt extends Prompt
{
    public function arguments(): array
    {
        return [
            new Argument('tone', 'The tone to use.', required: true),
        ];
    }
    
    public function handle(Request $request): array
    {
        return [
            Response::text('You are a helpful assistant...')->asAssistant(),
            Response::text('Describe the weather...'),
        ];
    }
}
```

### Resources

Resources provide static or dynamic content accessible via URI:

```php
#[Uri('weather://resources/usage')]
#[MimeType('text/markdown')]
class WeatherUsageResource extends Resource
{
    public function handle(Request $request): Response
    {
        return Response::text('## Usage Documentation...');
    }
}
```

## Testing

Run the test suite:

```bash
php artisan test
```

Run specific MCP tests:

```bash
php artisan test --filter=WeatherServerTest
```

## API Reference

### Weather Tools

#### `getWeather`

Fetches current weather conditions.

**Arguments:**
| Name | Type | Required | Default | Description |
|------|------|----------|---------|-------------|
| `city` | string | Yes | - | City name (e.g., "London") |
| `units` | enum | No | `celsius` | `celsius` or `fahrenheit` |

**Output Schema:**
```json
{
  "city": "London",
  "country": "United Kingdom",
  "latitude": 51.5072,
  "longitude": -0.1276,
  "timezone": "Europe/London",
  "current": {
    "temperature": 12.3,
    "conditions": "Partly cloudy",
    "humidity": 65,
    "wind_speed": 14.8
  }
}
```

#### `getForecast`

Fetches multi-day weather forecast.

**Arguments:**
| Name | Type | Required | Default | Description |
|------|------|----------|---------|-------------|
| `city` | string | Yes | - | City name |
| `days` | integer | No | `5` | Days (1–10) |
| `units` | enum | No | `celsius` | `celsius` or `fahrenheit` |

## Weather Data Source

This demo uses [Open-Meteo](https://open-meteo.com/) - a free, open-source weather API that requires no authentication:

- **Geocoding**: `https://geocoding-api.open-meteo.com/v1/search`
- **Weather**: `https://api.open-meteo.com/v1/forecast`

Data is cached to improve performance:
- Current weather: 10 minutes
- Forecasts: 30 minutes
- Geocoding: 7 days

## Troubleshooting

### Vite Manifest Errors

If you see `Illuminate\Foundation\ViteException: Unable to locate file in Vite manifest`:

```bash
npm run build
```

### Database Connection Issues

Ensure SQLite database exists:

```bash
touch database/database.sqlite
php artisan migrate
```

### API Connection Errors

If Open-Meteo is unreachable, tools will return error responses. Check your internet connection and try again.

## Learn More

- [Laravel MCP Documentation](https://github.com/laravel/mcp)
- [Model Context Protocol Specification](https://modelcontextprotocol.io/)
- [Open-Meteo API Documentation](https://open-meteo.com/en/docs)
- [Laravel Documentation](https://laravel.com/docs)

## License

This project is open-source and available under the [MIT License](LICENSE).
