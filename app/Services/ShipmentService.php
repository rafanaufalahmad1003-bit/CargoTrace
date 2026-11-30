<?php

namespace App\Services;

use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use App\Support\Domain;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ShipmentService
{
    public function __construct(
        private AuditService $audit,
        private NotificationService $notifications,
        private EtaService $eta,
    ) {
    }

    public function generateNumber(): string
    {
        $prefix = 'CT-' . now()->format('y');
        $latest = Shipment::withTrashed()
            ->where('shipment_number', 'like', $prefix . '%')
            ->orderByDesc('shipment_number')
            ->value('shipment_number');
        $sequence = $latest ? (int) substr($latest, strlen($prefix)) + 1 : 1001;

        do {
            $candidate = $prefix . str_pad((string) $sequence, 5, '0', STR_PAD_LEFT);
            $sequence++;
        } while (Shipment::withTrashed()->where('shipment_number', $candidate)->exists());

        return $candidate;
    }

    public function create(array $data, User $actor): Shipment
    {
        return DB::transaction(function () use ($data, $actor) {
            $data['shipment_number'] = $data['shipment_number'] ?? $this->generateNumber();
            $data['created_by'] = $actor->id;
            $data['current_status'] = 'CREATED';

            $shipment = Shipment::create($data);

            TrackingEvent::create([
                'shipment_id' => $shipment->id,
                'status' => 'CREATED',
                'event_type' => 'CHECKPOINT',
                'occurred_at' => now(),
                'location_id' => $shipment->origin_location_id,
                'latitude' => $shipment->origin?->latitude,
                'longitude' => $shipment->origin?->longitude,
                'description' => 'Shipment registered and awaiting carrier booking.',
                'is_exception' => false,
                'created_by' => $actor->id,
            ]);

            $this->audit->log('shipment.created', 'shipment', $shipment->id, [
                'shipment_number' => $shipment->shipment_number,
                'lane' => $shipment->lane?->code,
            ], $actor);

            $this->notifications->forShipmentCustomer(
                $shipment,
                'shipment',
                'Shipment ' . $shipment->shipment_number . ' created',
                'A new shipment from ' . $shipment->origin?->name . ' to ' . $shipment->destination?->name . ' has been registered for your account.'
            );

            return $shipment->fresh(['carrier', 'lane', 'origin', 'destination', 'customer']);
        });
    }

    public function update(Shipment $shipment, array $data, User $actor): Shipment
    {
        return DB::transaction(function () use ($shipment, $data, $actor) {
            $before = $shipment->only(['expected_arrival', 'estimated_arrival', 'carrier_id', 'current_status']);
            $shipment->fill($data);
            $changes = array_keys($shipment->getDirty());
            $shipment->save();

            $this->audit->log('shipment.updated', 'shipment', $shipment->id, [
                'shipment_number' => $shipment->shipment_number,
                'changed' => $changes,
            ], $actor);

            $etaChanged = in_array('estimated_arrival', $changes, true) || in_array('expected_arrival', $changes, true);
            if ($etaChanged) {
                $shipment->refresh()->load('lane');
                $eta = $this->eta->forShipment($shipment);
                if ($eta['is_delayed'] && ! $eta['delivered']) {
                    $this->notifications->forShipmentCustomer(
                        $shipment,
                        'delay',
                        'Delay detected on ' . $shipment->shipment_number,
                        sprintf(
                            'The estimated arrival moved to %s. Delay is %s h (%s severity) against the lane threshold of %d h.',
                            $shipment->estimated_arrival?->format('d M Y H:i') ?? 'n/a',
                            $eta['delay_hours'],
                            $eta['severity'],
                            $eta['lane_threshold_hours']
                        )
                    );
                }
            }

            return $shipment;
        });
    }

    public function delete(Shipment $shipment, User $actor): void
    {
        DB::transaction(function () use ($shipment, $actor) {
            $this->audit->log('shipment.deleted', 'shipment', $shipment->id, [
                'shipment_number' => $shipment->shipment_number,
            ], $actor);

            $shipment->delete();
        });
    }

    public function advance(Shipment $shipment, string $targetStatus, User $actor, ?string $note = null): Shipment
    {
        if (! Domain::canTransition($shipment->current_status, $targetStatus)) {
            throw ValidationException::withMessages([
                'status' => sprintf(
                    'Invalid status transition from %s to %s. Allowed next status: %s.',
                    $shipment->current_status,
                    $targetStatus,
                    implode(', ', Domain::nextStatuses($shipment->current_status)) ?: 'none (terminal state)'
                ),
            ]);
        }

        return DB::transaction(function () use ($shipment, $targetStatus, $actor, $note) {
            $from = $shipment->current_status;
            $shipment->current_status = $targetStatus;

            if ($targetStatus === 'IN_TRANSIT' && ! $shipment->actual_departure) {
                $shipment->actual_departure = now();
            }

            if ($targetStatus === 'DELIVERED') {
                $shipment->delivered_at = now();
            }

            $shipment->save();

            $eventType = match ($targetStatus) {
                'PICKED_UP' => 'PICKUP',
                'IN_TRANSIT' => 'DEPARTURE',
                'DELIVERED' => 'DELIVERY',
                default => 'CHECKPOINT',
            };

            TrackingEvent::create([
                'shipment_id' => $shipment->id,
                'status' => $targetStatus,
                'event_type' => $eventType,
                'occurred_at' => now(),
                'location_id' => $targetStatus === 'DELIVERED' ? $shipment->destination_location_id : null,
                'latitude' => $targetStatus === 'DELIVERED' ? $shipment->destination?->latitude : null,
                'longitude' => $targetStatus === 'DELIVERED' ? $shipment->destination?->longitude : null,
                'description' => $note ?: sprintf('Status moved from %s to %s.', Domain::statusLabel($from), Domain::statusLabel($targetStatus)),
                'is_exception' => false,
                'created_by' => $actor->id,
            ]);

            $this->audit->log('shipment.status_changed', 'shipment', $shipment->id, [
                'shipment_number' => $shipment->shipment_number,
                'from' => $from,
                'to' => $targetStatus,
            ], $actor);

            $this->notifications->forShipmentCustomer(
                $shipment,
                'status',
                $shipment->shipment_number . ' is now ' . Domain::statusLabel($targetStatus),
                sprintf(
                    'Your shipment moved from %s to %s.%s',
                    Domain::statusLabel($from),
                    Domain::statusLabel($targetStatus),
                    $note ? ' Note: ' . $note : ''
                )
            );

            return $shipment->fresh(['carrier', 'lane', 'origin', 'destination', 'customer']);
        });
    }
}
