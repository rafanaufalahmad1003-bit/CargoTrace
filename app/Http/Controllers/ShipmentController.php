<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreExceptionRequest;
use App\Http\Requests\StoreShipmentRequest;
use App\Http\Requests\StoreTrackingRequest;
use App\Http\Requests\UpdateShipmentRequest;
use App\Models\Carrier;
use App\Models\Lane;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use App\Services\EtaService;
use App\Services\ExceptionService;
use App\Services\ShipmentService;
use App\Services\TrackingService;
use App\Support\Domain;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ShipmentController extends Controller
{
    public function __construct(
        private ShipmentService $shipments,
        private TrackingService $tracking,
        private ExceptionService $exceptions,
        private EtaService $eta,
    ) {
    }

    public function index(Request $request)
    {
        $user = $request->user();

        $filters = $this->validatedFilters($request);
        $perPage = in_array((int) $request->input('per_page'), [10, 15, 25, 50], true)
            ? (int) $request->input('per_page')
            : 10;

        $shipments = Shipment::query()
            ->visibleTo($user)
            ->with(['customer', 'carrier', 'lane', 'origin', 'destination'])
            ->filter($filters)
            ->paginate($perPage)
            ->withQueryString();

        $shipments->getCollection()->transform(function (Shipment $shipment) {
            $shipment->setAttribute('eta_snapshot', $this->eta->forShipment($shipment));

            return $shipment;
        });

        return view('shipments.index', [
            'shipments' => $shipments,
            'filters' => $filters,
            'perPage' => $perPage,
            'options' => $this->options(),
            'summary' => $this->filterSummary($user),
        ]);
    }

    public function create(Request $request)
    {
        Gate::authorize('create', Shipment::class);

        return view('shipments.create', [
            'shipment' => new Shipment([
                'expected_departure' => now()->addDay()->setTime(9, 0),
                'expected_arrival' => now()->addDays(15)->setTime(9, 0),
            ]),
            'options' => $this->options(),
        ]);
    }

    public function store(StoreShipmentRequest $request)
    {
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

        return redirect()
            ->route('shipments.show', $shipment)
            ->with('success', 'Shipment ' . $shipment->shipment_number . ' created.');
    }

    public function show(Request $request, Shipment $shipment)
    {
        Gate::authorize('view', $shipment);

        $shipment->load([
            'customer',
            'carrier',
            'lane',
            'origin',
            'destination',
            'items',
            'exceptions.creator',
            'exceptions.resolver',
            'events.location',
            'events.creator',
        ]);

        $events = $shipment->events;

        $mapPoints = $events
            ->filter(fn ($event) => $event->latitude !== null && $event->longitude !== null)
            ->map(fn ($event) => [
                'lat' => (float) $event->latitude,
                'lng' => (float) $event->longitude,
                'status' => $event->status,
                'status_label' => Domain::statusLabel($event->status),
                'type' => Domain::eventTypeLabel($event->event_type),
                'location' => $event->location?->name,
                'at' => $event->occurred_at->format('d M Y H:i'),
                'description' => $event->description,
                'exception' => (bool) $event->is_exception,
            ])
            ->values();

        return view('shipments.show', [
            'shipment' => $shipment,
            'eta' => $this->eta->forShipment($shipment),
            'mapPoints' => $mapPoints,
            'nextStatuses' => Domain::nextStatuses($shipment->current_status),
            'locations' => Location::where('is_active', true)->orderBy('name')->get(),
            'currentLocation' => $shipment->latestCoordinates(),
        ]);
    }

    public function edit(Shipment $shipment)
    {
        Gate::authorize('update', $shipment);

        return view('shipments.edit', [
            'shipment' => $shipment,
            'options' => $this->options(),
        ]);
    }

    public function update(UpdateShipmentRequest $request, Shipment $shipment)
    {
        Gate::authorize('update', $shipment);

        $this->shipments->update($shipment, $request->validated(), $request->user());

        return redirect()
            ->route('shipments.show', $shipment)
            ->with('success', 'Shipment updated.');
    }

    public function destroy(Request $request, Shipment $shipment)
    {
        Gate::authorize('delete', $shipment);

        $this->shipments->delete($shipment, $request->user());

        return redirect()
            ->route('shipments.index')
            ->with('success', 'Shipment ' . $shipment->shipment_number . ' archived.');
    }

    public function advance(Request $request, Shipment $shipment)
    {
        Gate::authorize('update', $shipment);

        $data = $request->validate([
            'status' => ['required', Rule::in(Domain::STATUSES)],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $this->shipments->advance($shipment, $data['status'], $request->user(), $data['note'] ?? null);

        return back()->with('success', 'Status moved to ' . Domain::statusLabel($data['status']) . '.');
    }

    public function addTracking(StoreTrackingRequest $request, Shipment $shipment)
    {
        Gate::authorize('update', $shipment);

        $this->tracking->addEvent($shipment, $request->validated(), $request->user());

        return back()->with('success', 'Tracking event recorded.');
    }

    public function addException(StoreExceptionRequest $request, Shipment $shipment)
    {
        Gate::authorize('update', $shipment);

        $this->exceptions->create($shipment, $request->validated(), $request->user());

        return back()->with('success', 'Exception raised and customer notified.');
    }

    private function validatedFilters(Request $request): array
    {
        $filters = $request->only([
            'q', 'status', 'carrier_id', 'lane_id', 'origin_location_id',
            'destination_location_id', 'delay_status', 'date_from', 'date_to',
            'view', 'sort', 'dir',
        ]);

        if (isset($filters['view']) && ! in_array($filters['view'], ['active', 'delayed', 'exceptions'], true)) {
            unset($filters['view']);
        }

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

    private function options(): array
    {
        return [
            'customers' => User::where('role', 'customer')->where('is_active', true)->orderBy('name')->get(),
            'carriers' => Carrier::where('is_active', true)->orderBy('name')->get(),
            'lanes' => Lane::orderBy('code')->get(),
            'locations' => Location::where('is_active', true)->orderBy('name')->get(),
        ];
    }

    private function filterSummary(User $user): array
    {
        $base = Shipment::query()->visibleTo($user);

        return [
            'all' => (clone $base)->count(),
            'active' => (clone $base)->where('current_status', '!=', 'DELIVERED')->count(),
            'delayed' => (clone $base)->delayed()->count(),
            'exceptions' => \App\Models\ShipmentException::whereIn('shipment_id', (clone $base)->select('id'))
                ->where('status', '!=', 'RESOLVED')
                ->count(),
        ];
    }
}
