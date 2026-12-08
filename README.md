# CargoTrace — Global Shipment Visibility & Tracking Platform

CargoTrace is a Laravel 10 web application and REST API built for the UAS Web Programming 2 final project brief
(`CargoTrace_UAS_Final_Project_Brief.pptx`). Instead of shipping three disconnected demos, the three regional
scenarios are merged into **one global tracking network**:

| Region | Corridor | Delay threshold | KPI focus | Focus exception |
|---|---|---|---|---|
| EU | Southeast Asia → Europe | 12 h | On-time delivery rate | Customs hold |
| NA | Asia → North America | 18 h | Average delay duration | Weather delay |
| AU | Southeast Asia → Australia | 24 h | Exception resolution time | Documentation issue |

All lanes share one dashboard, one shipment registry, one exception queue, one audit trail and one API.

## Live demo

The app is deployed on **Railway** (Docker container + PostgreSQL):

<https://cargotrace-production-6b400dc9.up.railway.app>

Sign in with a demo account from the table below (the password is printed on the login page).

> The container runs on Railway's trial credit; after a long idle period the first request can take
> a few seconds while the service and database wake up. The earlier InfinityFree deployment
> (`cargotrace-rafa.rf.gd`) was retired because its free plan hit daily limits and the domain was
> flagged as unsafe by browsers.

## Documentation

| Document | Contents |
|---|---|
| [INSTALL.txt](INSTALL.txt) | Step-by-step installation guide (Bahasa Indonesia): prerequisites, `.env`, database, run, demo accounts, Docker/Railway, troubleshooting |
| [docs/data-dictionary.md](docs/data-dictionary.md) | Architecture + ERD (Mermaid source) and the full data dictionary |
| [docs/erd.png](docs/erd.png) · [docs/architecture.png](docs/architecture.png) | Rendered diagrams |
| [docs/api/README.md](docs/api/README.md) | REST API reference (endpoints, fields, error envelope, examples) |
| [docs/api/CargoTrace.postman_collection.json](docs/api/CargoTrace.postman_collection.json) | Postman collection |
| [docs/test-evidence/](docs/test-evidence/) | PHPUnit run log used as test evidence |
| [docs/screenshots/](docs/screenshots/) | UI screenshots |
| [docs/limitations.md](docs/limitations.md) | Known limitations and future work |
| [docs/attribution.md](docs/attribution.md) | Libraries, services and external assets credited |

## Feature checklist (mapped to the brief)

- **Authentication & RBAC** — session login for the web UI, Sanctum bearer tokens for the API, three roles
  (`admin`, `operator`, `customer`) enforced by middleware, policies and FormRequest authorization.
- **Shipment lifecycle** — `CREATED → BOOKED → PICKED_UP → IN_TRANSIT → DELIVERED`, strictly forward-only and
  validated server-side. Deliveries are terminal; invalid jumps return `422` with the allowed next status.
- **Tracking timeline** — chronological events with geocoordinates, carriers, locations and exception flags.
  Future-dated or out-of-order events are rejected.
- **ETA intelligence** — deterministic delay calculation with severity bands (0–6 h LOW, >6–24 h MEDIUM,
  >24 h HIGH) and per-lane SLA breach detection (12/18/24 h, editable by admins).
- **Exceptions management** — typed, severity-ranked exceptions with OPEN → INVESTIGATING → RESOLVED lifecycle,
  resolution notes, resolution-time reporting and staff/customer notifications.
- **Dashboard** — role-scoped KPIs (active shipments, in transit, delivered, delayed, open exceptions,
  on-time rate), status/carrier/exception charts, global route map, recent activity, open exception queue.
- **Maps & charts** — Leaflet + OpenStreetMap tiles and Chart.js, both vendored locally (no CDN).
- **Live weather** — Open-Meteo current conditions and geocoding (no API key), cached and failing gracefully.
- **Notifications** — in-app notification centre with unread badge polling.
- **Administration** — carriers, locations, lanes/delay rules, user accounts, and a filterable audit trail.
- **REST API + docs** — token API covering every workflow, documented in-app at `/api-docs` with a try-out console,
  as a written reference in `docs/api/README.md`, and as a Postman collection in `docs/api/`.
- **Tests** — 36 PHPUnit tests covering auth, authorization, CRUD/validation, lifecycle, tracking ordering,
  exception lifecycle, ETA bands and web smoke checks.

## Screens

| Dashboard (admin) | Shipment registry |
|---|---|
| ![Dashboard](docs/screenshots/dashboard.png) | ![Shipments](docs/screenshots/shipments.png) |

| Shipment detail & route map | API documentation & try-out |
|---|---|
| ![Shipment detail](docs/screenshots/shipment-detail.png) | ![API docs](docs/screenshots/api-docs.png) |

## Tech stack

| Layer | Choice |
|---|---|
| Framework | Laravel 10.50 (PHP 8.1 — Laravel 12 requires PHP 8.2+, so 10 LTS was used for the XAMPP environment) |
| Database | MySQL / MariaDB 10.4 locally (XAMPP), PostgreSQL on Railway — one set of migrations and seeders |
| Auth | Session guard (web) + Laravel Sanctum personal access tokens (API) |
| Frontend | Blade templates, hand-written CSS design system, vanilla JavaScript |
| Visualisation | Leaflet 1.9.4 + OSM tiles, Chart.js 4.4.1 (both vendored under `public/vendor`) |
| Weather | Open-Meteo forecast + geocoding APIs (no key) |
| Tests | PHPUnit 10 + SQLite in-memory (`phpunit.xml`) |

## Quick start (XAMPP on Windows)

Requirements: PHP 8.1+ with `pdo_mysql`, Composer, MySQL/MariaDB running in XAMPP.

```bash
cd CargoTrace                     # project root
copy .env.example .env            # or: cp .env.example .env
composer install

# create the database once (phpMyAdmin or CLI)
mysql -u root -e "CREATE DATABASE IF NOT EXISTS cargotrace CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

php artisan key:generate
php artisan migrate:fresh --seed
php artisan serve --host=127.0.0.1 --port=8000
```

Open <http://127.0.0.1:8000>.

### Demo accounts

The seed password comes from `CARGOTRACE_DEMO_PASSWORD` in `.env` (default `CargoTrace#2026`).
The login page has one-click buttons that fill these accounts:

| Role | Email |
|---|---|
| Administrator | `admin@cargotrace.test` |
| Logistics operator | `operator@cargotrace.test` |
| Second operator | `clara.operator@cargotrace.test` |
| Customer | `customer@cargotrace.test` |
| Customer (Atlas Retail) | `atlas@cargotrace.test` |
| Customer (Southern Cross) | `southern@cargotrace.test` |
| Customer (Meridian Foods) | `meridian@cargotrace.test` |

## Hosted deployment (Railway + PostgreSQL)

The live demo runs on **Railway** (GitHub sign-in, no credit card): the repository is built from the
`Dockerfile` and the database is Railway's PostgreSQL template.

1. **Project** — <https://railway.com> → sign in with GitHub → **New Project → Deploy from GitHub repo** →
   pick the `CargoTrace` repository (install the Railway GitHub app for it when prompted).
   Railway detects `./Dockerfile` automatically.
2. **Database** — in the same project add **New → Database → Add PostgreSQL**. It exposes `DATABASE_URL`.
3. **Variables** — on the app service add:

   | Variable | Value |
   |---|---|
   | `APP_NAME` | `CargoTrace` |
   | `APP_ENV` | `production` |
   | `APP_DEBUG` | `false` |
   | `APP_KEY` | `${{ secret(32) }}` (Railway generates and keeps the value) |
   | `DB_CONNECTION` | `pgsql` |
   | `DATABASE_URL` | `${{Postgres.DATABASE_URL}}` |
   | `SESSION_DRIVER` | `database` |
   | `LOG_CHANNEL` | `stderr` |

4. **Domain** — service **Settings → Networking → Generate Domain**, target port `8080`, then set
   `APP_URL=https://<generated>.up.railway.app`.
5. Deploy. The entrypoint runs `php artisan migrate --force`, seeds the demo dataset once
   (`cargotrace:seed-demo-if-empty`) and starts Apache on `$PORT`.

Notes:

- Every push to `main` triggers a rebuild. `SESSION_DRIVER=database` keeps sessions valid across
  restarts through the `sessions` migration.
- `${{ secret(32) }}` yields a 32-byte key, exactly what Laravel's `AES-256-CBC` cipher requires.
  Without a stored `APP_KEY` the entrypoint generates an ephemeral one, which logs everyone out on
  every restart.
- The same `Dockerfile` runs on any container platform listening on `$PORT` (Back4App Containers and
  Render also work — set the same variables and point `DATABASE_URL` at any PostgreSQL server).

## Architecture

![CargoTrace architecture](docs/architecture.png)

The full ERD is in [docs/data-dictionary.md](docs/data-dictionary.md) (PNG: [docs/erd.png](docs/erd.png)).

```
Browser (Blade + vanilla JS)
   │  session cookie / CSRF
   ▼
routes/web.php ── auth + role middleware ──► Controllers (Web)
routes/api.php ── auth:sanctum + role ─────► Controllers (Api)   ◄── Bearer token
                                                │
                                                ▼
                         FormRequests + Policies + Gates (authorization & validation)
                                                │
                                                ▼
                         Services: Shipment, Tracking, Exception, ETA,
                                   Notification, Audit, Dashboard, Weather
                                                │
                                                ▼
                         Eloquent models ── MySQL / PostgreSQL ── migrations / seeders
```

Key directories:

```
app/Http/Controllers/{Auth,Admin,Api}   web, admin and API controllers
app/Http/Requests                       validation + request-level authorization
app/Http/Middleware/EnsureRole.php      server-side role enforcement
app/Policies                            shipment and exception policies
app/Services                            business rules (lifecycle, ETA, tracking, exceptions, audit)
app/Support/{Domain,Presenter}          domain constants + JSON presenters
resources/views                         Blade UI
public/{css,js,vendor}                  design system, app JS, Leaflet, Chart.js
docs/                                   ERD/data dictionary, API reference + Postman, test evidence
tests/{Feature,Unit}                    automated tests
```

### Business rules

- **ETA rule (deterministic):** `delay = (delivered_at | estimated_arrival | expected_arrival) − expected_arrival`.
  Severity: `0–6 h LOW`, `>6–24 h MEDIUM`, `>24 h HIGH`. A delay above the lane threshold sets
  `breaches_lane_threshold = true`; the API returns a human-readable explanation of every calculation.
- **Lifecycle:** only forward transitions are allowed; `DELIVERED` is terminal. Both the status endpoint and
  tracking events validate transitions through `App\Support\Domain`.
- **Tracking:** timestamps may not be in the future and must not precede the latest event.
- **Exceptions:** resolving an exception stores `resolved_at`/`resolved_by` and feeds the resolution-time KPI.
- **Authorization:** customers only see their own shipments, exceptions and notifications; operators manage
  shipments and exceptions; admins additionally manage carriers, locations, lanes and user accounts.
- **Audit:** shipment, tracking, exception, carrier, location, lane, user and auth events are recorded with
  actor, entity, metadata and IP.

## REST API

Base URL: `http://127.0.0.1:8000/api`. Get a token:

```bash
curl -X POST http://127.0.0.1:8000/api/login \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"email":"operator@cargotrace.test","password":"CargoTrace#2026"}'
```

Then send `Authorization: Bearer <token>`. Every endpoint is documented in the app at **/api-docs**,
including a try-out console, status-code table and envelope examples. The same reference is in
[docs/api/README.md](docs/api/README.md). The Postman collection lives at
`docs/api/CargoTrace.postman_collection.json` (import it and run *Auth → Login* first; the token is
saved automatically as a collection variable).

Status codes: `200/201` success, `401` unauthenticated, `403` unauthorized, `404` not found, `422` validation
or lifecycle rule, `429` throttled (`retry_after` returned), `500` generic error without internals.

## Security checklist

- Passwords hashed with bcrypt (`User::$casts['password'] = 'hashed'`); never returned in JSON or views.
- All non-public routes behind `auth`; API behind `auth:sanctum`; role checks on the server (`EnsureRole`).
- Object-level authorization via `ShipmentPolicy`, `ShipmentExceptionPolicy`, Gates and FormRequest `authorize()`.
- Input validation on every write path; whitelisted filters; bounded pagination.
- CSRF protection on all Blade forms (`@csrf`); APIs are token-based.
- XSS: Blade auto-escaping everywhere; the only JSON embeds use `json_encode` with hex flags.
- SQL injection: Eloquent bindings only; no raw interpolated SQL.
- Mass assignment: every model declares `$fillable`; controllers pass validated arrays.
- `.env` and keys are not committed — `.env`, `storage/`, `vendor/` are ignored and `.env.example` ships
  placeholders. Generated errors for API clients never include stack traces.
- Login is throttled (10/min web, 6/min API) and the audit trail records sign-ins.

## Tests

```bash
php artisan test
# or: vendor/bin/phpunit
```

PHPUnit uses SQLite `:memory:` (`phpunit.xml`), so tests do not touch the demo database.
Latest captured run (36 tests, 116 assertions): [`docs/test-evidence/`](docs/test-evidence/).
Included suites:

- `tests/Unit/EtaServiceTest.php` — severity bands, threshold breach, delivered precedence.
- `tests/Unit/DomainTest.php` — lifecycle transitions and terminal state.
- `tests/Feature/ApiAuthTest.php` — login success/failure/deactivated, 401, register role, logout revocation.
- `tests/Feature/ShipmentApiTest.php` — customer scoping/403, creation, validation, lifecycle, tracking ordering,
  exception lifecycle, lane-threshold RBAC.
- `tests/Feature/WebSmokeTest.php` — guest redirects, dashboard/shipment/admin pages per role, 403/404, API docs.

## Known limitations

Short version:

- Single-node demo: no queue workers, websockets or email transport (mail is logged; notifications are in-app).
- Weather and geocoding depend on Open-Meteo availability; the UI shows a graceful fallback when offline.
- The ETA is deterministic (no ML), matching the brief's rule-based definition.
- Seeded data is fictional; no real carrier or customer information is included.
- Laravel 10 is used because the available runtime is PHP 8.1.

Full list, including hosting constraints and future work: **[docs/limitations.md](docs/limitations.md)**.

## Attribution

- Laravel Framework (MIT) — https://laravel.com
- Laravel Sanctum (MIT)
- Leaflet 1.9.4 (BSD-2-Clause) — https://leafletjs.com
- OpenStreetMap contributors (ODbL) — map tiles
- Chart.js 4.4.1 (MIT) — https://www.chartjs.org
- Open-Meteo (CC BY 4.0) — weather forecast and geocoding
- Icons in `resources/views/partials/icon.blade.php` are hand-written inline SVG.

Full list with versions and licenses: **[docs/attribution.md](docs/attribution.md)**.
