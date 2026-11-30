<?php

namespace App\Services;

use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\TrackingEvent;
use App\Models\User;
use App\Support\Domain;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExceptionService
{
    public function __construct(
        private AuditService $audit,
        private NotificationService $notifications,
    ) {
    }

    public function create(Shipment $shipment, array $data, User $actor): ShipmentException
    {
        $detectedAt = isset($data['detected_at']) ? Carbon::parse($data['detected_at']) : now();

        if ($detectedAt->greaterThan(now()->addMinutes(5))) {
            throw ValidationException::withMessages([
                'detected_at' => 'The detection timestamp cannot be in the future.',
            ]);
        }

        return DB::transaction(function () use ($shipment, $data, $actor, $detectedAt) {
            $exception = ShipmentException::create([
                'shipment_id' => $shipment->id,
                'type' => $data['type'],
                'severity' => $data['severity'] ?? 'MEDIUM',
                'status' => 'OPEN',
                'detected_at' => $detectedAt,
                'description' => $data['description'],
                'created_by' => $actor->id,
            ]);

            TrackingEvent::create([
                'shipment_id' => $shipment->id,
                'status' => $shipment->current_status,
                'event_type' => 'EXCEPTION',
                'occurred_at' => $detectedAt,
                'location_id' => $data['location_id'] ?? null,
                'latitude' => $data['latitude'] ?? null,
                'longitude' => $data['longitude'] ?? null,
                'description' => Domain::exceptionTypeLabel($exception->type) . ': ' . $exception->description,
                'is_exception' => true,
                'created_by' => $actor->id,
            ]);

            $this->audit->log('exception.created', 'exception', $exception->id, [
                'shipment_number' => $shipment->shipment_number,
                'type' => $exception->type,
                'severity' => $exception->severity,
            ], $actor);

            $this->notifications->forShipmentCustomer(
                $shipment,
                'exception',
                Domain::exceptionTypeLabel($exception->type) . ' on ' . $shipment->shipment_number,
                $exception->description
            );

            if ($exception->severity === 'HIGH') {
                $this->notifications->forStaff(
                    'exception',
                    'High severity exception: ' . $shipment->shipment_number,
                    Domain::exceptionTypeLabel($exception->type) . ' — ' . $exception->description,
                    $shipment->id
                );
            }

            return $exception;
        });
    }

    public function updateStatus(ShipmentException $exception, array $data, User $actor): ShipmentException
    {
        $status = $data['status'] ?? $exception->status;

        if (! in_array($status, Domain::EXCEPTION_STATUSES, true)) {
            throw ValidationException::withMessages(['status' => 'Unknown exception status.']);
        }

        if (array_key_exists('severity', $data) && ! in_array($data['severity'], Domain::SEVERITIES, true)) {
            throw ValidationException::withMessages(['severity' => 'Unknown severity level.']);
        }

        return DB::transaction(function () use ($exception, $data, $actor, $status) {
            $previous = $exception->status;
            $exception->status = $status;

            if (array_key_exists('severity', $data)) {
                $exception->severity = $data['severity'];
            }

            if (! empty($data['resolution_notes'])) {
                $exception->resolution_notes = $data['resolution_notes'];
            }

            if ($status === 'RESOLVED') {
                $exception->resolved_at = $exception->resolved_at ?? now();
                $exception->resolved_by = $actor->id;
            } else {
                $exception->resolved_at = null;
                $exception->resolved_by = null;
            }

            $exception->save();

            $this->audit->log(
                $status === 'RESOLVED' ? 'exception.resolved' : 'exception.updated',
                'exception',
                $exception->id,
                [
                    'shipment_number' => $exception->shipment?->shipment_number,
                    'from' => $previous,
                    'to' => $status,
                ],
                $actor
            );

            if ($status === 'RESOLVED') {
                $this->notifications->forShipmentCustomer(
                    $exception->shipment,
                    'exception',
                    'Exception resolved on ' . $exception->shipment?->shipment_number,
                    Domain::exceptionTypeLabel($exception->type) . ' has been resolved. ' . ($exception->resolution_notes ?? '')
                );
            }

            return $exception->fresh(['shipment', 'resolver']);
        });
    }
}
