<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GeocodingService
{
    /**
     * Geocode a port/city/country into latitude & longitude using OpenStreetMap Nominatim.
     *
     * @return array{latitude: float, longitude: float, display_name: string}|null
     */
    public function geocode(string $query): ?array
    {
        $trimmed = trim($query);
        if ($trimmed === '') {
            return null;
        }

        try {
            $response = Http::timeout(5)
                ->withHeaders([
                    'User-Agent' => 'CargoTrace-Logistics-Platform/1.0',
                    'Accept' => 'application/json',
                ])
                ->get(config('services.geocoding.url'), [
                    'q' => $trimmed,
                    'format' => 'json',
                    'limit' => 1,
                ]);

            if ($response->successful()) {
                $results = $response->json();
                if (is_array($results) && ! empty($results[0]['lat']) && ! empty($results[0]['lon'])) {
                    return [
                        'latitude' => round((float) $results[0]['lat'], 7),
                        'longitude' => round((float) $results[0]['lon'], 7),
                        'display_name' => (string) ($results[0]['display_name'] ?? $trimmed),
                    ];
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Geocoding API error: '.$e->getMessage());
        }

        return null;
    }
}
