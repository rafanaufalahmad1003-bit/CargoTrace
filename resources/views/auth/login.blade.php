@extends('layouts.guest')

@section('title', 'Sign in')

@section('body')
    <div class="auth-page">
        <section class="auth-brand">
            <div>
                <div class="auth-brand__logo">
                    <span class="brand-mark" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="#062a33" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M3 7h11v9H3z"/><path d="M14 10h4l3 3v3h-7z"/><circle cx="7" cy="18" r="2"/><circle cx="17.5" cy="18" r="2"/>
                        </svg>
                    </span>
                    CargoTrace
                </div>

                <h1>One control tower for every shipment.</h1>
                <p class="lead">
                    Global visibility and tracking for ocean, air and road freight across South-East Asia,
                    Europe, North America and Australia &mdash; on a single network, with one shared timeline.
                </p>

                <ul class="auth-features">
                    <li><span class="tick">&#10003;</span> Unified lanes: SEA&nbsp;&rarr;&nbsp;Europe, Asia&nbsp;&rarr;&nbsp;North America and SEA&nbsp;&rarr;&nbsp;Australia in one workspace.</li>
                    <li><span class="tick">&#10003;</span> Rule-based delay detection with automatic severity bands and lane thresholds.</li>
                    <li><span class="tick">&#10003;</span> Exception workflow: customs holds, weather delays, documentation issues, resolution notes.</li>
                    <li><span class="tick">&#10003;</span> Live map, event timeline, KPI dashboard and a documented REST API.</li>
                </ul>
            </div>

            <div class="auth-brand__foot">
                CargoTrace &middot; Web Programming 2 final project.<br>
                Authorized users only. Every action on this platform is recorded in the audit trail.
            </div>
        </section>

        <section class="auth-side">
            <div class="auth-card">
                <h2>Sign in</h2>
                <p class="sub">Use your CargoTrace staff or customer account.</p>

                @if ($errors->any())
                    <div class="alert alert--error" role="alert">
                        @include('partials.icon', ['name' => 'alert'])
                        <div>
                            {{ $errors->first() }}
                        </div>
                    </div>
                @endif

                <form method="POST" action="{{ route('login.store') }}" autocomplete="on">
                    @csrf

                    <div class="field mb-16">
                        <label for="email">Email address</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}"
                               class="@error('email') is-invalid @enderror"
                               placeholder="you@company.com" required autofocus autocomplete="username">
                        @error('email')
                            <div class="error">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="field mb-16">
                        <label for="password">Password</label>
                        <input id="password" name="password" type="password"
                               class="@error('password') is-invalid @enderror"
                               placeholder="Your password" required autocomplete="current-password">
                        @error('password')
                            <div class="error">{{ $message }}</div>
                        @enderror
                    </div>

                    <label class="checkline mb-16">
                        <input type="checkbox" name="remember" value="1" {{ old('remember') ? 'checked' : '' }}>
                        Keep me signed in on this device
                    </label>

                    <button class="btn btn--primary btn--block" type="submit">Sign in to CargoTrace</button>
                </form>

                <div class="demo-box">
                    <b>Demo accounts</b> &mdash; password <code>{{ env('CARGOTRACE_DEMO_PASSWORD', 'CargoTrace#2026') }}</code>
                    <div class="mt-8 flex wrap gap-6">
                        <button class="btn btn--sm btn--ghost" type="button" data-demo="admin@cargotrace.test">Admin</button>
                        <button class="btn btn--sm btn--ghost" type="button" data-demo="operator@cargotrace.test">Operator</button>
                        <button class="btn btn--sm btn--ghost" type="button" data-demo="customer@cargotrace.test">Customer</button>
                    </div>
                    <div class="tiny mt-8">Admin and operator accounts manage the whole network; customers only see their own shipments.</div>
                </div>
            </div>
        </section>
    </div>
@endsection

@push('scripts')
    <script>
        document.querySelectorAll('[data-demo]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                document.getElementById('email').value = btn.dataset.demo;
                document.getElementById('password').value = {!! json_encode(config('app.demo_password'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};
                document.getElementById('password').focus();
            });
        });
    </script>
@endpush
