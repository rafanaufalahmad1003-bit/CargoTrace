@extends('layouts.app')

@section('title', 'REST API documentation')
@section('page_title', 'REST API')
@section('breadcrumb', 'Developer / API reference')

@section('content')
    @php
        $base = url('/api');
        $groups = [
            'Authentication' => [
                ['POST', '/login', 'Exchange email + password for a Sanctum bearer token. Throttled to 6 attempts per minute.'],
                ['POST', '/register', 'Self-service customer registration. Staff accounts are created by admins only.'],
                ['GET', '/user', 'Current authenticated profile and role.'],
                ['POST', '/logout', 'Revoke the bearer token used for the request.'],
            ],
            'Shipments' => [
                ['GET', '/shipments', 'Paginated list with search, status, lane, carrier, delay_status, view and date filters.'],
                ['POST', '/shipments', 'Create a shipment (staff only). Payload mirrors the web form, items[] optional.'],
                ['GET', '/shipments/{id}', 'Full shipment: items, tracking timeline, exceptions and current coordinates.'],
                ['PUT', '/shipments/{id}', 'Update routing, cargo and schedule fields (staff only).'],
                ['DELETE', '/shipments/{id}', 'Archive a shipment (admin only). Soft delete; audit trail preserved.'],
                ['POST', '/shipments/{id}/status', 'Advance the lifecycle status. Invalid transitions return 422 with the allowed status.'],
                ['GET', '/shipments/{id}/tracking', 'Ordered tracking events for the shipment.'],
                ['POST', '/shipments/{id}/tracking', 'Append a tracking event (staff only). Rejects future or out-of-order timestamps.'],
                ['POST', '/shipments/{id}/exceptions', 'Raise an exception and notify the customer. High severity also alerts staff.'],
            ],
            'Exceptions' => [
                ['GET', '/exceptions', 'List exceptions visible to the caller, filterable by status, severity, type and shipment.'],
                ['GET', '/exceptions/{id}', 'Single exception with resolution metadata and hours-to-resolve.'],
                ['PATCH', '/exceptions/{id}', 'Update status/severity and add resolution notes (staff only).'],
            ],
            'Reference data' => [
                ['GET', '/lanes', 'Lanes with delay thresholds, KPI focus and live on-time/delay statistics.'],
                ['GET', '/lanes/{id}', 'Single lane with its statistics.'],
                ['GET', '/carriers', 'Carrier directory with shipment counts.'],
                ['GET', '/locations', 'Location directory with coordinates, searchable by q/region/type.'],
                ['PUT', '/lanes/{id}', 'Update lane threshold, KPI and focus exception (admin only).'],
                ['POST|PUT|DELETE', '/carriers, /locations', 'Admin-only maintenance of carriers and locations.'],
            ],
            'Dashboard, notifications & weather' => [
                ['GET', '/dashboard', 'Role-aware KPI snapshot: totals, delay rate, lanes, routes, trend, activity.'],
                ['GET', '/notifications', 'Paginated notifications for the caller; filter=unread supported.'],
                ['GET', '/notifications/unread-count', 'Unread badge counter.'],
                ['POST', '/notifications/{id}/read', 'Mark one notification as read.'],
                ['GET', '/weather/current', 'Live conditions via Open-Meteo. Never fails the request: available=false on outage.'],
                ['GET', '/geocode', 'Place lookup via Open-Meteo geocoding.'],
            ],
        ];
    @endphp

    <div class="page-head">
        <div>
            <h1>REST API</h1>
            <div class="sub">
                Token-authenticated JSON API for the whole CargoTrace network. Same authorization rules as the web UI:
                customers are scoped to their own shipments, staff manage the network, admins configure it.
            </div>
        </div>
        <div class="page-actions">
            <button class="btn btn--ghost" type="button" data-copy="Authorization: Bearer &lt;token&gt;">Copy auth header</button>
        </div>
    </div>

    <div class="grid grid-main">
        <div class="stack">
            <div class="card">
                <div class="card__head"><h2>Quick start</h2></div>
                <div class="card__body">
                    <p class="small">
                        Base URL <code class="inline">{{ $base }}</code>. Every request should send
                        <code class="inline">Accept: application/json</code>; authenticated requests also send
                        <code class="inline">Authorization: Bearer &lt;token&gt;</code>.
                    </p>

                    <div class="form-grid">
                        <div>
                            <h3>1. Get a token</h3>
                            <pre>curl -X POST {{ $base }}/login \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{"email":"operator@cargotrace.test","password":"{{ config('app.demo_password') }}"}'</pre>
                        </div>
                        <div>
                            <h3>2. Call the API</h3>
                            <pre>curl {{ $base }}/shipments?per_page=5 \
  -H "Accept: application/json" \
  -H "Authorization: Bearer $TOKEN"</pre>
                        </div>
                    </div>

                    <h3 class="mt-16">Response envelope</h3>
                    <div class="form-grid">
                        <div>
                            <div class="tiny upper muted mb-8">Success</div>
                            <pre>{
  "data": [ ... ],
  "meta": { "current_page": 1, "total": 36 },
  "links": { "next": "..." }
}</pre>
                        </div>
                        <div>
                            <div class="tiny upper muted mb-8">Error</div>
                            <pre>{
  "message": "Invalid status transition from IN_TRANSIT to BOOKED.",
  "errors": { "status": [ "...same message..." ] }
}</pre>
                        </div>
                    </div>

                    <div class="table-wrap mt-16">
                        <table class="table table--compact">
                            <thead><tr><th>Status</th><th>Meaning</th></tr></thead>
                            <tbody>
                                <tr><td><span class="pill pill--green">200 / 201</span></td><td>Success or resource created.</td></tr>
                                <tr><td><span class="pill pill--blue">401</span></td><td>Missing or invalid bearer token.</td></tr>
                                <tr><td><span class="pill pill--orange">403</span></td><td>Authenticated but not allowed (role or ownership).</td></tr>
                                <tr><td><span class="pill pill--slate">404</span></td><td>Resource not found (or archived).</td></tr>
                                <tr><td><span class="pill pill--red">422</span></td><td>Validation or lifecycle rule failed; see errors.</td></tr>
                                <tr><td><span class="pill pill--red">429</span></td><td>Rate limit exceeded; retry_after is returned.</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            @foreach ($groups as $title => $endpoints)
                <div class="card">
                    <div class="card__head"><h2>{{ $title }}</h2></div>
                    <div class="card__body">
                        @foreach ($endpoints as [$method, $path, $description])
                            <div class="endpoint">
                                <span class="method method--{{ strtolower(explode('|', $method)[0]) }}">{{ $method }}</span>
                                <span class="endpoint__path">{{ $path }}</span>
                                <span class="endpoint__desc">{{ $description }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>

        <div class="stack">
            <div class="card">
                <div class="card__head"><h2>Try it out</h2></div>
                <div class="card__body tryout">
                    <p class="small muted">
                        Every endpoint requires a bearer token. Paste one from
                        <code class="inline">/api/login</code> (see the quick start curl) to try staff-only and
                        customer-scoped endpoints exactly as an API client would.
                    </p>
                    <form id="tryout-form">
                        <div class="form-grid" style="gap: 10px;">
                            <div class="field">
                                <label for="tryout-method">Method</label>
                                <select id="tryout-method" name="method">
                                    <option>GET</option>
                                    <option>POST</option>
                                    <option>PATCH</option>
                                    <option>PUT</option>
                                    <option>DELETE</option>
                                </select>
                            </div>
                            <div class="field">
                                <label for="tryout-path">Path</label>
                                <input id="tryout-path" name="path" value="/api/shipments?per_page=3">
                            </div>
                            <div class="field field--full">
                                <label for="tryout-token">Bearer token</label>
                                <input id="tryout-token" name="token" type="password" placeholder="Paste token from /api/login">
                            </div>
                            <div class="field field--full">
                                <label for="tryout-body">JSON body (non-GET)</label>
                                <textarea id="tryout-body" name="body" placeholder='{"status":"BOOKED"}'></textarea>
                            </div>
                        </div>
                        <div class="flex-between mt-8">
                            <span id="tryout-status" class="pill pill--slate">Idle</span>
                            <button class="btn btn--primary btn--sm" type="submit">Send request</button>
                        </div>
                    </form>
                    <div class="tiny upper muted mt-16 mb-8">Response</div>
                    <pre id="tryout-response" style="max-height: 320px;">Waiting for a request…</pre>
                </div>
            </div>

            <div class="card">
                <div class="card__head"><h2>Notes</h2></div>
                <div class="card__body small">
                    <ul style="padding-left: 18px; margin: 0;">
                        <li>Rate limit: 60 requests/minute per user or IP; login/register 6/minute.</li>
                        <li>Timestamps are ISO-8601 in UTC.</li>
                        <li>Soft-deleted shipments disappear from lists but remain auditable.</li>
                        <li><code class="inline">PER_PAGE</code> is capped at 100 on the API and 50 on the web listing.</li>
                        <li>Weather and geocoding degrade gracefully: <code class="inline">meta.available=false</code> with a reason.</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
@endsection
