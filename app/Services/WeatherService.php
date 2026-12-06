<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WeatherService
{
    /**
     * Fetch destination weather conditions via Laravel HTTP Client.
     * Note: Informational visibility only — never used as delay prediction proof.
     *
     * @return array{
     *     available: bool,
     *     source: string,
     *     condition: string,
     *     temp: string,
     *     description: string,
     *     wind_speed?: float|string
     * }
     */
    public function getWeather(?float $lat, ?float $lon): array
    {
        if ($lat === null || $lon === null) {
            return [
                'available' => false,
                'source' => 'None',
                'condition' => 'Coordinates Missing',
                'temp' => '-',
                'description' => 'Koordinat lokasi tujuan belum tersedia.',
            ];
        }

        $apiKey = config('services.weather.key');

        if (! empty($apiKey)) {
            $openWeather = $this->fetchFromOpenWeather($lat, $lon, $apiKey);
            if ($openWeather !== null) {
                return $openWeather;
            }
        }

        $openMeteo = $this->fetchFromOpenMeteo($lat, $lon);
        if ($openMeteo !== null) {
            return $openMeteo;
        }

        return [
            'available' => false,
            'source' => 'Fallback',
            'condition' => 'Service Unavailable',
            'temp' => '-',
            'description' => 'Layanan cuaca eksternal tidak dapat dihubungi saat ini.',
        ];
    }

    private function fetchFromOpenWeather(float $lat, float $lon, string $apiKey): ?array
    {
        try {
            $response = Http::timeout(5)->get(config('services.weather.openweather_url'), [
                'lat' => $lat,
                'lon' => $lon,
                'appid' => $apiKey,
                'units' => 'metric',
            ]);

            if ($response->successful()) {
                $data = $response->json();
                if (! empty($data['weather'][0]) && isset($data['main']['temp'])) {
                    return [
                        'available' => true,
                        'source' => 'OpenWeatherMap',
                        'condition' => (string) ($data['weather'][0]['main'] ?? 'Unknown'),
                        'temp' => round((float) $data['main']['temp'], 1).'°C',
                        'description' => ucfirst((string) ($data['weather'][0]['description'] ?? '')),
                        'wind_speed' => isset($data['wind']['speed']) ? round((float) $data['wind']['speed'] * 3.6, 1) : null,
                    ];
                }
            }
        } catch (\Throwable $e) {
            Log::warning('OpenWeatherMap API error: '.$e->getMessage());
        }

        return null;
    }

    private function fetchFromOpenMeteo(float $lat, float $lon): ?array
    {
        try {
            $response = Http::timeout(5)->get(config('services.weather.openmeteo_url'), [
                'latitude' => $lat,
                'longitude' => $lon,
                'current_weather' => 'true',
            ]);

            if ($response->successful()) {
                $data = $response->json();
                $current = $data['current_weather'] ?? null;
                if (is_array($current) && isset($current['temperature'])) {
                    $code = (int) ($current['weathercode'] ?? 0);

                    return [
                        'available' => true,
                        'source' => 'Open-Meteo',
                        'condition' => $this->mapWmoCode($code),
                        'temp' => round((float) $current['temperature'], 1).'°C',
                        'description' => $this->mapWmoCode($code).' (Open-Meteo Live)',
                        'wind_speed' => $current['windspeed'] ?? null,
                    ];
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Open-Meteo API error: '.$e->getMessage());
        }

        return null;
    }

    private function mapWmoCode(int $code): string
    {
        return match (true) {
            $code === 0 => 'Clear Sky',
            in_array($code, [1, 2, 3], true) => 'Partly Cloudy',
            in_array($code, [45, 48], true) => 'Foggy',
            in_array($code, [51, 53, 55, 61, 63, 65, 80, 81, 82], true) => 'Rain',
            in_array($code, [71, 73, 75, 77, 85, 86], true) => 'Snow',
            in_array($code, [95, 96, 99], true) => 'Thunderstorm',
            default => 'Variable',
        };
    }
}
