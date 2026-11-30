<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreExceptionRequest;
use App\Http\Requests\StoreShipmentRequest;
use App\Http\Requests\StoreTrackingRequest;
use App\Http\Requests\UpdateShipmentRequest;
use App\Models\Shipment;
use App\Services\ExceptionService;
use App\Services\ShipmentService;
use App\Services\TrackingService;
use App\Support\Domain;
use App\Support\Presenter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ShipmentController extends Controller
{
    public function __construct(
        private ShipmentService $shipments,
        private TrackingService $tracking,
        private ExceptionService $exceptions,
    ) {
    }

    public function index(Request $request)
    {
        Gate::authorize('viewAny', Shipment::class);

        $filters = $this->validatedFilters($request);
        $perPage = min(max((int) $request->input('per_page', 15), 1), 100);

        $shipments = Shipment::query()
            ->visibleTo($request->user())
            ->with(['customer', 'carrier', 'lane', 'origin', 'destination'])
            ->filter($filters)
            ->paginate($perPage)
            ->withQueryString();

        $items = $shipments->getCollection()
            ->map(fn (Shipment $shipment) => Presenter::shipment($shipment))
            ->values();

        return response()->json(Presenter::paginated($shipments, $items));
    }

    public function store(StoreShipmentRequest $request)
    {
        Gate::authorize('create', Shipment::class);

        $data = $request->validated();
        $items = $data['items'] ?? [];
        unset($data['items']);

        $shipment = $this->shipments->create($data, $request->user());

        foreach ($items as $item) {
            $shipment->items()->create([
                'description' => $item['description'],
                'quantity' => $item['quantity'] ?? 1,
                'weight_kg' => $item['weight_kg'] ?? 0,
                'volume_m3' => $item['volume_m3'] ?? 0,
                'hs_code' => $item['hs_code'] ?? null,
            ]);
        }

        return response()->json([
            'message' => 'Shipment ' . $shipment->shipment_number . ' created.',
            'data' => Presenter::shipment($this->loadDetail($shipment), true),
        ], 201);
    }

    public function show(Request $request, Shipment $shipment)
    {
        Gate::authorize('view', $shipment);

        return response()->json([
            'data' => Presenter::shipment($this->loadDetail($shipment), true),
        ]);
    }

    public function update(UpdateShipmentRequest $request, Shipment $shipment)
    {
        Gate::authorize('update', $shipment);

        $this->shipments->update($shipment, $request->validated(), $request->user());

        return response()->json([
            'message' => 'Shipment updated.',
            'data' => Presenter::shipment($this->loadDetail($shipment->fresh()), true),
        ]);
    }

    public function destroy(Request $request, Shipment $shipment)
    {
        Gate::authorize('delete', $shipment);

        $number = $shipment->shipment_number;
        $this->shipments->delete($shipment, $request->user());

        return response()->json(['message' => 'Shipment ' . $number . ' archived.']);
    }

    public function advance(Request $request, Shipment $shipment)
    {
        Gate::authorize('update', $shipment);

        $data = $request->validate([
            'status' => ['required', Rule::in(Domain::STATUSES)],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $this->shipments->advance($shipment, $data['status'], $request->user(), $data['note'] ?? null);

        return response()->json([
            'message' => 'Status moved to ' . Domain::statusLabel($data['status']) . '.',
            'data' => Presenter::shipment($this->loadDetail($shipment->fresh()), true),
        ]);
    }

    public function tracking(Request $request, Shipment $shipment)
    {
        Gate::authorize('view', $shipment);

        $events = $shipment->events()->with(['location', 'creator'])->get()
            ->map(fn ($event) => Presenter::event($event))
            ->values();

        return response()->json(['data' => $events]);
    }

    public function addTracking(StoreTrackingRequest $request, Shipment $shipment)
    {
        Gate::authorize('update', $shipment);

        $event = $this->tracking->addEvent($shipment, $request->validated(), $request->user());

        return response()->json([
            'message' => 'Tracking event recorded.',
            'data' => Presenter::event($event->load(['location', 'creator'])),
        ], 201);
    }

    public function addException(StoreExceptionRequest $request, Shipment $shipment)
    {
        Gate::authorize('update', $shipment);

        $exception = $this->exceptions->create($shipment, $request->validated(), $request->user());

        return response()->json([
            'message' => 'Exception raised and customer notified.',
            'data' => Presenter::exception($exception->load(['shipment', 'creator', 'resolver'])),
        ], 201);
    }

    private function loadDetail(Shipment $shipment): Shipment
    {
        return $shipment->load([
            'customer',
            'carrier',
            'lane',
            'origin',
            'destination',
            'items',
            'exceptions.creator',
            'exceptions.resolver',
            'exceptions.shipment',
            'events.location',
            'events.creator',
        ]);
    }

    private function validatedFilters(Request $request): array
    {
        $filters = $request->only([
            'q', 'status', 'carrier_id', 'lane_id', 'origin_location_id',
            'destination_location_id', 'delay_status', 'date_from', 'date_to', 'sort', 'dir',
        ]);

        if (isset($filters['status']) && ! in_array($filters['status'], Domain::STATUSES, true)) {
            unset($filters['status']);
        }

        if (isset($filters['delay_status']) && ! in_array($filters['delay_status'], ['delayed', 'on_time'], true)) {
            unset($filters['delay_status']);
        }

        foreach (['carrier_id', 'lane_id', 'origin_location_id', 'destination_location_id'] as $key) {
            if (isset($filters[$key]) && ! ctype_digit((string) $filters[$key])) {
                unset($filters[$key]);
            }
        }

        return array_filter($filters, fn ($value) => $value !== null && $value !== '');
    }
}
