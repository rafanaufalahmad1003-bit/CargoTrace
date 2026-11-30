@extends('layouts.app')

@section('title', $shipment->shipment_number)
@section('page_title', 'Shipment ' . $shipment->shipment_number)
@section('breadcrumb', 'Shipments / ' . $shipment->shipment_number)

@section('content')
    @php
        $staff = auth()->user()->isStaff();
        $endpoints = [
            'origin' => [
                'name' => $shipment->origin?->name,
                'lat' => (float) $shipment->origin?->latitude,
                'lng' => (float) $shipment->origin?->longitude,
            ],
            'destination' => [
                'name' => $shipment->destination?->name,
                'lat' => (float) $shipment->destination?->latitude,
                'lng' => (float) $shipment->destination?->longitude,
            ],
        ];
        $currentIndex = array_search($shipment->current_status, \App\Support\Domain::STATUSES, true);
    @endphp

    <div class="page-head">
        <div>
            <div class="flex items-center gap-8 mb-8">
                <h1 class="mb-0">{{ $shipment->shipment_number }}</h1>
                <span class="pill pill--{{ \App\Support\Domain::statusTone($shipment->current_status) }}">
                    {{ \App\Support\Domain::statusLabel($shipment->current_status) }}
                </span>
            </div>
            <div class="sub">
                {{ $shipment->customer?->company ?: $shipment->customer?->name }}
                &middot; {{ $shipment->origin?->name }} &rarr; {{ $shipment->destination?->name }}
                &middot; {{ $shipment->lane?->name ?? 'No lane assigned' }}
                @if ($shipment->reference_number)
                    &middot; Ref {{ $shipment->reference_number }}
                @endif
            </div>
        </div>
        <div class="page-actions">
            <a class="btn btn--ghost" href="{{ route('shipments.index') }}">All shipments</a>
            @if ($staff)
                <a class="btn btn--primary" href="{{ route('shipments.edit', $shipment) }}">@include('partials.icon', ['name' => 'edit']) Edit</a>
            @endif
        </div>
    </div>

    <div class="card mb-24">
        <div class="card__body">
            <div class="stepper">
                @foreach (\App\Support\Domain::STATUSES as $status)
                    @php($index = $loop->index)
                    <div class="step {{ $index < $currentIndex ? 'is-done' : ($index === $currentIndex ? 'is-current' : '') }}">
                        <div class="step__dot">{{ $index < $currentIndex ? '✓' : $loop->iteration }}</div>
                        <div class="step__label">{{ \App\Support\Domain::statusLabel($status) }}</div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="grid grid-main">
        <div class="stack">
            <div class="card">
                <div class="card__head">
                    <h2>Route &amp; live position</h2>
                    <span class="tag">{{ $mapPoints->count() }} mapped event{{ $mapPoints->count() === 1 ? '' : 's' }}</span>
                </div>
                <div class="card__body" style="padding: 12px;">
                    <div class="map-box map-box--detail"
                         id="shipment-map"
                         data-points="{{ json_encode($mapPoints) }}"
                         data-endpoints="{{ json_encode($endpoints) }}"
                         role="img"
                         aria-label="Shipment route map"></div>
                </div>
                <div class="map-legend">
                    <span><span class="swatch" style="background:#112240"></span>Origin</span>
                    <span><span class="swatch" style="background:#28B2BE"></span>Checkpoint</span>
                    <span><span class="swatch" style="background:#368967"></span>Delivered</span>
                    <span><span class="swatch" style="background:#C64848"></span>Exception</span>
                    <span class="muted">Tile layer &copy; OpenStreetMap contributors.</span>
                </div>
            </div>

            <div class="card">
                <div class="card__head">
                    <h2>Tracking timeline</h2>
                    <span class="muted small">{{ $shipment->events->count() }} events</span>
                </div>
                <div class="card__body">
                    @if ($staff)
                        <details class="disclosure mb-16">
                            <summary>Record a tracking event</summary>
                            <div class="disclosure__body">
                                <form method="POST" action="{{ route('shipments.tracking', $shipment) }}">
                                    @csrf
                                    <div class="form-grid form-grid--3">
                                        <div class="field">
                                            <label for="event_type">Event type <span class="req">*</span></label>
                                            <select id="event_type" name="event_type" required>
                                                @foreach (\App\Support\Domain::EVENT_TYPES as $type)
                                                    <option value="{{ $type }}" @selected(old('event_type') === $type)>
                                                        {{ \App\Support\Domain::eventTypeLabel($type) }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="field">
                                            <label for="event_status">New status (optional)</label>
                                            <select id="event_status" name="status">
                                                <option value="">Keep current status</option>
                                                @foreach (\App\Support\Domain::STATUSES as $status)
                                                    <option value="{{ $status }}" @selected(old('status') === $status)>
                                                        {{ \App\Support\Domain::statusLabel($status) }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="field">
                                            <label for="occurred_at">Occurred at</label>
                                            <input id="occurred_at" name="occurred_at" type="datetime-local"
                                                   value="{{ old('occurred_at') }}">
                                            <div class="hint">Leave blank to stamp now (UTC). Future timestamps are rejected.</div>
                                        </div>
                                        <div class="field">
                                            <label for="location_id">Location</label>
                                            <select id="location_id" name="location_id">
                                                <option value="">Not specified</option>
                                                @foreach ($locations as $location)
                                                    <option value="{{ $location->id }}" @selected((string) old('location_id') === (string) $location->id)>
                                                        {{ $location->code }} — {{ $location->name }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="field">
                                            <label for="latitude">Latitude</label>
                                            <input id="latitude" name="latitude" type="number" step="0.000001" min="-90" max="90" value="{{ old('latitude') }}">
                                        </div>
                                        <div class="field">
                                            <label for="longitude">Longitude</label>
                                            <input id="longitude" name="longitude" type="number" step="0.000001" min="-180" max="180" value="{{ old('longitude') }}">
                                        </div>
                                        <div class="field field--full">
                                            <label for="event_description">Description <span class="req">*</span></label>
                                            <input id="event_description" name="description" type="text" required maxlength="1000"
                                                   value="{{ old('description') }}" placeholder="What happened at this point?">
                                        </div>
                                        <div class="field field--full">
                                            <label class="checkline">
                                                <input type="checkbox" name="is_exception" value="1" @checked(old('is_exception'))>
                                                Flag this event as an exception
                                            </label>
                                        </div>
                                    </div>
                                    <button class="btn btn--teal mt-12" type="submit">Save event</button>
                                </form>
                            </div>
                        </details>
                    @endif

                    <ul class="timeline">
                        @foreach ($shipment->events->reverse() as $event)
                            <li class="timeline__item">
                                <span class="timeline__dot {{ $event->is_exception ? 'is-red' : 'is-' . \App\Support\Domain::statusTone($event->status) }}"></span>
                                <div class="timeline__when">{{ $event->occurred_at?->format('d M Y, H:i') }} &middot; {{ $event->occurred_at?->diffForHumans() }}</div>
                                <div class="timeline__title">
                                    {{ \App\Support\Domain::eventTypeLabel($event->event_type) }}
                                    <span class="pill pill--{{ \App\Support\Domain::statusTone($event->status) }}">{{ \App\Support\Domain::statusLabel($event->status) }}</span>
                                    @if ($event->is_exception)
                                        <span class="pill pill--red">Exception</span>
                                    @endif
                                </div>
                                <div class="timeline__desc">{{ $event->description }}</div>
                                <div class="timeline__meta">
                                    {{ $event->location?->name ?? 'Location not specified' }}
                                    @if ($event->latitude !== null)
                                        &middot; {{ number_format((float) $event->latitude, 4) }}, {{ number_format((float) $event->longitude, 4) }}
                                    @endif
                                    &middot; {{ $event->creator?->name ?? 'System' }}
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>

            <div class="card">
                <div class="card__head">
                    <h2>Exceptions</h2>
                    <span class="muted small">{{ $shipment->exceptions->count() }} total</span>
                </div>
                <div class="card__body">
                    @if ($staff)
                        <details class="disclosure mb-16">
                            <summary>Raise an exception</summary>
                            <div class="disclosure__body">
                                <form method="POST" action="{{ route('shipments.exceptions.store', $shipment) }}">
                                    @csrf
                                    <div class="form-grid">
                                        <div class="field">
                                            <label for="exception_type">Type <span class="req">*</span></label>
                                            <select id="exception_type" name="type" required>
                                                @foreach (\App\Support\Domain::EXCEPTION_TYPES as $type)
                                                    <option value="{{ $type }}">{{ \App\Support\Domain::exceptionTypeLabel($type) }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="field">
                                            <label for="severity">Severity <span class="req">*</span></label>
                                            <select id="severity" name="severity" required>
                                                @foreach (\App\Support\Domain::SEVERITIES as $severity)
                                                    <option value="{{ $severity }}" @selected($severity === 'MEDIUM')>{{ ucfirst(strtolower($severity)) }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="field">
                                            <label for="detected_at">Detected at</label>
                                            <input id="detected_at" name="detected_at" type="datetime-local" value="{{ old('detected_at') }}">
                                            <div class="hint">Leave blank to stamp now (UTC).</div>
                                        </div>
                                        <div class="field field--full">
                                            <label for="exception_description">Description <span class="req">*</span></label>
                                            <textarea id="exception_description" name="description" rows="2" required placeholder="What is holding the shipment?"></textarea>
                                        </div>
                                    </div>
                                    <button class="btn btn--teal mt-12" type="submit">Raise exception &amp; notify customer</button>
                                </form>
                            </div>
                        </details>
                    @endif

                    @forelse ($shipment->exceptions as $exception)
                        <div class="exception-card is-{{ strtolower($exception->severity) }} {{ $exception->status === 'RESOLVED' ? 'is-resolved' : '' }}">
                            <div class="exception-card__head">
                                <div>
                                    <span class="exception-card__title">{{ \App\Support\Domain::exceptionTypeLabel($exception->type) }}</span>
                                    <span class="pill pill--{{ \App\Support\Domain::severityTone($exception->severity) }}">{{ ucfirst(strtolower($exception->severity)) }}</span>
                                    <span class="pill pill--{{ $exception->status === 'RESOLVED' ? 'green' : ($exception->status === 'INVESTIGATING' ? 'orange' : 'red') }}">
                                        {{ \App\Support\Domain::exceptionStatusLabel($exception->status) }}
                                    </span>
                                </div>
                                <span class="exception-card__meta">Detected {{ $exception->detected_at?->format('d M Y H:i') }}</span>
                            </div>
                            <div class="exception-card__desc">{{ $exception->description }}</div>
                            <div class="exception-card__meta">
                                Raised by {{ $exception->creator?->name ?? 'System' }}
                                @if ($exception->resolved_at)
                                    &middot; Resolved {{ $exception->resolved_at?->format('d M Y H:i') }}
                                    by {{ $exception->resolver?->name ?? '—' }}
                                    ({{ number_format((float) $exception->resolutionHours(), 1) }} h)
                                @endif
                            </div>
                            @if ($exception->resolution_notes)
                                <div class="exception-card__desc"><strong>Resolution:</strong> {{ $exception->resolution_notes }}</div>
                            @endif

                            @can('update', $exception)
                                <details class="disclosure mt-12">
                                    <summary>Update this exception</summary>
                                    <div class="disclosure__body">
                                        <form method="POST" action="{{ route('exceptions.update', $exception) }}">
                                            @csrf
                                            @method('PATCH')
                                            <div class="form-grid form-grid--3">
                                                <div class="field">
                                                    <label>Status</label>
                                                    <select name="status" required>
                                                        @foreach (\App\Support\Domain::EXCEPTION_STATUSES as $status)
                                                            <option value="{{ $status }}" @selected($exception->status === $status)>
                                                                {{ \App\Support\Domain::exceptionStatusLabel($status) }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="field">
                                                    <label>Severity</label>
                                                    <select name="severity">
                                                        @foreach (\App\Support\Domain::SEVERITIES as $severity)
                                                            <option value="{{ $severity }}" @selected($exception->severity === $severity)>
                                                                {{ ucfirst(strtolower($severity)) }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="field field--full">
                                                    <label>Resolution notes</label>
                                                    <textarea name="resolution_notes" rows="2" placeholder="Required when resolving">{{ old('resolution_notes') }}</textarea>
                                                </div>
                                            </div>
                                            <button class="btn btn--primary btn--sm mt-8" type="submit">Save exception</button>
                                        </form>
                                    </div>
                                </details>
                            @endcan
                        </div>
                    @empty
                        <div class="empty-state">
                            @include('partials.icon', ['name' => 'check'])
                            <div class="empty-state__title">No exceptions recorded</div>
                            <div class="small">This shipment has run without reported incidents.</div>
                        </div>
                    @endforelse
                </div>
            </div>

            @if ($shipment->items->isNotEmpty())
                <div class="card">
                    <div class="card__head"><h2>Line items</h2></div>
                    <div class="table-wrap">
                        <table class="table table--compact">
                            <thead>
                                <tr><th>Description</th><th>Qty</th><th>Weight</th><th>Volume</th><th>HS code</th></tr>
                            </thead>
                            <tbody>
                                @foreach ($shipment->items as $item)
                                    <tr>
                                        <td>{{ $item->description }}</td>
                                        <td>{{ $item->quantity }}</td>
                                        <td>{{ number_format((float) $item->weight_kg, 1) }} kg</td>
                                        <td>{{ number_format((float) $item->volume_m3, 2) }} m&sup3;</td>
                                        <td>{{ $item->hs_code ?: '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </div>

        <div class="stack">
            <div class="card">
                <div class="card__head"><h2>Shipment facts</h2></div>
                <div class="card__body">
                    <dl class="detail-list">
                        <div>
                            <dt>Customer</dt>
                            <dd>{{ $shipment->customer?->name }}<br><span class="muted small">{{ $shipment->customer?->company }}</span></dd>
                        </div>
                        <div>
                            <dt>Carrier</dt>
                            <dd>{{ $shipment->carrier?->name }}<br><span class="muted small">{{ $shipment->carrier?->code }} &middot; {{ ucfirst(strtolower((string) $shipment->carrier?->mode)) }}</span></dd>
                        </div>
                        <div>
                            <dt>Lane</dt>
                            <dd>{{ $shipment->lane?->code ?? '—' }}<br><span class="muted small">{{ $shipment->lane?->name }}</span></dd>
                        </div>
                        <div>
                            <dt>Cargo</dt>
                            <dd>{{ $shipment->cargo_type }}<br><span class="muted small">{{ number_format((float) $shipment->weight_kg, 1) }} kg &middot; {{ number_format((float) $shipment->volume_m3, 2) }} m&sup3;</span></dd>
                        </div>
                        <div>
                            <dt>Origin</dt>
                            <dd>{{ $shipment->origin?->code }}<br><span class="muted small">{{ $shipment->origin?->name }}, {{ $shipment->origin?->country }}</span></dd>
                        </div>
                        <div>
                            <dt>Destination</dt>
                            <dd>{{ $shipment->destination?->code }}<br><span class="muted small">{{ $shipment->destination?->name }}, {{ $shipment->destination?->country }}</span></dd>
                        </div>
                        <div>
                            <dt>Expected departure</dt>
                            <dd>{{ $shipment->expected_departure?->format('d M Y H:i') }}</dd>
                        </div>
                        <div>
                            <dt>Expected arrival</dt>
                            <dd>{{ $shipment->expected_arrival?->format('d M Y H:i') }}</dd>
                        </div>
                        <div>
                            <dt>Actual departure</dt>
                            <dd>{{ $shipment->actual_departure?->format('d M Y H:i') ?? 'Not departed yet' }}</dd>
                        </div>
                        <div>
                            <dt>Delivered</dt>
                            <dd>{{ $shipment->delivered_at?->format('d M Y H:i') ?? 'Pending' }}</dd>
                        </div>
                    </dl>

                    @if ($shipment->notes)
                        <hr>
                        <div class="small"><strong>Notes:</strong> {{ $shipment->notes }}</div>
                    @endif
                </div>
            </div>

            <div class="card">
                <div class="card__head">
                    <h2>ETA intelligence</h2>
                    <span class="tag">{{ strtoupper($eta['reference_source'] ?? 'expected') }} based</span>
                </div>
                <div class="card__body">
                    <div class="eta-panel">
                        <div class="flex-between">
                            <div>
                                <div class="eta-panel__label">{{ $eta['delivered'] ? 'Delivered' : 'Current estimate' }}</div>
                                <div class="eta-panel__value">
                                    @if ($eta['delivered'])
                                        {{ $eta['delivered_at'] ? \Illuminate\Support\Carbon::parse($eta['delivered_at'])->format('d M H:i') : '—' }}
                                    @else
                                        {{ $eta['estimated_at'] ? \Illuminate\Support\Carbon::parse($eta['estimated_at'])->format('d M H:i') : '—' }}
                                    @endif
                                </div>
                            </div>
                            <span class="pill pill--{{ $eta['delivered'] ? ($eta['is_delayed'] ? 'orange' : 'green') : ($eta['is_delayed'] ? \App\Support\Domain::delayTone($eta['severity']) : 'green') }}">
                                @if ($eta['delivered'])
                                    {{ $eta['is_delayed'] ? 'Late delivery' : 'On time' }}
                                @elseif ($eta['is_delayed'])
                                    {{ $eta['severity'] }} delay
                                @else
                                    On schedule
                                @endif
                            </span>
                        </div>

                        <div class="flex gap-16 mt-12 small">
                            <div>
                                <div class="eta-panel__label">Delay</div>
                                <strong>{{ $eta['delay_hours'] === null ? '—' : number_format((float) $eta['delay_hours'], 1) . ' h' }}</strong>
                            </div>
                            <div>
                                <div class="eta-panel__label">Lane threshold</div>
                                <strong>{{ $eta['lane_threshold_hours'] }} h</strong>
                            </div>
                            <div>
                                <div class="eta-panel__label">Threshold status</div>
                                <strong>{{ $eta['breaches_lane_threshold'] ? 'Breached' : 'Within limit' }}</strong>
                            </div>
                        </div>

                        <div class="meter {{ $eta['severity'] === 'HIGH' ? 'is-red' : ($eta['severity'] === 'MEDIUM' ? 'is-orange' : '') }}">
                            <span style="width: {{ $eta['delivered'] ? 100 : $shipment->progressPercent() }}%"></span>
                        </div>

                        <div class="eta-explain">{{ $eta['explanation'] }}</div>
                    </div>
                </div>
            </div>

            <div class="card" data-weather data-lat="{{ $currentLocation['latitude'] ?? '' }}" data-lng="{{ $currentLocation['longitude'] ?? '' }}">
                <div class="card__head">
                    <h2>Weather at current position</h2>
                    <span class="tag">Open-Meteo</span>
                </div>
                <div class="card__body">
                    <div data-weather-body>
                        <div class="muted small">Loading live conditions…</div>
                    </div>
                    @if (! $currentLocation)
                        <div class="tiny muted mt-8">No coordinates recorded yet; weather starts once the shipment has a mapped event.</div>
                    @endif
                </div>
            </div>

            @if ($staff)
                <div class="card">
                    <div class="card__head"><h2>Operations</h2></div>
                    <div class="card__body">
                        @if (! empty($nextStatuses))
                            <form method="POST" action="{{ route('shipments.advance', $shipment) }}">
                                @csrf
                                <div class="field mb-12">
                                    <label for="advance_note">Transition note (optional)</label>
                                    <input id="advance_note" name="note" type="text" maxlength="500" placeholder="Context for the status change">
                                </div>
                                <div class="flex wrap gap-6">
                                    @foreach ($nextStatuses as $status)
                                        <button class="btn btn--{{ $status === 'DELIVERED' ? 'success' : 'primary' }}"
                                                type="submit" name="status" value="{{ $status }}">
                                            Move to {{ \App\Support\Domain::statusLabel($status) }}
                                        </button>
                                    @endforeach
                                </div>
                                <div class="hint mt-8">Transitions are validated server-side; DELIVERED is terminal.</div>
                            </form>
                        @else
                            <div class="alert alert--info mb-0">
                                @include('partials.icon', ['name' => 'check'])
                                <div>This shipment is delivered. The lifecycle is complete.</div>
                            </div>
                        @endif

                        @can('delete', $shipment)
                            <hr>
                            <form method="POST" action="{{ route('shipments.destroy', $shipment) }}"
                                  data-confirm="Archive {{ $shipment->shipment_number }}? It disappears from lists but stays in the audit trail.">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn--danger btn--block" type="submit">
                                    @include('partials.icon', ['name' => 'trash']) Archive shipment
                                </button>
                            </form>
                        @endcan
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection

@push('head')
    <link rel="stylesheet" href="{{ asset('vendor/leaflet/leaflet.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('vendor/leaflet/leaflet.js') }}"></script>
@endpush
