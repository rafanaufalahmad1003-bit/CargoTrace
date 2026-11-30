<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LocationRequest;
use App\Models\Location;
use App\Services\AuditService;
use App\Support\Presenter;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;

class LocationController extends Controller
{
    public function index(Request $request)
    {
        $query = Location::query()->withCount('originShipments as departures_count')->orderBy('name');

        if ($search = $request->query('q')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('country', 'like', "%{$search}%");
            });
        }

        if ($region = $request->query('region')) {
            $query->where('region', strtoupper((string) $region));
        }

        if ($type = $request->query('type')) {
            $query->where('type', strtoupper((string) $type));
        }

        if ($request->has('active')) {
            $query->where('is_active', $request->boolean('active'));
        }

        $locations = $query->get()->map(function (Location $location) {
            return Presenter::location($location) + ['departures_count' => $location->departures_count];
        })->values();

        return response()->json(['data' => $locations]);
    }

    public function show(Location $location)
    {
        return response()->json(['data' => Presenter::location($location)]);
    }

    public function store(LocationRequest $request)
    {
        $location = Location::create($this->payload($request->validated()));
        app(AuditService::class)->log('location.created', 'location', $location->id, ['code' => $location->code], $request->user(), $request->ip());

        return response()->json([
            'message' => 'Location created.',
            'data' => Presenter::location($location),
        ], 201);
    }

    public function update(LocationRequest $request, Location $location)
    {
        $location->update($this->payload($request->validated()));
        app(AuditService::class)->log('location.updated', 'location', $location->id, ['code' => $location->code], $request->user(), $request->ip());

        return response()->json([
            'message' => 'Location updated.',
            'data' => Presenter::location($location->fresh()),
        ]);
    }

    public function destroy(Request $request, Location $location)
    {
        try {
            $location->delete();
        } catch (QueryException $e) {
            return response()->json([
                'message' => 'Location is referenced by shipments or tracking events and cannot be deleted. Deactivate it instead.',
            ], 409);
        }

        app(AuditService::class)->log('location.deleted', 'location', $location->id, ['code' => $location->code], $request->user(), $request->ip());

        return response()->json(['message' => 'Location deleted.']);
    }

    private function payload(array $data): array
    {
        return [
            'code' => strtoupper($data['code']),
            'name' => $data['name'],
            'country' => $data['country'],
            'region' => strtoupper($data['region']),
            'type' => $data['type'],
            'latitude' => $data['latitude'],
            'longitude' => $data['longitude'],
            'timezone' => $data['timezone'] ?? null,
            'is_active' => $data['is_active'] ?? true,
        ];
    }
}
