@extends('layouts.app')

@section('title', 'Locations')
@section('page_title', 'Locations')
@section('breadcrumb', 'Administration / Locations')

@section('content')
    <div class="page-head">
        <div>
            <h1>Locations</h1>
            <div class="sub">Ports, airports, cities and warehouses used as shipment origins, destinations and tracking checkpoints.</div>
        </div>
    </div>

    <div class="card mb-16">
        <form class="filter-bar" method="GET" action="{{ route('admin.locations.index') }}">
            <div class="field field--search">
                <label for="q">Search</label>
                <input id="q" name="q" type="search" value="{{ $search }}" placeholder="Name, code or country">
            </div>
            <div class="flex gap-6">
                <button class="btn btn--primary" type="submit">Search</button>
                <a class="btn btn--ghost" href="{{ route('admin.locations.index') }}">Reset</a>
            </div>
        </form>

        <div class="card__body" style="padding-top: 16px;">
            <details class="disclosure">
                <summary>Add a location</summary>
                <div class="disclosure__body">
                    <form method="POST" action="{{ route('admin.locations.store') }}">
                        @csrf
                        <div class="form-grid form-grid--3">
                            <div class="field">
                                <label for="code">UN/LOCODE or code <span class="req">*</span></label>
                                <input id="code" name="code" type="text" required maxlength="10" placeholder="NLRTM">
                            </div>
                            <div class="field">
                                <label for="lname">Name <span class="req">*</span></label>
                                <input id="lname" name="name" type="text" required placeholder="Port of Rotterdam">
                            </div>
                            <div class="field">
                                <label for="country">Country <span class="req">*</span></label>
                                <input id="country" name="country" type="text" required placeholder="Netherlands">
                            </div>
                            <div class="field">
                                <label for="region">Region <span class="req">*</span></label>
                                <input id="region" name="region" type="text" required maxlength="40" placeholder="EUROPE">
                            </div>
                            <div class="field">
                                <label for="ltype">Type <span class="req">*</span></label>
                                <select id="ltype" name="type" required>
                                    @foreach (['PORT', 'AIRPORT', 'CITY', 'WAREHOUSE'] as $type)
                                        <option value="{{ $type }}">{{ ucfirst(strtolower($type)) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="field">
                                <label for="timezone">Timezone</label>
                                <input id="timezone" name="timezone" type="text" placeholder="Europe/Amsterdam">
                            </div>
                            <div class="field">
                                <label for="latitude">Latitude <span class="req">*</span></label>
                                <input id="latitude" name="latitude" type="number" step="0.000001" min="-90" max="90" required placeholder="51.9486">
                            </div>
                            <div class="field">
                                <label for="longitude">Longitude <span class="req">*</span></label>
                                <input id="longitude" name="longitude" type="number" step="0.000001" min="-180" max="180" required placeholder="4.1390">
                            </div>
                            <div class="field">
                                <label class="checkline" style="margin-top: 26px;">
                                    <input type="hidden" name="is_active" value="0">
                                    <input type="checkbox" name="is_active" value="1" checked> Active
                                </label>
                            </div>
                        </div>
                        <button class="btn btn--primary mt-12" type="submit">Create location</button>
                    </form>
                </div>
            </details>
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Location</th>
                        <th>Region</th>
                        <th>Type</th>
                        <th>Coordinates</th>
                        <th>Departures</th>
                        <th>Status</th>
                        <th class="right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($locations as $location)
                        <tr>
                            <td>
                                <div class="cell-main">{{ $location->code }} — {{ $location->name }}</div>
                                <div class="cell-sub">{{ $location->country }}</div>
                            </td>
                            <td><span class="tag">{{ $location->region }}</span></td>
                            <td>{{ ucfirst(strtolower($location->type)) }}</td>
                            <td class="small mono">{{ number_format((float) $location->latitude, 4) }}, {{ number_format((float) $location->longitude, 4) }}</td>
                            <td>{{ $location->origin_shipments_count ?? $location->originShipments()->count() }}</td>
                            <td>
                                <span class="pill pill--{{ $location->is_active ? 'green' : 'slate' }}">
                                    {{ $location->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td>
                                <div class="actions">
                                    <button class="btn btn--sm btn--subtle" type="button" data-toggle-next>Edit</button>
                                    <form method="POST" action="{{ route('admin.locations.destroy', $location) }}"
                                          data-confirm="Delete {{ $location->code }}? Referenced locations cannot be deleted.">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn--sm btn--danger" type="submit">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <tr class="edit-row hidden">
                            <td colspan="7" style="background:#fbfdff;">
                                <form method="POST" action="{{ route('admin.locations.update', $location) }}">
                                    @csrf
                                    @method('PUT')
                                    <div class="form-grid form-grid--3">
                                        <div class="field">
                                            <label>Code</label>
                                            <input type="text" name="code" value="{{ $location->code }}" required maxlength="10">
                                        </div>
                                        <div class="field">
                                            <label>Name</label>
                                            <input type="text" name="name" value="{{ $location->name }}" required>
                                        </div>
                                        <div class="field">
                                            <label>Country</label>
                                            <input type="text" name="country" value="{{ $location->country }}" required>
                                        </div>
                                        <div class="field">
                                            <label>Region</label>
                                            <input type="text" name="region" value="{{ $location->region }}" required maxlength="40">
                                        </div>
                                        <div class="field">
                                            <label>Type</label>
                                            <select name="type">
                                                @foreach (['PORT', 'AIRPORT', 'CITY', 'WAREHOUSE'] as $type)
                                                    <option value="{{ $type }}" @selected($location->type === $type)>{{ ucfirst(strtolower($type)) }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="field">
                                            <label>Timezone</label>
                                            <input type="text" name="timezone" value="{{ $location->timezone }}">
                                        </div>
                                        <div class="field">
                                            <label>Latitude</label>
                                            <input type="number" step="0.000001" min="-90" max="90" name="latitude" value="{{ $location->latitude }}" required>
                                        </div>
                                        <div class="field">
                                            <label>Longitude</label>
                                            <input type="number" step="0.000001" min="-180" max="180" name="longitude" value="{{ $location->longitude }}" required>
                                        </div>
                                        <div class="field">
                                            <label class="checkline" style="margin-top: 26px;">
                                                <input type="hidden" name="is_active" value="0">
                                                <input type="checkbox" name="is_active" value="1" @checked($location->is_active)> Active
                                            </label>
                                        </div>
                                    </div>
                                    <div class="flex gap-6 mt-8">
                                        <button class="btn btn--primary btn--sm" type="submit">Save location</button>
                                        <button class="btn btn--ghost btn--sm" type="button" data-toggle-next>Close</button>
                                    </div>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7"><div class="empty-state"><div class="empty-state__title">No locations match your search</div></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $locations->links('partials.pagination') }}
    </div>
@endsection

@push('scripts')
    <script>
        document.querySelectorAll('[data-toggle-next]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const row = btn.closest('tr');
                const next = row.nextElementSibling;
                if (next && next.classList.contains('edit-row')) next.classList.toggle('hidden');
            });
        });
    </script>
@endpush
