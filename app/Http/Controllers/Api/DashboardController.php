<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\TrackingEvent;
use App\Services\DashboardService;
use App\Support\Presenter;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(private DashboardService $dashboard)
    {
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $data = $this->dashboard->forUser($user);

        $activity = collect($data['activity'])->map(function ($item) {
            if ($item instanceof AuditLog) {
                return [
                    'action' => $item->action,
                    'action_label' => $item->actionLabel(),
                    'entity_type' => $item->entity_type,
                    'entity_id' => $item->entity_id,
                    'actor' => $item->user?->name,
                    'meta' => $item->meta,
                    'at' => optional($item->created_at)->toIso8601String(),
                ];
            }

            if ($item instanceof TrackingEvent) {
                return Presenter::event($item) + [
                    'shipment_number' => $item->shipment?->shipment_number,
                ];
            }

            return null;
        })->filter()->values();

        return response()->json([
            'data' => [
                'kpis' => [
                    'total' => $data['total'],
                    'active' => $data['active'],
                    'in_transit' => $data['in_transit'],
                    'delivered' => $data['delivered'],
                    'delayed' => $data['delayed'],
                    'delivered_late' => $data['delivered_late'],
                    'open_exceptions' => $data['open_exceptions'],
                    'on_time_rate' => $data['on_time_rate'],
                    'avg_delay' => $data['avg_delay'],
                    'avg_resolution' => $data['avg_resolution'],
                    'delay_rate' => $data['delay_rate'],
                    'exception_rate' => $data['exception_rate'],
                    'unread_notifications' => $data['unread_notifications'],
                ],
                'status_counts' => $data['status_counts'],
                'carrier_counts' => $data['carrier_counts'],
                'exception_type_counts' => $data['exception_type_counts'],
                'trend' => $data['trend'],
                'lanes' => collect($data['lanes'])->map(fn ($row) => [
                    'lane' => Presenter::lane($row['lane']),
                    'total' => $row['total'],
                    'delayed' => $row['delayed'],
                    'on_time_rate' => $row['on_time_rate'],
                    'avg_delay' => $row['avg_delay'],
                    'open_exceptions' => $row['open_exceptions'],
                    'avg_resolution' => $row['avg_resolution'],
                ])->values(),
                'routes' => $data['routes']->values(),
                'recent' => collect($data['recent'])->map(fn (Shipment $shipment) => Presenter::shipment($shipment))->values(),
                'open_exceptions' => collect($data['open_exception_list'])->map(fn (ShipmentException $exception) => Presenter::exception($exception))->values(),
                'activity' => $activity,
            ],
        ]);
    }
}
