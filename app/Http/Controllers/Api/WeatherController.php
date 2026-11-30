<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\WeatherService;
use Illuminate\Http\Request;

class WeatherController extends Controller
{
    public function __construct(private WeatherService $weather)
    {
    }

    public function current(Request $request)
    {
        $data = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $weather = $this->weather->current((float) $data['lat'], (float) $data['lng']);

        return response()->json([
            'data' => $weather,
            'meta' => [
                'source' => 'Open-Meteo',
                'available' => $weather['available'] ?? false,
            ],
        ]);
    }

    public function geocode(Request $request)
    {
        $data = $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:80'],
            'count' => ['nullable', 'integer', 'min:1', 'max:10'],
        ]);

        $geocode = $this->weather->geocode($data['q'], (int) ($data['count'] ?? 5));

        return response()->json([
            'data' => $geocode['results'],
            'meta' => [
                'source' => 'Open-Meteo Geocoding',
                'query' => $data['q'],
                'available' => $geocode['available'],
                'reason' => $geocode['reason'],
            ],
        ]);
    }
}
