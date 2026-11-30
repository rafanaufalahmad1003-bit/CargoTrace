@extends('layouts.app')

@section('title', 'User accounts')
@section('page_title', 'User accounts')
@section('breadcrumb', 'Administration / Users')

@section('content')
    <div class="page-head">
        <div>
            <h1>User accounts</h1>
            <div class="sub">Admins configure the platform, operators run day-to-day shipments, customers only see their own cargo.</div>
        </div>
    </div>

    <div class="card">
        <div class="card__body">
            <details class="disclosure">
                <summary>Create a user account</summary>
                <div class="disclosure__body">
                    <form method="POST" action="{{ route('admin.users.store') }}">
                        @csrf
                        <div class="form-grid form-grid--3">
                            <div class="field">
                                <label for="name">Full name <span class="req">*</span></label>
                                <input id="name" name="name" type="text" required value="{{ old('name') }}">
                            </div>
                            <div class="field">
                                <label for="email">Email <span class="req">*</span></label>
                                <input id="email" name="email" type="email" required value="{{ old('email') }}">
                            </div>
                            <div class="field">
                                <label for="role">Role <span class="req">*</span></label>
                                <select id="role" name="role" required>
                                    @foreach (\App\Support\Domain::ROLES as $role)
                                        <option value="{{ $role }}" @selected(old('role') === $role)>{{ ucfirst($role) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="field">
                                <label for="company">Company</label>
                                <input id="company" name="company" type="text" value="{{ old('company') }}">
                            </div>
                            <div class="field">
                                <label for="phone">Phone</label>
                                <input id="phone" name="phone" type="text" value="{{ old('phone') }}">
                            </div>
                            <div class="field">
                                <label for="password">Password <span class="req">*</span></label>
                                <input id="password" name="password" type="password" required minlength="8" autocomplete="new-password">
                            </div>
                            <div class="field">
                                <label class="checkline" style="margin-top: 26px;">
                                    <input type="hidden" name="is_active" value="0">
                                    <input type="checkbox" name="is_active" value="1" checked> Active
                                </label>
                            </div>
                        </div>
                        <button class="btn btn--primary mt-12" type="submit">Create account</button>
                    </form>
                </div>
            </details>
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Role</th>
                        <th>Company</th>
                        <th>Shipments</th>
                        <th>Status</th>
                        <th class="right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($users as $user)
                        @php($roleTone = ['admin' => 'red', 'operator' => 'blue', 'customer' => 'teal'][$user->role] ?? 'slate')
                        <tr>
                            <td>
                                <div class="cell-main">{{ $user->name }} @if ($user->id === auth()->id()) <span class="tag">You</span> @endif</div>
                                <div class="cell-sub">{{ $user->email }}</div>
                            </td>
                            <td><span class="pill pill--{{ $roleTone }}">{{ $user->roleLabel() }}</span></td>
                            <td class="small">{{ $user->company ?: '—' }}</td>
                            <td>{{ $user->shipments_count }}</td>
                            <td>
                                <span class="pill pill--{{ $user->is_active ? 'green' : 'slate' }}">{{ $user->is_active ? 'Active' : 'Inactive' }}</span>
                            </td>
                            <td>
                                <div class="actions">
                                    <button class="btn btn--sm btn--subtle" type="button" data-toggle-next>Edit</button>
                                    @if ($user->id !== auth()->id())
                                        <form method="POST" action="{{ route('admin.users.destroy', $user) }}"
                                              data-confirm="Deactivate {{ $user->name }}? They will be signed out and blocked at login.">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn--sm btn--danger" type="submit">Deactivate</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        <tr class="edit-row hidden">
                            <td colspan="6" style="background:#fbfdff;">
                                <form method="POST" action="{{ route('admin.users.update', $user) }}">
                                    @csrf
                                    @method('PUT')
                                    <div class="form-grid form-grid--3">
                                        <div class="field">
                                            <label>Name</label>
                                            <input type="text" name="name" value="{{ $user->name }}" required>
                                        </div>
                                        <div class="field">
                                            <label>Email</label>
                                            <input type="email" name="email" value="{{ $user->email }}" required>
                                        </div>
                                        <div class="field">
                                            <label>Role</label>
                                            <select name="role">
                                                @foreach (\App\Support\Domain::ROLES as $role)
                                                    <option value="{{ $role }}" @selected($user->role === $role)>{{ ucfirst($role) }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="field">
                                            <label>Company</label>
                                            <input type="text" name="company" value="{{ $user->company }}">
                                        </div>
                                        <div class="field">
                                            <label>Phone</label>
                                            <input type="text" name="phone" value="{{ $user->phone }}">
                                        </div>
                                        <div class="field">
                                            <label>New password</label>
                                            <input type="password" name="password" minlength="8" autocomplete="new-password" placeholder="Leave blank to keep current">
                                        </div>
                                        <div class="field">
                                            <label class="checkline" style="margin-top: 26px;">
                                                <input type="hidden" name="is_active" value="0">
                                                <input type="checkbox" name="is_active" value="1" @checked($user->is_active)> Active
                                            </label>
                                        </div>
                                    </div>
                                    <div class="flex gap-6 mt-8">
                                        <button class="btn btn--primary btn--sm" type="submit">Save account</button>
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
                if (next && next.classList.contains('edit-row')) next.classList.toggle('hidden');
            });
        });
    </script>
@endpush
