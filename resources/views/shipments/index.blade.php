@extends('layouts.app')

@section('title', 'Shipments')
@section('page_title', 'Shipments')
@section('breadcrumb', 'Search, filter and track every consignment')

@section('content')
    <div class="page-head">
        <div>
            <h1>Shipments</h1>
            <div class="sub">
                One list for every lane. Delays are calculated from the current estimate against the expected arrival
                and checked against each lane's threshold.
            </div>
        </div>
        <div class="page-actions">
            @if (auth()->user()->isStaff())
                <a class="btn btn--primary" href="{{ route('shipments.create') }}">@include('partials.icon', ['name' => 'plus']) New shipment</a>
            @endif
        </div>
    </div>

    <div class="chips mb-16">
        <a class="chip {{ empty($filters['view']) && empty($filters['status']) && empty($filters['delay_status']) ? 'is-active' : '' }}"
           href="{{ route('shipments.index') }}">All <b>{{ $summary['all'] }}</b></a>
        <a class="chip {{ ($filters['view'] ?? '') === 'active' ? 'is-active' : '' }}"
           href="{{ route('shipments.index', ['view' => 'active']) }}">Active <b>{{ $summary['active'] }}</b></a>
        <a class="chip {{ ($filters['view'] ?? '') === 'delayed' || ($filters['delay_status'] ?? '') === 'delayed' ? 'is-active' : '' }}"
           href="{{ route('shipments.index', ['view' => 'delayed']) }}">Delayed <b>{{ $summary['delayed'] }}</b></a>
        <a class="chip {{ ($filters['view'] ?? '') === 'exceptions' ? 'is-active' : '' }}"
           href="{{ route('shipments.index', ['view' => 'exceptions']) }}">Open exceptions <b>{{ $summary['exceptions'] }}</b></a>
    </div>

    <div class="card">
        <form class="filter-bar" method="GET" action="{{ route('shipments.index') }}">
            @if (! empty($filters['view']))
                <input type="hidden" name="view" value="{{ $filters['view'] }}">
            @endif

            <div class="field field--search">
                <label for="q">Search</label>
                <input id="q" name="q" type="search" value="{{ $filters['q'] ?? '' }}"
                       placeholder="Shipment no, reference, customer or port">
            </div>

            <div class="field">
                <label for="status">Status</label>
                <select id="status" name="status">
                    <option value="">Any status</option>
                    @foreach (\App\Support\Domain::STATUSES as $status)
                        <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>
                            {{ \App\Support\Domain::statusLabel($status) }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="field">
                <label for="lane_id">Lane</label>
                <select id="lane_id" name="lane_id">
                    <option value="">All lanes</option>
                    @foreach ($options['lanes'] as $lane)
                        <option value="{{ $lane->id }}" @selected((string) ($filters['lane_id'] ?? '') === (string) $lane->id)>
                            {{ $lane->code }} &middot; {{ $lane->origin_region }}→{{ $lane->destination_region }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="field">
                <label for="carrier_id">Carrier</label>
                <select id="carrier_id" name="carrier_id">
                    <option value="">All carriers</option>
                    @foreach ($options['carriers'] as $carrier)
                        <option value="{{ $carrier->id }}" @selected((string) ($filters['carrier_id'] ?? '') === (string) $carrier->id)>
                            {{ $carrier->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="field">
                <label for="date_from">Departure from</label>
                <input id="date_from" name="date_from" type="date" value="{{ $filters['date_from'] ?? '' }}">
            </div>

            <div class="field">
                <label for="date_to">Departure to</label>
                <input id="date_to" name="date_to" type="date" value="{{ $filters['date_to'] ?? '' }}">
            </div>

            <div class="field" style="max-width: 96px;">
                <label for="per_page">Rows</label>
                <select id="per_page" name="per_page">
                    @foreach ([10, 15, 25, 50] as $size)
                        <option value="{{ $size }}" @selected($perPage === $size)>{{ $size }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex gap-6">
                <button class="btn btn--primary" type="submit">Apply</button>
                <a class="btn btn--ghost" href="{{ route('shipments.index') }}">Reset</a>
            </div>
        </form>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Shipment</th>
                        <th>Customer</th>
                        <th>Route</th>
                        <th>Lane</th>
                        <th>ETA health</th>
                        <th>Status</th>
                        <th class="right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($shipments as $shipment)
                        @php
                            $eta = $shipment->eta_snapshot;
                            $destinationAt = $eta['delivered'] ? $eta['delivered_at'] : ($eta['estimated_at'] ?? $eta['expected_at']);
                            $destinationAt = $destinationAt ? \Illuminate\Support\Carbon::parse($destinationAt)->format('d M Y H:i') : '—';
                        @endphp
                        <tr>
                            <td>
                                <a class="cell-main" href="{{ route('shipments.show', $shipment) }}">{{ $shipment->shipment_number }}</a>
                                <div class="cell-sub">
                                    {{ $shipment->reference_number ?: 'No reference' }} &middot; {{ $shipment->cargo_type }}
                                </div>
                            </td>
                            <td>
                                <div class="cell-main">{{ $shipment->customer?->company ?: $shipment->customer?->name }}</div>
                                <div class="cell-sub">{{ $shipment->carrier?->name }}</div>
                            </td>
                            <td>
                                <div class="cell-main">{{ $shipment->origin?->code }} &rarr; {{ $shipment->destination?->code }}</div>
                                <div class="cell-sub">{{ $shipment->origin?->name }} &middot; {{ $shipment->destination?->name }}</div>
                            </td>
                            <td><span class="tag">{{ $shipment->lane?->code ?? '—' }}</span></td>
                            <td>
                                @if ($eta['delivered'])
                                    <span class="pill pill--{{ $eta['is_delayed'] ? 'orange' : 'green' }}">
                                        {{ $eta['is_delayed'] ? 'Delivered late' : 'On time' }}
                                    </span>
                                    <div class="cell-sub">{{ $destinationAt }}</div>
                                @elseif ($eta['is_delayed'])
                                    <span class="pill pill--{{ \App\Support\Domain::delayTone($eta['severity']) }}">
                                        {{ ucfirst(strtolower($eta['severity'])) }} &middot; +{{ number_format($eta['delay_hours'] ?? 0, 1) }} h
                                    </span>
                                    <div class="cell-sub">ETA {{ $destinationAt }}</div>
                                @else
                                    <span class="pill pill--green">On schedule</span>
                                    <div class="cell-sub">ETA {{ $destinationAt }}</div>
                                @endif
                            </td>
                            <td>
                                <span class="pill pill--{{ \App\Support\Domain::statusTone($shipment->current_status) }}">
                                    {{ \App\Support\Domain::statusLabel($shipment->current_status) }}
                                </span>
                            </td>
                            <td>
                                <div class="actions">
                                    <a class="btn btn--sm btn--ghost" href="{{ route('shipments.show', $shipment) }}">View</a>
                                    @if (auth()->user()->isStaff())
                                        <a class="btn btn--sm btn--subtle" href="{{ route('shipments.edit', $shipment) }}">Edit</a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <div class="empty-state">
                                    @include('partials.icon', ['name' => 'search'])
                                    <div class="empty-state__title">No shipments match these filters</div>
                                    <div class="small">Try a different lane, status or date range.</div>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $shipments->links('partials.pagination') }}
    </div>
@endsection
