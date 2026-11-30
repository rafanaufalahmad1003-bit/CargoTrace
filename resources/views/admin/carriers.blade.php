@extends('layouts.app')

@section('title', 'Carriers')
@section('page_title', 'Carriers')
@section('breadcrumb', 'Administration / Carriers')

@section('content')
    <div class="page-head">
        <div>
            <h1>Carriers</h1>
            <div class="sub">Ocean, air, road and courier partners. Deactivate a carrier instead of deleting it when shipments already reference it.</div>
        </div>
    </div>

    <div class="card">
        <div class="card__body">
            <details class="disclosure">
                <summary>Add a carrier</summary>
                <div class="disclosure__body">
                    <form method="POST" action="{{ route('admin.carriers.store') }}">
                        @csrf
                        <div class="form-grid form-grid--3">
                            <div class="field">
                                <label for="name">Name <span class="req">*</span></label>
                                <input id="name" name="name" type="text" required value="{{ old('name') }}" placeholder="e.g. Maersk Line">
                            </div>
                            <div class="field">
                                <label for="code">Code <span class="req">*</span></label>
                                <input id="code" name="code" type="text" required maxlength="20" value="{{ old('code') }}" placeholder="MAEU">
                            </div>
                            <div class="field">
                                <label for="mode">Mode <span class="req">*</span></label>
                                <select id="mode" name="mode" required>
                                    @foreach (\App\Support\Domain::CARRIER_MODES as $mode)
                                        <option value="{{ $mode }}" @selected(old('mode') === $mode)>{{ ucfirst(strtolower($mode)) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="field">
                                <label for="contact_email">Contact email</label>
                                <input id="contact_email" name="contact_email" type="email" value="{{ old('contact_email') }}">
                            </div>
                            <div class="field">
                                <label for="tracking_url">Tracking URL</label>
                                <input id="tracking_url" name="tracking_url" type="url" value="{{ old('tracking_url') }}" placeholder="https://…">
                            </div>
                            <div class="field">
                                <label class="checkline" style="margin-top: 26px;">
                                    <input type="hidden" name="is_active" value="0">
                                    <input type="checkbox" name="is_active" value="1" checked> Active
                                </label>
                            </div>
                        </div>
                        <button class="btn btn--primary mt-12" type="submit">Create carrier</button>
                    </form>
                </div>
            </details>
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Carrier</th>
                        <th>Mode</th>
                        <th>Shipments</th>
                        <th>Contact</th>
                        <th>Status</th>
                        <th class="right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($carriers as $carrier)
                        <tr>
                            <td>
                                <div class="cell-main">{{ $carrier->name }}</div>
                                <div class="cell-sub">{{ $carrier->code }}</div>
                            </td>
                            <td><span class="tag">{{ ucfirst(strtolower($carrier->mode)) }}</span></td>
                            <td>{{ $carrier->shipments_count }}</td>
                            <td class="small">
                                {{ $carrier->contact_email ?: '—' }}
                                @if ($carrier->tracking_url)
                                    <div><a class="tiny" href="{{ $carrier->tracking_url }}" target="_blank" rel="noopener">Tracking site</a></div>
                                @endif
                            </td>
                            <td>
                                <span class="pill pill--{{ $carrier->is_active ? 'green' : 'slate' }}">
                                    {{ $carrier->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td>
                                <div class="actions">
                                    <button class="btn btn--sm btn--subtle" type="button" data-toggle-next>Edit</button>
                                    <form method="POST" action="{{ route('admin.carriers.destroy', $carrier) }}"
                                          data-confirm="Delete {{ $carrier->code }}? Deletion fails when shipments still reference it.">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn--sm btn--danger" type="submit">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <tr class="edit-row hidden">
                            <td colspan="6" style="background:#fbfdff;">
                                <form method="POST" action="{{ route('admin.carriers.update', $carrier) }}">
                                    @csrf
                                    @method('PUT')
                                    <div class="form-grid form-grid--3">
                                        <div class="field">
                                            <label>Name</label>
                                            <input type="text" name="name" value="{{ $carrier->name }}" required>
                                        </div>
                                        <div class="field">
                                            <label>Code</label>
                                            <input type="text" name="code" value="{{ $carrier->code }}" required>
                                        </div>
                                        <div class="field">
                                            <label>Mode</label>
                                            <select name="mode">
                                                @foreach (\App\Support\Domain::CARRIER_MODES as $mode)
                                                    <option value="{{ $mode }}" @selected($carrier->mode === $mode)>{{ ucfirst(strtolower($mode)) }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="field">
                                            <label>Contact email</label>
                                            <input type="email" name="contact_email" value="{{ $carrier->contact_email }}">
                                        </div>
                                        <div class="field">
                                            <label>Tracking URL</label>
                                            <input type="url" name="tracking_url" value="{{ $carrier->tracking_url }}">
                                        </div>
                                        <div class="field">
                                            <label class="checkline" style="margin-top: 26px;">
                                                <input type="hidden" name="is_active" value="0">
                                                <input type="checkbox" name="is_active" value="1" @checked($carrier->is_active)> Active
                                            </label>
                                        </div>
                                    </div>
                                    <div class="flex gap-6 mt-8">
                                        <button class="btn btn--primary btn--sm" type="submit">Save carrier</button>
                                        <button class="btn btn--ghost btn--sm" type="button" data-toggle-next>Close</button>
                                    </div>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.querySelectorAll('[data-toggle-next]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const row = btn.closest('tr');
                const next = row.nextElementSibling;
                if (next && next.classList.contains('edit-row')) {
                    next.classList.toggle('hidden');
                }
            });
        });
    </script>
@endpush
