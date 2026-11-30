<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\TrackingEvent;
use App\Models\User;
use App\Support\Domain;
use Illuminate\Support\Collection;

class DashboardService
{
    public function __construct(private EtaService $eta)
    {
    }

    public function forUser(User $user): array
    {
        $shipments = Shipment::query()
            ->visibleTo($user)
            ->with(['lane', 'carrier', 'customer', 'origin', 'destination'])
            ->get();

        $ids = $shipments->pluck('id');

        $exceptions = ShipmentException::whereIn('shipment_id', $ids)->get();
        $openExceptions = $exceptions->where('status', '!=', 'RESOLVED');
        $resolved = $exceptions->where('status', '=', 'RESOLVED')->filter(fn ($e) => $e->resolved_at !== null);

        $etaRows = $shipments->map(fn (Shipment $s) => ['shipment' => $s, 'eta' => $this->eta->forShipment($s)]);

        $delivered = $shipments->where('current_status', 'DELIVERED');
        $active = $shipments->where('current_status', '!=', 'DELIVERED');

        $activeDelayed = $etaRows->filter(fn ($row) => ! $row['eta']['delivered'] && $row['eta']['is_delayed']);
        $anyDelayed = $etaRows->filter(fn ($row) => $row['eta']['is_delayed']);
        $overdueDelivered = $etaRows->filter(fn ($row) => $row['eta']['delivered'] && $row['eta']['is_delayed']);
        $onTimeDelivered = $delivered->count() - $overdueDelivered->count();

        $avgDelay = $anyDelayed->count() > 0
            ? round($anyDelayed->avg(fn ($row) => $row['eta']['delay_hours']), 1)
            : 0.0;

        $avgResolution = $resolved->count() > 0
            ? round($resolved->avg(fn (ShipmentException $e) => $e->resolved_at->diffInMinutes($e->detected_at) / 60), 1)
            : 0.0;

        $statusCounts = [];
        foreach (Domain::STATUSES as $status) {
            $statusCounts[$status] = $shipments->where('current_status', $status)->count();
        }

        $carrierCounts = $shipments
            ->groupBy('carrier_id')
            ->map(fn (Collection $group) => [
                'label' => $group->first()->carrier?->name ?? 'Unknown',
                'count' => $group->count(),
            ])
            ->sortByDesc('count')
            ->values();

        $exceptionTypeCounts = $exceptions
            ->groupBy('type')
            ->map(fn (Collection $group, $type) => [
                'label' => Domain::exceptionTypeLabel($type),
                'count' => $group->count(),
            ])
            ->sortByDesc('count')
            ->values();

        $trendStart = now()->subDays(13)->startOfDay();
        $trend = TrackingEvent::whereIn('shipment_id', $ids)
            ->where('occurred_at', '>=', $trendStart)
            ->get()
            ->groupBy(fn (TrackingEvent $e) => $e->occurred_at->format('Y-m-d'))
            ->map->count();

        $trendLabels = [];
        $trendValues = [];
        for ($i = 0; $i < 14; $i++) {
            $day = $trendStart->copy()->addDays($i);
            $trendLabels[] = $day->format('d M');
            $trendValues[] = (int) ($trend[$day->format('Y-m-d')] ?? 0);
        }

        $lanes = $shipments
            ->filter(fn (Shipment $s) => $s->lane_id)
            ->groupBy('lane_id')
            ->map(function (Collection $group) use ($exceptions) {
                $lane = $group->first()->lane;
                $laneExceptions = $exceptions->whereIn('shipment_id', $group->pluck('id'));
                $open = $laneExceptions->where('status', '!=', 'RESOLVED');
                $resolvedLane = $laneExceptions->where('status', '=', 'RESOLVED')->filter(fn ($e) => $e->resolved_at);
                $etas = $group->map(fn (Shipment $s) => $this->eta->forShipment($s));
                $deliveredRows = $group->where('current_status', 'DELIVERED');
                $deliveredEta = $etas->filter(fn ($e) => $e['delivered']);
                $onTime = $deliveredEta->where('is_delayed', false)->count();
                $delayed = $etas->where('is_delayed', true)->count();

                return [
                    'lane' => $lane,
                    'total' => $group->count(),
                    'delayed' => $delayed,
                    'on_time_rate' => $deliveredRows->count() > 0 ? round($onTime / $deliveredRows->count() * 100) : null,
                    'avg_delay' => $delayed > 0 ? round($etas->where('is_delayed', true)->avg('delay_hours'), 1) : 0.0,
                    'open_exceptions' => $open->count(),
                    'avg_resolution' => $resolvedLane->count() > 0
                        ? round($resolvedLane->avg(fn ($e) => $e->resolved_at->diffInMinutes($e->detected_at) / 60), 1)
                        : null,
                ];
            })
            ->sortBy(fn ($row) => $row['lane']->code)
            ->values();

        $mapShipments = $shipments
            ->whereIn('current_status', ['BOOKED', 'PICKED_UP', 'IN_TRANSIT'])
            ->take(60)
            ->values();

        $events = TrackingEvent::whereIn('shipment_id', $mapShipments->pluck('id'))
            ->orderBy('occurred_at')
            ->get()
            ->groupBy('shipment_id');

        $routes = $mapShipments->map(function (Shipment $s) use ($events) {
            $points = collect($events[$s->id] ?? [])
                ->filter(fn ($e) => $e->latitude !== null && $e->longitude !== null)
                ->map(fn ($e) => ['lat' => (float) $e->latitude, 'lng' => (float) $e->longitude])
                ->values();

            return [
                'id' => $s->id,
                'number' => $s->shipment_number,
                'status' => $s->current_status,
                'lane' => $s->lane?->code,
                'lane_name' => $s->lane?->name,
                'origin' => ['name' => $s->origin?->name, 'lat' => (float) $s->origin?->latitude, 'lng' => (float) $s->origin?->longitude],
                'destination' => ['name' => $s->destination?->name, 'lat' => (float) $s->destination?->latitude, 'lng' => (float) $s->destination?->longitude],
                'points' => $points,
            ];
        });

        $activity = $user->isStaff()
            ? AuditLog::with('user')->latest()->take(8)->get()
            : TrackingEvent::whereIn('shipment_id', $ids)->with('shipment')->latest('occurred_at')->take(8)->get();

        return [
            'total' => $shipments->count(),
            'in_transit' => $shipments->where('current_status', 'IN_TRANSIT')->count(),
            'delivered' => $delivered->count(),
            'delayed' => $activeDelayed->count(),
            'delivered_late' => $overdueDelivered->count(),
            'open_exceptions' => $openExceptions->count(),
            'active' => $active->count(),
            'on_time_rate' => $delivered->count() > 0 ? round($onTimeDelivered / $delivered->count() * 100) : null,
            'avg_delay' => $avgDelay,
            'avg_resolution' => $avgResolution,
            'delay_rate' => $active->count() > 0 ? round($activeDelayed->count() / $active->count() * 100) : 0,
            'exception_rate' => $shipments->count() > 0 ? round($openExceptions->count() / $shipments->count() * 100) : 0,
            'status_counts' => $statusCounts,
            'carrier_counts' => $carrierCounts,
            'exception_type_counts' => $exceptionTypeCounts,
            'trend' => ['labels' => $trendLabels, 'values' => $trendValues],
            'lanes' => $lanes,
            'routes' => $routes,
            'recent' => Shipment::query()->visibleTo($user)
                ->with(['carrier', 'lane', 'origin', 'destination', 'customer'])
                ->latest('updated_at')
                ->take(6)
                ->get(),
            'open_exception_list' => ShipmentException::whereIn('shipment_id', $ids)
                ->where('status', '!=', 'RESOLVED')
                ->with(['shipment.customer'])
                ->latest('detected_at')
                ->take(6)
                ->get(),
            'activity' => $activity,
            'unread_notifications' => app(NotificationService::class)->unreadCount($user),
        ];
    }
}
