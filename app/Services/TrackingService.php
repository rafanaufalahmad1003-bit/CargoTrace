<?php

namespace App\Services;

use App\Models\Location;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use App\Support\Domain;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TrackingService
{
    public function __construct(
        private AuditService $audit,
        private NotificationService $notifications,
    ) {
    }

    public function addEvent(Shipment $shipment, array $data, User $actor): TrackingEvent
    {
        $occurredAt = isset($data['occurred_at']) ? Carbon::parse($data['occurred_at']) : now();
        $latest = TrackingEvent::where('shipment_id', $shipment->id)->orderByDesc('occurred_at')->orderByDesc('id')->first();

        if ($occurredAt->greaterThan(now()->addMinutes(5))) {
            throw ValidationException::withMessages([
                'occurred_at' => 'The event timestamp cannot be in the future.',
            ]);
        }

        if ($latest && $occurredAt->lessThan($latest->occurred_at)) {
            throw ValidationException::withMessages([
                'occurred_at' => sprintf(
                    'Events must stay chronological. The latest event is at %s.',
                    $latest->occurred_at->format('d M Y H:i')
                ),
            ]);
        }

        $status = $data['status'] ?? $shipment->current_status;

        if (! in_array($status, Domain::STATUSES, true)) {
            throw ValidationException::withMessages(['status' => 'Unknown shipment status.']);
        }

        if ($status !== $shipment->current_status && ! Domain::canTransition($shipment->current_status, $status)) {
            throw ValidationException::withMessages([
                'status' => sprintf(
                    'Invalid status transition from %s to %s. Allowed next status: %s.',
                    $shipment->current_status,
                    $status,
                    implode(', ', Domain::nextStatuses($shipment->current_status)) ?: 'none (terminal state)'
                ),
            ]);
        }

        return DB::transaction(function () use ($shipment, $data, $actor, $occurredAt, $status) {
            $location = isset($data['location_id']) ? Location::find($data['location_id']) : null;

            $event = TrackingEvent::create([
                'shipment_id' => $shipment->id,
                'status' => $status,
                'event_type' => $data['event_type'] ?? 'CHECKPOINT',
                'occurred_at' => $occurredAt,
                'location_id' => $location?->id,
                'latitude' => $data['latitude'] ?? $location?->latitude,
                'longitude' => $data['longitude'] ?? $location?->longitude,
                'description' => $data['description'],
                'is_exception' => (bool) ($data['is_exception'] ?? false) || ($data['event_type'] ?? null) === 'EXCEPTION',
                'created_by' => $actor->id,
            ]);

            if ($status !== $shipment->current_status) {
                $from = $shipment->current_status;
                $shipment->current_status = $status;

                if ($status === 'IN_TRANSIT' && ! $shipment->actual_departure) {
                    $shipment->actual_departure = $occurredAt;
                }

                if ($status === 'DELIVERED') {
                    $shipment->delivered_at = $occurredAt;
                }

                $shipment->save();

                $this->audit->log('shipment.status_changed', 'shipment', $shipment->id, [
                    'shipment_number' => $shipment->shipment_number,
                    'from' => $from,
                    'to' => $status,
                    'source' => 'tracking_event',
                ], $actor);
            }

            $this->audit->log('tracking.added', 'shipment', $shipment->id, [
                'shipment_number' => $shipment->shipment_number,
                'event_type' => $event->event_type,
                'status' => $status,
                'location' => $location?->code,
            ], $actor);

            $this->notifications->forShipmentCustomer(
                $shipment,
                'tracking',
                'Tracking update for ' . $shipment->shipment_number,
                sprintf(
                    '%s at %s: %s',
                    Domain::eventTypeLabel($event->event_type),
                    $location?->name ?? $shipment->destination?->name ?? 'in transit',
                    $event->description
                )
            );

            return $event->load('location');
        });
    }
}
