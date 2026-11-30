<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CarrierRequest;
use App\Models\Carrier;
use App\Services\AuditService;
use App\Support\Presenter;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;

class CarrierController extends Controller
{
    public function index(Request $request)
    {
        $query = Carrier::query()->withCount('shipments')->orderBy('name');

        if ($request->query('mode')) {
            $query->where('mode', strtoupper((string) $request->query('mode')));
        }

        if ($request->has('active')) {
            $query->where('is_active', $request->boolean('active'));
        }

        $carriers = $query->get()->map(function (Carrier $carrier) {
            return Presenter::carrier($carrier) + ['shipments_count' => $carrier->shipments_count];
        })->values();

        return response()->json(['data' => $carriers]);
    }

    public function show(Carrier $carrier)
    {
        return response()->json([
            'data' => Presenter::carrier($carrier) + ['shipments_count' => $carrier->shipments()->count()],
        ]);
    }

    public function store(CarrierRequest $request)
    {
        $carrier = Carrier::create($this->payload($request->validated()));
        app(AuditService::class)->log('carrier.created', 'carrier', $carrier->id, ['code' => $carrier->code], $request->user(), $request->ip());

        return response()->json([
            'message' => 'Carrier created.',
            'data' => Presenter::carrier($carrier),
        ], 201);
    }

    public function update(CarrierRequest $request, Carrier $carrier)
    {
        $before = $carrier->only(['name', 'code', 'mode', 'is_active']);
        $carrier->update($this->payload($request->validated()));
        app(AuditService::class)->log('carrier.updated', 'carrier', $carrier->id, ['before' => $before, 'after' => $carrier->only(['name', 'code', 'mode', 'is_active'])], $request->user(), $request->ip());

        return response()->json([
            'message' => 'Carrier updated.',
            'data' => Presenter::carrier($carrier->fresh()),
        ]);
    }

    public function destroy(Request $request, Carrier $carrier)
    {
        try {
            $carrier->delete();
        } catch (QueryException $e) {
            return response()->json([
                'message' => 'Carrier is linked to existing shipments and cannot be deleted. Deactivate it instead.',
            ], 409);
        }

        app(AuditService::class)->log('carrier.deleted', 'carrier', $carrier->id, ['code' => $carrier->code], $request->user(), $request->ip());

        return response()->json(['message' => 'Carrier deleted.']);
    }

    private function payload(array $data): array
    {
        return [
            'name' => $data['name'],
            'code' => strtoupper($data['code']),
            'mode' => $data['mode'],
            'contact_email' => $data['contact_email'] ?? null,
            'tracking_url' => $data['tracking_url'] ?? null,
            'is_active' => $data['is_active'] ?? true,
        ];
    }
}
