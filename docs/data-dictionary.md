# CargoTrace — ERD, data dictionary & architecture

## 1. Architecture

![CargoTrace architecture](architecture.png)

The same diagram as Mermaid source (re-render it if the deployment changes):

```mermaid
flowchart LR
    subgraph Client
        B[Browser: Blade UI + vanilla JS]
        P[API consumer / Postman]
    end

    B -->|session cookie + CSRF| W[routes/web.php]
    P -->|Bearer token| A[routes/api.php]

    W --> MW[auth + role middleware]
    A --> SA[auth:sanctum + role middleware]

    MW --> WC[Web / Admin controllers]
    SA --> AC[Api controllers]

    WC --> FR[FormRequests + Policies/Gates]
    AC --> FR
    FR --> SV[Services: Shipment, Tracking, Exception,<br/>ETA, Notification, Audit, Dashboard, Weather]
    SV --> M[Eloquent models]
    M --> DB[(MySQL locally / PostgreSQL on Railway)]
    SV --> EXT[Open-Meteo forecast + geocoding]
    B -->|fetch| EXT2[/weather/current, /geocode/]
```

Layered flow: **routes → middleware → controller → FormRequest/Policy → service → model → database**.
Services own transactions, audit writes and notifications; controllers only translate HTTP.

## 2. ERD

![Entity relationship diagram](erd.png)

Mermaid source below (kept in sync with `erd.png`):

```mermaid
erDiagram
    USERS ||--o{ SHIPMENTS : "customer_id"
    USERS ||--o{ SHIPMENTS : "created_by"
    USERS ||--o{ NOTIFICATIONS : "user_id"
    USERS ||--o{ AUDIT_LOGS : "user_id"

    LANES ||--o{ SHIPMENTS : "lane_id"
    CARRIERS ||--o{ SHIPMENTS : "carrier_id"
    LOCATIONS ||--o{ SHIPMENTS : "origin_location_id"
    LOCATIONS ||--o{ SHIPMENTS : "destination_location_id"

    SHIPMENTS ||--o{ SHIPMENT_ITEMS : "shipment_id"
    SHIPMENTS ||--o{ TRACKING_EVENTS : "shipment_id"
    SHIPMENTS ||--o{ SHIPMENT_EXCEPTIONS : "shipment_id"

    LOCATIONS ||--o{ TRACKING_EVENTS : "location_id"

    USERS {
        bigint id PK
        string name
        string email UK
        string password
        string role "admin|operator|customer"
        string company
        string phone
        boolean is_active
        timestamp created_at
        timestamp updated_at
    }

    LANES {
        bigint id PK
        string code UK
        string name
        string origin_region
        string destination_region
        smallint delay_threshold_hours "12|18|24"
        string kpi "on_time_rate|avg_delay|resolution_time"
        string focus_exception
        text description
        boolean is_active
    }

    CARRIERS {
        bigint id PK
        string name
        string code UK
        string mode "OCEAN|AIR|ROAD|COURIER"
        string contact_email
        string tracking_url
        boolean is_active
    }

    LOCATIONS {
        bigint id PK
        string code UK
        string name
        string country
        string region
        string type "PORT|AIRPORT|HUB|WAREHOUSE"
        decimal latitude
        decimal longitude
        string timezone
        boolean is_active
    }

    SHIPMENTS {
        bigint id PK
        string shipment_number UK
        string reference_number UK "nullable"
        bigint customer_id FK
        bigint carrier_id FK
        bigint lane_id FK "nullable"
        bigint origin_location_id FK
        bigint destination_location_id FK
        string cargo_type
        decimal weight_kg
        decimal volume_m3
        datetime expected_departure
        datetime expected_arrival
        datetime estimated_arrival "nullable"
        datetime actual_departure "nullable"
        datetime delivered_at "nullable"
        string current_status "CREATED..DELIVERED"
        text notes
        bigint created_by FK "nullable"
        timestamp created_at
        timestamp updated_at
        timestamp deleted_at
    }

    SHIPMENT_ITEMS {
        bigint id PK
        bigint shipment_id FK
        string description
        int quantity
        decimal weight_kg
        decimal volume_m3
        string hs_code "nullable"
    }

    TRACKING_EVENTS {
        bigint id PK
        bigint shipment_id FK
        string status
        string event_type "PICKUP|DEPARTURE|ARRIVAL|CUSTOMS|CHECKPOINT|EXCEPTION|DELIVERY"
        datetime occurred_at
        bigint location_id FK "nullable"
        decimal latitude "nullable"
        decimal longitude "nullable"
        text description
        boolean is_exception
        bigint created_by FK "nullable"
        timestamp created_at
        timestamp updated_at
    }

    SHIPMENT_EXCEPTIONS {
        bigint id PK
        bigint shipment_id FK
        string type "CUSTOMS_HOLD|WEATHER_DELAY|PORT_CONGESTION|DAMAGED|MISROUTED|DOCUMENTATION_ISSUE"
        string severity "LOW|MEDIUM|HIGH"
        string status "OPEN|INVESTIGATING|RESOLVED"
        datetime detected_at
        datetime resolved_at "nullable"
        text description
        text resolution_notes "nullable"
        bigint created_by FK "nullable"
        bigint resolved_by FK "nullable"
        timestamp created_at
        timestamp updated_at
    }

    NOTIFICATIONS {
        bigint id PK
        bigint user_id FK
        string type "shipment|status|tracking|delay|exception"
        string title
        text body
        bigint shipment_id FK "nullable"
        datetime read_at "nullable"
        timestamp created_at
        timestamp updated_at
    }

    AUDIT_LOGS {
        bigint id PK
        bigint user_id FK "nullable"
        string action
        string entity_type
        bigint entity_id "nullable"
        json meta "nullable"
        string ip_address "nullable"
        timestamp created_at
        timestamp updated_at
    }
```

`personal_access_tokens` (Sanctum), `password_reset_tokens`, `failed_jobs`, `cache*` and `jobs*` tables are
framework-provided and intentionally not modelled above.

## 3. Data dictionary (key columns)

### users

| Column | Type | Rules |
|---|---|---|
| id | bigint PK | auto-increment |
| name | varchar(255) | required, max 120 in validation |
| email | varchar(255) unique | required, valid email |
| password | varchar(255) | bcrypt hash, hidden from serialization |
| role | varchar(20) | `admin`, `operator`, `customer`; default `customer` |
| company / phone | varchar | nullable |
| is_active | boolean | default true; inactive accounts cannot sign in (`Auth::attempt` adds `is_active = 1`) |
| created_at / updated_at | timestamps | UTC |

### shipments

| Column | Type | Rules |
|---|---|---|
| shipment_number | varchar(30) unique | generated as `CT-<YY><5-digit sequence>` |
| reference_number | varchar(40) unique nullable | optional customer reference |
| customer_id | FK users | must reference a `customer` role account |
| carrier_id | FK carriers | required |
| lane_id | FK lanes nullable | drives delay threshold and KPI grouping |
| origin_location_id / destination_location_id | FK locations | must differ |
| cargo_type | varchar(60) | required |
| weight_kg / volume_m3 | decimal(12,2) / decimal(12,3) | >= 0.1 kg and >= 0 |
| expected_departure / expected_arrival | datetime | arrival must be after departure |
| estimated_arrival | datetime nullable | used by the ETA rule when present |
| actual_departure / delivered_at | datetime nullable | set by lifecycle/tracking events |
| current_status | varchar(20) | one of `Domain::STATUSES`, forward-only |
| created_by | FK users nullable | operator who registered the shipment |
| deleted_at | timestamp nullable | soft delete (admin archive) |

### tracking_events

| Column | Type | Rules |
|---|---|---|
| shipment_id | FK shipments | cascade on delete |
| status | varchar(20) | must be the current status or a valid next status |
| event_type | varchar(20) | `Domain::EVENT_TYPES` |
| occurred_at | datetime | chronological, not in the future |
| location_id | FK locations nullable | coordinates inherited when present |
| latitude / longitude | decimal nullable | -90..90 / -180..180, provided together |
| is_exception | boolean | true for `EXCEPTION` events |
| created_by | FK users nullable | staff member recording the event |

### shipment_exceptions

| Column | Type | Rules |
|---|---|---|
| type | varchar(40) | `Domain::EXCEPTION_TYPES` |
| severity | varchar(10) | LOW / MEDIUM / HIGH |
| status | varchar(20) | OPEN → INVESTIGATING → RESOLVED (UI allows any of the three) |
| detected_at | datetime | not in the future |
| resolved_at | datetime nullable | set when status becomes RESOLVED |
| resolution_notes | text nullable | required when resolving |
| created_by / resolved_by | FK users nullable | accountability trail |

### lanes

| Column | Type | Meaning |
|---|---|---|
| delay_threshold_hours | smallint | corridor SLA: EU 12, NA 18, AU 24 (admin-editable, 1..168) |
| kpi | varchar(40) | primary KPI for the corridor: `on_time_rate`, `avg_delay`, `resolution_time` |
| focus_exception | varchar(40) nullable | exception type highlighted for the corridor |
| origin_region / destination_region | varchar(80) | grouping used on the dashboard |

### audit_logs

| Column | Type | Meaning |
|---|---|---|
| action | varchar(60) | e.g. `shipment.created`, `shipment.status_changed`, `exception.resolved`, `auth.login` |
| entity_type / entity_id | varchar / bigint | polymorphic-lite reference |
| meta | json | contextual payload (changed fields, numbers, lane codes…) |
| ip_address | varchar(45) | request IP where available |

## 4. Derived metrics

| Metric | Formula | Where |
|---|---|---|
| Delay hours | `(delivered_at or estimated_arrival or expected_arrival) − expected_arrival` | `EtaService::forShipment` |
| Delay severity | `<=0 NONE`, `<=6 LOW`, `<=24 MEDIUM`, `>24 HIGH` | `EtaService::severity` |
| SLA breach | `delay_hours > lane.delay_threshold_hours` | ETA payload `breaches_lane_threshold` |
| On-time rate | delivered shipments with `delay_hours <= 0` ÷ delivered shipments | Dashboard lane stats |
| Average delay | mean `delay_hours` over delayed shipments | Dashboard lane stats |
| Resolution time | `resolved_at − detected_at` in hours | Exception presenter / lane stats |
| Progress % | status step position blended with schedule | `Shipment::progressPercent` |

## 5. Route map

| Area | Web (session) | API (Bearer) |
|---|---|---|
| Auth | `GET/POST /login`, `POST /logout` | `POST /api/login`, `/register`, `GET /api/user`, `POST /api/logout` |
| Dashboard | `GET /dashboard` | `GET /api/dashboard` |
| Shipments | `GET /shipments`, `/{id}`, create/edit/advance/tracking/exceptions (staff) | `/api/shipments` CRUD, `/status`, `/tracking`, `/exceptions` |
| Exceptions | `PATCH /exceptions/{id}` (staff) | `GET /api/exceptions`, `PATCH /api/exceptions/{id}` |
| Admin | `/admin/{carriers,locations,lanes,users,audit}` | carriers/locations/lanes write endpoints (admin) |
| Notifications | `/notifications`, badge + mark-read | `/api/notifications/*` |
| Weather | `/weather/current`, `/geocode` | `/api/weather/current`, `/api/geocode` |
| Docs | `/api-docs` | — |
