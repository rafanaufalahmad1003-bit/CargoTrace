@extends('layouts.app')

@section('title', 'Lanes & delay rules')
@section('page_title', 'Lanes & delay rules')
@section('breadcrumb', 'Administration / Lanes')

@section('content')
    <div class="page-head">
        <div>
            <h1>Lanes &amp; delay rules</h1>
            <div class="sub">
                Each lane carries its own delay threshold, primary KPI and focus exception. Changing a threshold immediately
                reclassifies which shipments breach the lane rule.
            </div>
        </div>
    </div>

    <div class="alert alert--info">
        @include('partials.icon', ['name' => 'check'])
        <div>
            <strong>Severity bands:</strong> 0&ndash;6 h low, &gt;6&ndash;24 h medium, &gt;24 h high.
            The lane threshold flags whether a delay breaches the agreed service level for that trade lane.
        </div>
    </div>

    <div class="grid grid-2">
        @foreach ($lanes as $lane)
            <div class="card">
                <div class="card__head">
                    <div class="flex items-center gap-8">
                        <span class="lane-card__code">{{ $lane->code }}</span>
                        <div>
                            <h2 class="mb-0">{{ $lane->name }}</h2>
                            <div class="tiny muted">{{ $lane->origin_region }} &rarr; {{ $lane->destination_region }} &middot; {{ $lane->shipments_count }} shipments</div>
                        </div>
                    </div>
                    <span class="pill pill--{{ $lane->is_active ? 'green' : 'slate' }}">{{ $lane->is_active ? 'Active' : 'Inactive' }}</span>
                </div>
                <div class="card__body">
                    @if ($lane->description)
                        <p class="small muted">{{ $lane->description }}</p>
                    @endif

                    <div class="flex gap-8 mb-16 wrap">
                        <span class="tag">KPI: {{ $lane->kpiLabel() }}</span>
                        <span class="tag">Threshold: {{ $lane->delay_threshold_hours }} h</span>
                        @if ($lane->focus_exception)
                            <span class="tag">Focus: {{ \App\Support\Domain::exceptionTypeLabel($lane->focus_exception) }}</span>
                        @endif
                    </div>

                    <form method="POST" action="{{ route('admin.lanes.update', $lane) }}">
                        @csrf
                        @method('PUT')
                        <div class="form-grid">
                            <div class="field">
                                <label>Delay threshold (hours)</label>
                                <input type="number" name="delay_threshold_hours" min="1" max="168" required value="{{ old('delay_threshold_hours', $lane->delay_threshold_hours) }}">
                            </div>
                            <div class="field">
                                <label>Primary KPI</label>
                                <select name="kpi" required>
                                    @foreach (\App\Support\Domain::KPI_LABELS as $key => $label)
                                        <option value="{{ $key }}" @selected($lane->kpi === $key)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="field">
                                <label>Focus exception</label>
                                <select name="focus_exception">
                                    <option value="">No specific focus</option>
                                    @foreach (\App\Support\Domain::EXCEPTION_TYPES as $type)
                                        <option value="{{ $type }}" @selected($lane->focus_exception === $type)>
                                            {{ \App\Support\Domain::exceptionTypeLabel($type) }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="field">
                                <label class="checkline" style="margin-top: 26px;">
                                    <input type="hidden" name="is_active" value="0">
                                    <input type="checkbox" name="is_active" value="1" @checked($lane->is_active)> Lane active
                                </label>
                            </div>
                            <div class="field field--full">
                                <label>Description</label>
                                <textarea name="description" rows="2">{{ old('description', $lane->description) }}</textarea>
                            </div>
                        </div>
                        <button class="btn btn--primary mt-12" type="submit">Save lane configuration</button>
                    </form>
                </div>
            </div>
        @endforeach
    </div>
@endsection
