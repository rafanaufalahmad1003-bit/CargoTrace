# CargoTrace REST API — reference

Stateless JSON API (v1) for the CargoTrace shipment-tracking platform. Every endpoint is also
browsable **inside the running app at `/api-docs`**, which includes a try-out console.

- **Local base URL:** `http://127.0.0.1:8000/api`
- **Hosted base URL:** `https://cargotrace-production-6b400dc9.up.railway.app/api`
- **Postman collection:** [`CargoTrace.postman_collection.json`](CargoTrace.postman_collection.json)
  (import it, run *Auth → Login* first — the token is saved automatically as a collection variable)
- **Content type:** `application/json` (send `Accept: application/json` so errors are rendered as JSON)

## Authentication

The API uses Laravel Sanctum **personal access tokens**. Get a token with `POST /login`
(or `POST /register` for a customer account), then send it on every request:

```
Authorization: Bearer <token>
```

Tokens are per-device (`device` field names them), never expire automatically, and are revoked by
`POST /logout` (only the token used for the call is deleted).

| Role | What the API allows |
|---|---|
| `customer` | See and track **only their own** shipments, exceptions and notifications |
| `operator` | Manage all shipments, tracking events and exceptions |
| `admin` | Everything operators can do + carriers, locations and lane delay rules |

Role checks happen server-side (`EnsureRole` middleware, policies and FormRequest authorization);
a customer who requests another customer's shipment receives `403`.

## Response envelope

Successful reads:

```json
{ "data": { ... } }
```

Paginated reads add `meta` and `links`:

```json
{
  "data": [ ... ],
  "meta": { "current_page": 1, "per_page": 15, "total": 42, "last_page": 3, "from": 1, "to": 15 },
  "links": { "first": "...", "prev": null, "next": "...", "last": "..." }
}
```

Successful writes:

```json
{ "message": "Shipment updated.", "data": { ... } }
```

Errors are always `{ "message": "...", "errors?": { "field": ["..."] } }`; stack traces and
internals are never returned.

| Status | Meaning |
|---|---|
| `200` | OK |
| `201` | Created |
| `401` | Missing/invalid token |
| `403` | Authenticated but not allowed (role or object scope) |
| `404` | Resource not found |
| `409` | Delete blocked: the record is referenced by shipments or events |
| `422` | Validation failed or a lifecycle rule was violated |
| `429` | Throttled — `Retry-After` header and `retry_after` field returned |
| `500` | Unexpected server error (generic message only) |

Rate limits: `POST /register` and `POST /login` are limited to **6 requests/minute per IP**.
The web login form is limited to 10/minute.

## Enumerations

| Enum | Values |
|---|---|
| Shipment status | `CREATED → BOOKED → PICKED_UP → IN_TRANSIT → DELIVERED` (forward-only, `DELIVERED` is terminal) |
| Tracking event type | `PICKUP`, `DEPARTURE`, `ARRIVAL`, `CUSTOMS`, `CHECKPOINT`, `EXCEPTION`, `DELIVERY` |
| Exception type | `CUSTOMS_HOLD`, `WEATHER_DELAY`, `PORT_CONGESTION`, `DAMAGED`, `MISROUTED`, `DOCUMENTATION_ISSUE` |
| Exception severity | `LOW`, `MEDIUM`, `HIGH` |
| Exception status | `OPEN`, `INVESTIGATING`, `RESOLVED` |
| Carrier mode | `OCEAN`, `AIR`, `ROAD`, `COURIER` |
| Location type | `PORT`, `AIRPORT`, `CITY`, `WAREHOUSE` |
| Lane KPI | `on_time_rate`, `avg_delay`, `resolution_time` |

## Endpoints

### Auth

| Method | Path | Auth | Description |
|---|---|---|---|
| `POST` | `/register` | public | Create a **customer** account, returns a token |
| `POST` | `/login` | public | Authenticate, returns a bearer token |
| `POST` | `/logout` | bearer | Revoke the current token |
| `GET` | `/user` | bearer | Current user profile |

`POST /register` body:

| Field | Rules |
|---|---|
| `name` | required, ≤ 120 chars |
| `email` | required, valid email, unique |
| `password` | required, ≥ 8 chars, must match `password_confirmation` |
| `company` | optional, ≤ 120 chars |
| `phone` | optional, ≤ 40 chars |

`POST /login` body: `email`, `password`, optional `device` (token name, e.g. `postman`).
Deactivated accounts (`is_active = false`) receive `422` with an explanatory message.

```bash
curl -X POST http://127.0.0.1:8000/api/login \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"email":"operator@cargotrace.test","password":"CargoTrace#2026","device":"curl"}'
```

### Dashboard

| Method | Path | Auth | Description |
|---|---|---|---|
| `GET` | `/dashboard` | any role | Role-scoped KPI bundle |

`data` contains `kpis` (`total`, `active`, `in_transit`, `delivered`, `delayed`, `delivered_late`,
`open_exceptions`, `on_time_rate`, `avg_delay`, `avg_resolution`, `delay_rate`, `exception_rate`,
`unread_notifications`), plus `status_counts`, `carrier_counts`, `exception_type_counts`, `trend`,
`lanes` (per-lane KPI snapshot), `routes` (map coordinates), `recent`, `open_exceptions` and `activity`.
Customers see the same shape computed only from their own shipments.

### Shipments

| Method | Path | Auth | Description |
|---|---|---|---|
| `GET` | `/shipments` | any role | Paginated, filterable list |
| `POST` | `/shipments` | operator/admin | Register a shipment (201) |
| `GET` | `/shipments/{id}` | any role (scoped) | Full detail with items, tracking and exceptions |
| `PUT/PATCH` | `/shipments/{id}` | operator/admin | Update shipment header fields |
| `DELETE` | `/shipments/{id}` | operator/admin | Soft-delete (archive) |
| `POST` | `/shipments/{id}/status` | operator/admin | Advance lifecycle status |
| `GET` | `/shipments/{id}/tracking` | any role (scoped) | Chronological tracking events |
| `POST` | `/shipments/{id}/tracking` | operator/admin | Append a tracking event (201) |
| `POST` | `/shipments/{id}/exceptions` | operator/admin | Raise an exception (201) |

`GET /shipments` query parameters (all optional):

| Parameter | Notes |
|---|---|
| `q` | Free-text search (shipment number, reference, customer, cargo) |
| `status` | One of the status enum values |
| `carrier_id`, `lane_id`, `origin_location_id`, `destination_location_id` | Exact id match |
| `delay_status` | `delayed` or `on_time` |
| `date_from`, `date_to` | Filter on expected departure/arrival window |
| `sort`, `dir` | Sort column and direction (`asc`/`desc`) |
| `per_page` | 1–100, default 15 |

`POST /shipments` body (all required unless marked):

| Field | Rules |
|---|---|
| `customer_id` | must be an account with role `customer` |
| `carrier_id`, `lane_id` | must exist |
| `origin_location_id`, `destination_location_id` | must exist and differ |
| `cargo_type` | ≤ 60 chars |
| `weight_kg` | numeric, ≥ 0.1 kg |
| `volume_m3` | numeric, ≥ 0 |
| `expected_departure`, `expected_arrival` | dates, arrival after departure |
| `estimated_arrival` | optional, after departure |
| `reference_number` | optional, ≤ 40 chars, unique among active shipments |
| `notes` | optional, ≤ 2000 chars |
| `items[]` | optional, ≤ 20 items — each `description` (required), `quantity` (≥ 1), `weight_kg`, `volume_m3`, `hs_code` |

`POST /shipments/{id}/status` body: `status` (must be a legal next status) and optional `note`.
Illegal jumps return `422` with the allowed next statuses.

`POST /shipments/{id}/tracking` body: `event_type` (required), `description` (required, 3–1000 chars),
optional `status`, `occurred_at` (not in the future, not before the latest event), `location_id`,
`latitude`/`longitude` (both or neither, valid ranges), `is_exception`.

`POST /shipments/{id}/exceptions` body: `type` and `severity` (required), `description` (required,
5–2000 chars), optional `detected_at`, `location_id`, `latitude`/`longitude`.

Shipment detail (`GET /shipments/{id}`) adds `items[]`, `tracking[]`, `exceptions[]` and
`current_location` on top of the list payload. Every shipment payload includes the deterministic
`eta` block:

```json
"eta": {
  "expected_at": "2026-01-03T18:00:00+00:00",
  "estimated_at": "2026-01-04T09:30:00+00:00",
  "delivered_at": null,
  "reference_source": "estimated_arrival",
  "delay_hours": 15.5,
  "is_delayed": true,
  "on_time": false,
  "severity": "MEDIUM",
  "lane_threshold_hours": 12,
  "breaches_lane_threshold": true,
  "delivered": false,
  "explanation": "Delayed by 15.5 h: estimated arrival 04 Jan 2026 09:30 vs expected arrival 03 Jan 2026 18:00. Severity MEDIUM (0-6h LOW, >6-24h MEDIUM, >24h HIGH). Lane threshold 12 h — breached."
}
```

### Exceptions

| Method | Path | Auth | Description |
|---|---|---|---|
| `GET` | `/exceptions` | any role (scoped) | Paginated exception queue |
| `GET` | `/exceptions/{id}` | any role (scoped) | Exception detail |
| `PATCH/PUT` | `/exceptions/{id}` | operator/admin | Change status/severity, resolve |

`GET /exceptions` filters: `status` (`OPEN` means *not resolved*), `severity`, `type`, `shipment_id`,
`per_page` (1–100, default 15).

`PATCH /exceptions/{id}` body: `status` (required), optional `severity`, and `resolution_notes`
(**required when** `status = RESOLVED`, ≤ 2000 chars). Resolving stores `resolved_at` and
`resolved_by` and notifies the shipment's customer.

### Carriers, locations and lanes

| Method | Path | Auth | Description |
|---|---|---|---|
| `GET` | `/carriers` | bearer | List carriers (`mode`, `active` filters) |
| `GET` | `/carriers/{id}` | bearer | Carrier detail |
| `POST` | `/carriers` | admin | Create carrier |
| `PUT` | `/carriers/{id}` | admin | Update carrier |
| `DELETE` | `/carriers/{id}` | admin | Delete (409 if referenced) |
| `GET` | `/locations` | bearer | List locations (`q`, `region`, `type`, `active`) |
| `GET` | `/locations/{id}` | bearer | Location detail |
| `POST` | `/locations` | admin | Create location |
| `PUT` | `/locations/{id}` | admin | Update location |
| `DELETE` | `/locations/{id}` | admin | Delete (409 if referenced) |
| `GET` | `/lanes` | bearer | Lane list with per-lane KPI stats |
| `GET` | `/lanes/{id}` | bearer | Lane detail with stats |
| `PUT/PATCH` | `/lanes/{id}` | admin | Update delay threshold, KPI focus, description, active flag |

Carrier body: `name`, `code` (≤ 20, unique, stored upper-case), `mode`, optional `contact_email`,
`tracking_url`, `is_active`.

Location body: `code` (≤ 10, unique), `name`, `country`, `region`, `type`, `latitude` (−90…90),
`longitude` (−180…180), optional `timezone`, `is_active`.

Lane body: `delay_threshold_hours` (1–168), `kpi` (one of the KPI keys), optional `focus_exception`,
`description` (≤ 1000), `is_active`.

### Notifications

| Method | Path | Auth | Description |
|---|---|---|---|
| `GET` | `/notifications` | bearer | Own notifications; `filter=unread`, `per_page` ≤ 50 |
| `GET` | `/notifications/unread-count` | bearer | `{ "data": { "unread": 3 } }` |
| `POST` | `/notifications/{id}/read` | bearer | Mark one as read (403 if not yours) |
| `POST` | `/notifications/read-all` | bearer | Mark all as read |

### Weather and geocoding

| Method | Path | Auth | Description |
|---|---|---|---|
| `GET` | `/weather/current` | bearer | Current conditions — `lat`, `lng` required |
| `GET` | `/geocode` | bearer | Place search — `q` (2–80 chars), optional `count` (1–10) |

Both proxy Open-Meteo (no API key), are cached, and degrade gracefully: `meta.available = false`
with a `reason` is returned instead of an error when the upstream service is unreachable.

## Object shapes (abridged)

```jsonc
// user
{ "id": 2, "name": "Nadia Operator", "email": "operator@cargotrace.test", "role": "operator",
  "role_label": "Logistics Operator", "company": "CargoTrace Ops", "phone": null,
  "is_active": true, "created_at": "2026-01-02T08:00:00+00:00" }

// tracking event
{ "id": 91, "status": "IN_TRANSIT", "status_label": "In Transit", "event_type": "CHECKPOINT",
  "event_type_label": "Checkpoint", "occurred_at": "2026-01-03T06:30:00+00:00",
  "location": { "id": 4, "code": "SGSIN", "name": "Port of Singapore" },
  "latitude": 1.2644, "longitude": 103.8406, "description": "Transhipment complete",
  "is_exception": false, "created_by": "Nadia Operator", "created_at": "2026-01-03T06:31:12+00:00" }

// exception
{ "id": 12, "shipment_id": 44, "shipment_number": "CT-260012", "type": "CUSTOMS_HOLD",
  "type_label": "Customs Hold", "severity": "HIGH", "status": "INVESTIGATING",
  "status_label": "Investigating", "detected_at": "2026-01-03T09:00:00+00:00",
  "resolved_at": null, "resolution_hours": null, "description": "Held for document check",
  "resolution_notes": null, "created_by": "Nadia Operator", "resolved_by": null }
```

## Common error examples

```json
// 422 validation
{ "message": "The expected arrival field must be a date after expected departure.",
  "errors": { "expected_arrival": ["Expected arrival must be after the expected departure."] } }

// 422 lifecycle violation
{ "message": "Invalid status transition from CREATED to DELIVERED. Allowed next status: BOOKED.",
  "errors": { "status": ["Invalid status transition from CREATED to DELIVERED. Allowed next status: BOOKED."] } }

// 429 throttled
{ "message": "Too many requests.", "retry_after": "42" }
```
