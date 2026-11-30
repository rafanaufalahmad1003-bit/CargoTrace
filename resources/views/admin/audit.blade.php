@extends('layouts.app')

@section('title', 'Audit trail')
@section('page_title', 'Audit trail')
@section('breadcrumb', 'Administration / Audit')

@section('content')
    <div class="page-head">
        <div>
            <h1>Audit trail</h1>
            <div class="sub">Every lifecycle change, configuration update and sign-in is recorded with actor, IP address and before/after metadata.</div>
        </div>
    </div>

    <div class="card">
        <form class="filter-bar" method="GET" action="{{ route('admin.audit.index') }}">
            <div class="field field--search">
                <label for="q">Search</label>
                <input id="q" name="q" type="search" value="{{ $filters['q'] ?? '' }}" placeholder="Action, entity, actor or metadata">
            </div>
            <div class="field">
                <label for="action">Action</label>
                <select id="action" name="action">
                    <option value="">All actions</option>
                    @foreach ($actions as $action)
                        <option value="{{ $action }}" @selected(($filters['action'] ?? '') === $action)>{{ $action }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="entity_type">Entity</label>
                <select id="entity_type" name="entity_type">
                    <option value="">All entities</option>
                    @foreach ($entities as $entity)
                        <option value="{{ $entity }}" @selected(($filters['entity_type'] ?? '') === $entity)>{{ $entity }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="date_from">From</label>
                <input id="date_from" name="date_from" type="date" value="{{ $filters['date_from'] ?? '' }}">
            </div>
            <div class="field">
                <label for="date_to">To</label>
                <input id="date_to" name="date_to" type="date" value="{{ $filters['date_to'] ?? '' }}">
            </div>
            <div class="flex gap-6">
                <button class="btn btn--primary" type="submit">Filter</button>
                <a class="btn btn--ghost" href="{{ route('admin.audit.index') }}">Reset</a>
            </div>
        </form>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>When</th>
                        <th>Actor</th>
                        <th>Action</th>
                        <th>Entity</th>
                        <th>Details</th>
                        <th>IP</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($logs as $log)
                        <tr>
                            <td class="nowrap small">
                                <div class="cell-main">{{ $log->created_at?->format('d M Y') }}</div>
                                <div class="cell-sub">{{ $log->created_at?->format('H:i:s') }} &middot; {{ $log->created_at?->diffForHumans() }}</div>
                            </td>
                            <td class="small">{{ $log->user?->name ?? 'System' }}</td>
                            <td><span class="pill pill--slate">{{ $log->actionLabel() }}</span></td>
                            <td class="small mono">{{ $log->entity_type }}{{ $log->entity_id ? ' #' . $log->entity_id : '' }}</td>
                            <td>
                                @if (! empty($log->meta))
                                    <details>
                                        <summary class="small" style="cursor:pointer;color:var(--navy);">View metadata</summary>
                                        <pre style="margin-top:6px;max-width:420px;">{{ json_encode($log->meta, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                                    </details>
                                @else
                                    <span class="muted small">—</span>
                                @endif
                            </td>
                            <td class="small mono">{{ $log->ip_address ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><div class="empty-state"><div class="empty-state__title">No audit entries match these filters</div></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $logs->links('partials.pagination') }}
    </div>
@endsection
