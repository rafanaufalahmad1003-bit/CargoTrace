<?php

namespace App\Support;

use App\Models\AppNotification;
use App\Models\Carrier;
use App\Models\Lane;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\ShipmentItem;
use App\Models\TrackingEvent;
use App\Models\User;
use App\Services\EtaService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class Presenter
{
    public static function user(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'role_label' => $user->roleLabel(),
            'company' => $user->company,
            'phone' => $user->phone,
            'is_active' => $user->is_active,
            'created_at' => optional($user->created_at)->toIso8601String(),
        ];
    }

    public static function shipment(Shipment $shipment, bool $detail = false): array
    {
        $eta = $shipment->eta();

        $payload = [
            'id' => $shipment->id,
            'shipment_number' => $shipment->shipment_number,
            'reference_number' => $shipment->reference_number,
            'status' => $shipment->current_status,
            'status_label' => Domain::statusLabel($shipment->current_status),
            'cargo_type' => $shipment->cargo_type,
            'weight_kg' => $shipment->weight_kg,
            'volume_m3' => $shipment->volume_m3,
            'customer' => $shipment->customer ? [
                'id' => $shipment->customer->id,
                'name' => $shipment->customer->name,
                'company' => $shipment->customer->company,
            ] : null,
            'carrier' => self::carrier($shipment->carrier),
            'lane' => self::lane($shipment->lane),
            'origin' => self::location($shipment->origin),
            'destination' => self::location($shipment->destination),
            'expected_departure' => optional($shipment->expected_departure)->toIso8601String(),
            'expected_arrival' => optional($shipment->expected_arrival)->toIso8601String(),
            'estimated_arrival' => optional($shipment->estimated_arrival)->toIso8601String(),
            'actual_departure' => optional($shipment->actual_departure)->toIso8601String(),
            'delivered_at' => optional($shipment->delivered_at)->toIso8601String(),
            'progress_percent' => $shipment->progressPercent(),
            'eta' => $eta,
            'notes' => $shipment->notes,
            'created_at' => optional($shipment->created_at)->toIso8601String(),
            'updated_at' => optional($shipment->updated_at)->toIso8601String(),
        ];

        if ($detail) {
            $events = $shipment->events;

            $payload['items'] = $shipment->items->map(fn (ShipmentItem $item) => [
                'id' => $item->id,
                'description' => $item->description,
                'quantity' => $item->quantity,
                'weight_kg' => $item->weight_kg,
                'volume_m3' => $item->volume_m3,
                'hs_code' => $item->hs_code,
            ])->values();

            $payload['tracking'] = $events->map(fn (TrackingEvent $event) => self::event($event))->values();

            $payload['exceptions'] = $shipment->exceptions->map(fn (ShipmentException $exception) => self::exception($exception))->values();

            $latest = $events->reverse()->first(fn (TrackingEvent $e) => $e->latitude !== null && $e->longitude !== null);
            $payload['current_location'] = $latest ? [
                'latitude' => (float) $latest->latitude,
                'longitude' => (float) $latest->longitude,
                'location' => $latest->location?->name,
                'status' => $latest->status,
                'at' => $latest->occurred_at->toIso8601String(),
            ] : null;
        }

        return $payload;
    }

    public static function event(TrackingEvent $event): array
    {
        return [
            'id' => $event->id,
            'status' => $event->status,
            'status_label' => Domain::statusLabel($event->status),
            'event_type' => $event->event_type,
            'event_type_label' => Domain::eventTypeLabel($event->event_type),
            'occurred_at' => $event->occurred_at->toIso8601String(),
            'location' => $event->location ? [
                'id' => $event->location->id,
                'code' => $event->location->code,
                'name' => $event->location->name,
            ] : null,
            'latitude' => $event->latitude,
            'longitude' => $event->longitude,
            'description' => $event->description,
            'is_exception' => (bool) $event->is_exception,
            'created_by' => $event->creator?->name,
            'created_at' => optional($event->created_at)->toIso8601String(),
        ];
    }

    public static function exception(ShipmentException $exception): array
    {
        return [
            'id' => $exception->id,
            'shipment_id' => $exception->shipment_id,
            'shipment_number' => $exception->shipment?->shipment_number,
            'type' => $exception->type,
            'type_label' => Domain::exceptionTypeLabel($exception->type),
            'severity' => $exception->severity,
            'status' => $exception->status,
            'status_label' => Domain::exceptionStatusLabel($exception->status),
            'detected_at' => $exception->detected_at->toIso8601String(),
            'resolved_at' => optional($exception->resolved_at)->toIso8601String(),
            'resolution_hours' => $exception->resolutionHours(),
            'description' => $exception->description,
            'resolution_notes' => $exception->resolution_notes,
            'created_by' => $exception->creator?->name,
            'resolved_by' => $exception->resolver?->name,
        ];
    }

    public static function notification(AppNotification $notification): array
    {
        return [
            'id' => $notification->id,
            'type' => $notification->type,
            'title' => $notification->title,
            'message' => $notification->message,
            'shipment_id' => $notification->shipment_id,
            'shipment_number' => $notification->shipment?->shipment_number,
            'read_at' => optional($notification->read_at)->toIso8601String(),
            'is_unread' => $notification->read_at === null,
            'created_at' => optional($notification->created_at)->toIso8601String(),
        ];
    }

    public static function carrier(?Carrier $carrier): ?array
    {
        if (! $carrier) {
            return null;
        }

        return [
            'id' => $carrier->id,
            'name' => $carrier->name,
            'code' => $carrier->code,
            'mode' => $carrier->mode,
            'mode_label' => ucfirst(strtolower($carrier->mode)),
            'contact_email' => $carrier->contact_email,
            'tracking_url' => $carrier->tracking_url,
            'is_active' => $carrier->is_active,
        ];
    }

    public static function lane(?Lane $lane): ?array
    {
        if (! $lane) {
            return null;
        }

        return [
            'id' => $lane->id,
            'code' => $lane->code,
            'name' => $lane->name,
            'origin_region' => $lane->origin_region,
            'destination_region' => $lane->destination_region,
            'delay_threshold_hours' => $lane->delay_threshold_hours,
            'kpi' => $lane->kpi,
            'kpi_label' => $lane->kpiLabel(),
            'focus_exception' => $lane->focus_exception,
            'is_active' => $lane->is_active,
        ];
    }

    public static function location(?Location $location): ?array
    {
        if (! $location) {
            return null;
        }

        return [
            'id' => $location->id,
            'code' => $location->code,
            'name' => $location->name,
            'country' => $location->country,
            'region' => $location->region,
            'type' => $location->type,
            'latitude' => $location->latitude,
            'longitude' => $location->longitude,
            'timezone' => $location->timezone,
            'is_active' => $location->is_active,
        ];
    }

    public static function paginated(LengthAwarePaginator $paginator, array|\Illuminate\Support\Collection $items): array
    {
        return [
            'data' => $items instanceof \Illuminate\Support\Collection ? $items->values()->all() : array_values($items),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
            ],
            'links' => [
                'first' => $paginator->url(1),
                'prev' => $paginator->previousPageUrl(),
                'next' => $paginator->nextPageUrl(),
                'last' => $paginator->url($paginator->lastPage()),
            ],
        ];
    }
}
