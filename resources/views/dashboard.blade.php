@extends('layouts.app')

@section('title', 'Dashboard')
@section('page_title', 'Operations overview')
@section('breadcrumb', 'Unified network snapshot')

@section('content')
    @php
        $chartData = [
            'trend' => $trend,
            'status' => [
                'labels' => array_map(fn ($s) => \App\Support\Domain::statusLabel($s), array_keys($status_counts)),
                'values' => array_values($status_counts),
            ],
            'carriers' => [
                'labels' => $carrier_counts->pluck('label')->all(),
                'values' => $carrier_counts->pluck('count')->all(),
            ],
            'exceptionTypes' => [
                'labels' => $exception_type_counts->pluck('label')->all(),
                'values' => $exception_type_counts->pluck('count')->all(),
            ],
        ];
    @endphp

    <div class="page-head">
        <div>
            <h1>Operations overview</h1>
            <div class="sub">
                {{ now()->format('l, d F Y') }} &middot; South-East Asia &rarr; Europe, Asia &rarr; North America and SEA &rarr; Australia
                are tracked side by side on one shared network.
            </div>
        </div>
        <div class="page-actions">
            <a class="btn btn--ghost" href="{{ route('api.docs') }}">@include('partials.icon', ['name' => 'code']) REST API</a>
            @if (auth()->user()->isStaff())
                <a class="btn btn--primary" href="{{ route('shipments.create') }}">@include('partials.icon', ['name' => 'plus']) New shipment</a>
            @endif
        </div>
    </div>

    <div class="grid grid-4 mb-24">
        <div class="kpi">
            <div class="kpi__label">Active shipments</div>
            <div class="kpi__value">{{ number_format($active) }} <small>of {{ number_format($total) }}</small></div>
            <div class="kpi__hint">{{ $in_transit }} currently in transit &middot; {{ $delivered }} delivered</div>
        </div>
        <div class="kpi kpi--orange">
            <div class="kpi__label">Active delays</div>
            <div class="kpi__value">{{ number_format($delayed) }} <small>({{ $delay_rate }}%)</small></div>
            <div class="kpi__hint">Average delay {{ number_format($avg_delay, 1) }} h across delayed shipments</div>
        </div>
        <div class="kpi kpi--green">
            <div class="kpi__label">On-time delivery rate</div>
            <div class="kpi__value">{{ $on_time_rate === null ? '—' : $on_time_rate . '%' }}</div>
            <div class="kpi__hint">{{ $delivered_late }} delivered late of {{ $delivered }} delivered shipments</div>
        </div>
        <div class="kpi kpi--red">
            <div class="kpi__label">Open exceptions</div>
            <div class="kpi__value">{{ number_format($open_exceptions) }}</div>
            <div class="kpi__hint">Average resolution {{ number_format($avg_resolution, 1) }} h</div>
        </div>
    </div>

    <div class="flex-between mb-12">
        <h2 class="mb-0">Unified lanes</h2>
        <span class="muted small">Delay thresholds and lane KPIs are configurable by admins.</span>
    </div>

    <div class="grid grid-3 mb-24">
        @foreach ($lanes as $row)
            @php($lane = $row['lane'])
            <div class="card lane-card">
                <div class="lane-card__top">
                    <div class="flex items-center gap-8">
                        <span class="lane-card__code">{{ $lane->code }}</span>
                        <div>
                            <div class="lane-card__name">{{ $lane->name }}</div>
                            <div class="lane-card__meta">{{ $lane->origin_region }} &rarr; {{ $lane->destination_region }} &middot; {{ $lane->delay_threshold_hours }} h threshold</div>
                        </div>
                    </div>
                    @if (! $lane->is_active)
                        <span class="pill pill--slate">Inactive</span>
                    @endif
                </div>

                <div class="lane-stats">
                    <div class="lane-stat">
                        <b>{{ $row['total'] }}</b>
                        <span>Shipments</span>
                    </div>
                    <div class="lane-stat">
                        <b>{{ $row['delayed'] }}</b>
                        <span>Delayed</span>
                    </div>
                    <div class="lane-stat">
                        <b>{{ $row['on_time_rate'] === null ? '—' : $row['on_time_rate'] . '%' }}</b>
                        <span>On time</span>
                    </div>
                </div>

                <div class="flex-between">
                    <span class="tag">{{ $lane->kpiLabel() }}</span>
                    <a class="btn btn--sm btn--subtle" href="{{ route('shipments.index', ['lane_id' => $lane->id]) }}">
                        View lane shipments
                    </a>
                </div>

                <div class="tiny muted mt-8">
                    Avg delay {{ number_format($row['avg_delay'], 1) }} h &middot;
                    Open exceptions {{ $row['open_exceptions'] }} &middot;
                    Avg resolution {{ $row['avg_resolution'] === null ? '—' : number_format($row['avg_resolution'], 1) . ' h' }}
                </div>
            </div>
        @endforeach
    </div>

    <div class="grid grid-main mb-24">
        <div class="card">
            <div class="card__head">
                <h2>Live network map</h2>
                <span class="tag">Active shipments only</span>
            </div>
            <div class="map-box" id="route-map" role="img" aria-label="Map of active shipment routes"></div>
            <div class="map-legend">
                <span><span class="swatch" style="background:#225BA0"></span>EU lane</span>
                <span><span class="swatch" style="background:#EF973D"></span>North America lane</span>
                <span><span class="swatch" style="background:#28B2BE"></span>Australia lane</span>
                <span class="muted">Points follow the recorded tracking events.</span>
            </div>
        </div>

        <div class="card">
            <div class="card__head">
                <h2>Recent activity</h2>
                @if (auth()->user()->isStaff())
                    <a class="btn btn--sm btn--ghost" href="{{ route('admin.audit.index') }}">Audit trail</a>
                @endif
            </div>
            <div class="card__body">
                <ul class="activity-list">
                    @forelse ($activity as $item)
                        @if ($item instanceof \App\Models\AuditLog)
                            <li class="activity-item">
                                <span class="activity-item__icon">{{ mb_strtoupper(mb_substr($item->entity_type ?? 'sy', 0, 2)) }}</span>
                                <div class="activity-item__body">
                                    <div class="activity-item__title">{{ $item->actionLabel() }}</div>
                                    <div class="activity-item__meta">
                                        {{ $item->user?->name ?? 'System' }}
                                        &middot; {{ $item->created_at?->diffForHumans() }}
                                    </div>
                                </div>
                            </li>
                        @else
                            <li class="activity-item">
                                <span class="activity-item__icon">{{ mb_substr((string) $item->status, 0, 2) }}</span>
                                <div class="activity-item__body">
                                    <div class="activity-item__title">
                                        <a href="{{ route('shipments.show', $item->shipment_id) }}">{{ $item->shipment?->shipment_number }}</a>
                                        &middot; {{ \App\Support\Domain::statusLabel($item->status) }}
                                    </div>
                                    <div class="activity-item__meta">
                                        {{ $item->location?->name ?? 'In transit' }}
                                        &middot; {{ $item->occurred_at?->diffForHumans() }}
                                    </div>
                                </div>
                            </li>
                        @endif
                    @empty
                        <li class="muted small">No activity recorded yet.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>

    <div class="grid grid-3 mb-24">
        <div class="card">
            <div class="card__head"><h3>Tracking volume &middot; last 14 days</h3></div>
            <div class="card__body">
                <div class="chart-box"><canvas id="chart-trend" aria-label="Tracking events trend" role="img"></canvas></div>
            </div>
        </div>
        <div class="card">
            <div class="card__head"><h3>Shipments by status</h3></div>
            <div class="card__body">
                <div class="chart-box"><canvas id="chart-status" aria-label="Shipments by status" role="img"></canvas></div>
            </div>
        </div>
        <div class="card">
            <div class="card__head"><h3>Carrier mix</h3></div>
            <div class="card__body">
                <div class="chart-box"><canvas id="chart-carriers" aria-label="Shipments per carrier" role="img"></canvas></div>
            </div>
        </div>
    </div>

    <div class="grid grid-main-wide">
        <div class="card">
            <div class="card__head">
                <h2>Recently updated shipments</h2>
                <a class="btn btn--sm btn--ghost" href="{{ route('shipments.index') }}">All shipments</a>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Shipment</th>
                            <th>Lane</th>
                            <th>Status</th>
                            <th>ETA health</th>
                            <th class="right">Updated</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($recent as $shipment)
                            @php($eta = $shipment->eta())
                            <tr>
                                <td>
                                    <a class="cell-main" href="{{ route('shipments.show', $shipment) }}">{{ $shipment->shipment_number }}</a>
                                    <div class="cell-sub">{{ $shipment->customer?->company }} &middot; {{ $shipment->cargo_type }}</div>
                                </td>
                                <td>
                                    <span class="tag">{{ $shipment->lane?->code ?? '—' }}</span>
                                </td>
                                <td>
                                    <span class="pill pill--{{ \App\Support\Domain::statusTone($shipment->current_status) }}">
                                        {{ \App\Support\Domain::statusLabel($shipment->current_status) }}
                                    </span>
                                </td>
                                <td>
                                    @if ($eta['delivered'])
                                        <span class="pill pill--{{ $eta['is_delayed'] ? 'orange' : 'green' }}">{{ $eta['is_delayed'] ? 'Delivered late' : 'On time' }}</span>
                                    @elseif ($eta['is_delayed'])
                                        <span class="pill pill--{{ \App\Support\Domain::delayTone($eta['severity']) }}">{{ ucfirst(strtolower($eta['severity'])) }} delay</span>
                                    @else
                                        <span class="pill pill--green">On schedule</span>
                                    @endif
                                </td>
                                <td class="right muted small">{{ $shipment->updated_at?->diffForHumans() }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="muted">No shipments yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card__head">
                <h2>Open exceptions</h2>
                <span class="pill pill--red">{{ $open_exceptions }}</span>
            </div>
            <div class="card__body">
                @forelse ($open_exception_list as $exception)
                    <a class="exception-card is-{{ strtolower($exception->severity) }} mb-8" href="{{ route('shipments.show', $exception->shipment_id) }}">
                        <div class="exception-card__head">
                            <span class="exception-card__title">{{ \App\Support\Domain::exceptionTypeLabel($exception->type) }}</span>
                            <span class="pill pill--{{ \App\Support\Domain::severityTone($exception->severity) }}">{{ ucfirst(strtolower($exception->severity)) }}</span>
                        </div>
                        <div class="exception-card__desc">{{ \Illuminate\Support\Str::limit($exception->description, 92) }}</div>
                        <div class="exception-card__meta">
                            {{ $exception->shipment?->shipment_number }} &middot; detected {{ $exception->detected_at?->diffForHumans() }}
                        </div>
                    </a>
                @empty
                    <div class="empty-state">
                        @include('partials.icon', ['name' => 'check'])
                        <div class="empty-state__title">No open exceptions</div>
                        <div class="small">All lanes are currently clear.</div>
                    </div>
                @endforelse
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('vendor/chart.js/chart.umd.js') }}"></script>
    <script src="{{ asset('vendor/leaflet/leaflet.js') }}"></script>
    <script>
        window.__ctDashboard = {!! json_encode($chartData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};
        window.__ctRoutes = {!! json_encode($routes, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};
    </script>
@endpush

@push('head')
    <link rel="stylesheet" href="{{ asset('vendor/leaflet/leaflet.css') }}">
@endpush
