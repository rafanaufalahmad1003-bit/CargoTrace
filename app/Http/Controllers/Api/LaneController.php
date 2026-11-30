<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LaneRequest;
use App\Models\Lane;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Services\AuditService;
use App\Services\EtaService;
use App\Support\Presenter;
use Illuminate\Http\Request;

class LaneController extends Controller
{
    public function __construct(private EtaService $eta)
    {
    }

    public function index(Request $request)
    {
        $lanes = Lane::orderBy('code')->get();
        $shipments = Shipment::visibleTo($request->user())
            ->whereNotNull('lane_id')
            ->get()
            ->groupBy('lane_id');

        $exceptions = ShipmentException::whereIn('shipment_id', $shipments->flatMap(fn ($group) => $group->pluck('id')))
            ->get()
            ->groupBy('shipment_id');

        $data = $lanes->map(function (Lane $lane) use ($shipments, $exceptions) {
            $laneShipments = $shipments[$lane->id] ?? collect();

            return Presenter::lane($lane) + ['stats' => $this->stats($laneShipments, $exceptions)];
        })->values();

        return response()->json(['data' => $data]);
    }

    public function show(Request $request, Lane $lane)
    {
        $shipments = Shipment::visibleTo($request->user())
            ->where('lane_id', $lane->id)
            ->get();

        $exceptions = ShipmentException::whereIn('shipment_id', $shipments->pluck('id'))
            ->get()
            ->groupBy('shipment_id');

        return response()->json([
            'data' => Presenter::lane($lane) + ['stats' => $this->stats($shipments, $exceptions)],
        ]);
    }

    public function update(LaneRequest $request, Lane $lane)
    {
        $before = $lane->only(['delay_threshold_hours', 'kpi', 'focus_exception', 'is_active']);
        $data = $request->validated();
        $data['is_active'] = $data['is_active'] ?? $lane->is_active;

        $lane->update($data);

        app(AuditService::class)->log('lane.updated', 'lane', $lane->id, [
            'before' => $before,
            'after' => $lane->only(['delay_threshold_hours', 'kpi', 'focus_exception', 'is_active']),
        ], $request->user(), $request->ip());

        return response()->json([
            'message' => 'Lane configuration saved. Delay rules now use ' . $lane->delay_threshold_hours . ' h.',
            'data' => Presenter::lane($lane->fresh()),
        ]);
    }

    private function stats($laneShipments, $exceptionsByShipment): array
    {
        $etas = $laneShipments->map(fn (Shipment $shipment) => $this->eta->forShipment($shipment));
        $delivered = $etas->filter(fn ($eta) => $eta['delivered']);
        $onTime = $delivered->where('is_delayed', false)->count();
        $delayed = $etas->where('is_delayed', true);

        $laneExceptions = collect();
        foreach ($laneShipments as $shipment) {
            $laneExceptions = $laneExceptions->merge($exceptionsByShipment[$shipment->id] ?? []);
        }

        $resolved = $laneExceptions->where('status', '=', 'RESOLVED')->filter(fn ($e) => $e->resolved_at !== null);

        return [
            'total' => $laneShipments->count(),
            'delivered' => $delivered->count(),
            'delayed' => $delayed->count(),
            'on_time_rate' => $delivered->count() > 0 ? round($onTime / $delivered->count() * 100) : null,
            'avg_delay' => $delayed->count() > 0 ? round($delayed->avg('delay_hours'), 1) : 0.0,
            'open_exceptions' => $laneExceptions->where('status', '!=', 'RESOLVED')->count(),
            'avg_resolution' => $resolved->count() > 0
                ? round($resolved->avg(fn ($e) => $e->resolved_at->diffInMinutes($e->detected_at) / 60), 1)
                : null,
        ];
    }
}
