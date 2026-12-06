# CargoTrace — Global Shipment Visibility & Tracking Platform

[![Laravel](https://img.shields.io/badge/Laravel-13.x-FF2D20?style=flat-square&logo=laravel)](https://laravel.com)
[![PHP](https://img.shields.io/badge/PHP-8.3%2B-777BB4?style=flat-square&logo=php)](https://www.php.net)
[![MySQL](https://img.shields.io/badge/MySQL-8%2B-4479A1?style=flat-square&logo=mysql&logoColor=white)](https://www.mysql.com)
[![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-CDN-06B6D4?style=flat-square&logo=tailwindcss&logoColor=white)](https://tailwindcss.com)
[![Leaflet](https://img.shields.io/badge/Leaflet.js-OpenStreetMap-199900?style=flat-square&logo=leaflet)](https://leafletjs.com)

**CargoTrace** is a full-stack maritime and cargo shipment visibility platform built with **Laravel**, **MySQL**, **Tailwind CSS**, **Leaflet.js**, **Chart.js**, and a **JSON REST API**. It is designed as an engineering-focused software portfolio project featuring deterministic business rules, strict server-side Role-Based Access Control (RBAC), layered service architecture, external API integrations, automated feature tests, and live cloud deployment.

---

## Live Deployment & Demo Accounts

- **Live Application:** [https://web-production-cb949254.up.railway.app](https://web-production-cb949254.up.railway.app)
- **Public Shipment Lookup:** [https://web-production-cb949254.up.railway.app/track](https://web-production-cb949254.up.railway.app/track)
- **GitHub Repository:** [https://github.com/nazwazahra210208-afk/cargotrace](https://github.com/nazwazahra210208-afk/cargotrace)

| Role | Email | Password | Portal Capabilities |
| :--- | :--- | :--- | :--- |
| **Administrator** | `admin@cargotrace.com` | `password123` | Manage users, carriers, locations, shipments, operational analytics, and filterable audit logs |
| **Logistics Operator** | `operator@cargotrace.com` | `password123` | Create shipments, enforce forward-only lifecycle transitions, record chronological tracking events, and resolve exceptions |
| **Customer** | `customer@cargotrace.com` | `password123` | View owned shipments only, inspect route maps, weather visibility, timeline, exceptions, and in-app notifications |

*(Demo accounts and synthetic sample shipments `CRG-2026-001` through `CRG-2026-005` are seeded by `database/seeders/DatabaseSeeder.php`.)*

---

## Problem & Solution

### Problem Statement
- Shipment statuses, transit checkpoints, and carrier details are frequently fragmented across separate channels.
- Customers lack transparent, real-time visibility into route progress, cargo manifest items, and updated ETAs.
- Delays and operational disruptions (such as customs holds or port congestion) are not tracked centrally.
- Logistics operators lack an operational dashboard to prioritize delayed shipments and active exceptions.

### CargoTrace Solution
- Centralizes shipment management, carriers, port hubs, cargo items, and chronological tracking histories.
- Enforces a deterministic 5-stage shipment lifecycle state machine and terminal delivery lock at the backend.
- Visualizes origin ports, destination ports, and intermediate tracking coordinates on an interactive **Leaflet.js + OpenStreetMap** map.
- Evaluates ETA delays deterministically with configurable thresholds and manages exception workflows (`OPEN` → `INVESTIGATING` → `RESOLVED`).
- Provides live database-driven KPI dashboards (**Chart.js**), server-side search/filter/pagination, in-app notifications, audit trails, and a documented JSON REST API.

---

## Scope & System Boundaries

- **In Scope:**
  - Shipment lifecycle state machine & backend transition validation
  - Historical chronological tracking timeline & interactive coordinate map
  - Deterministic ETA/delay rules & exception workflow management
  - Server-side RBAC (Admin, Logistics Operator, Customer)
  - RESTful JSON API with Bearer token authentication & Postman collection
  - External API integrations (Weather & Geocoding) with timeout/error fallback
  - Database-backed dashboards, search/filter/pagination, notifications, audit logs, automated tests, and cloud deployment
- **Out of Scope:**
  - Direct production EDI/API integration with real customs agencies or commercial shipping lines
  - Financial billing, invoicing, or online payment processing
  - Physical hardware GPS IoT device streaming
  - AI/ML predictive delay modeling (replaced by auditable deterministic rules)

---

## User Roles & Permissions (RBAC)

All web routes (`auth`, `role` middleware in `app/Http/Middleware/CheckRole.php`) and API endpoints enforce authorization strictly on the server:

| Feature / Resource | Administrator | Logistics Operator | Customer |
| :--- | :---: | :---: | :---: |
| Manage Users, Carriers, Locations | ✅ | ❌ (`403`) | ❌ (`403`) |
| View System Audit Logs | ✅ | ❌ (`403`) | ❌ (`403`) |
| Create & Update Shipments | ✅ | ✅ | ❌ (`403`) |
| Delete Shipments | ✅ | ❌ (`403`) | ❌ (`403`) |
| Advance Shipment Status (`CREATED` → `DELIVERED`) | ✅ | ✅ | ❌ (`403`) |
| Record Chronological Tracking Events | ✅ | ✅ | ❌ (`403`) |
| Report & Resolve Exceptions (`OPEN` → `RESOLVED`) | ✅ | ✅ | ❌ (`403`) |
| View Operational Dashboard & Metrics | ✅ | ✅ | ❌ (`403`) |
| View Owned Shipments, Map, Timeline & Notifications | ✅ (All) | ✅ (All) | ✅ (Own Only; `403` on others) |

---

## Core Features & Business Rules

### 1. Shipment Lifecycle & State Machine (`ShipmentService`)
```text
CREATED ──▶ BOOKED ──▶ PICKED_UP ──▶ IN_TRANSIT ──▶ DELIVERED (Terminal Lock)
```
- Status transitions are validated on the backend via `config/cargotrace.php` and `App\Services\ShipmentService::assertValidTransition()`.
- Skipping stages (e.g., `CREATED` → `DELIVERED`) or reverting backward (e.g., `IN_TRANSIT` → `BOOKED`) is rejected (`422` in API, validation error in web).
- Once a shipment reaches **`DELIVERED`**, it is terminally locked and cannot revert to any earlier status; `actual_arrival_at` is recorded automatically.

### 2. Chronological Tracking Timeline (`TrackingService`)
- Tracking events are append-only historical records (`tracking_events`), preserving prior events on every update.
- Enforces chronological order: submitting an event with `occurred_at` earlier than the shipment's latest event is rejected.
- Distinguishes **Normal** tracking milestones from **Exception** markers (`is_exception = true`) and derives the shipment's **Current Location** from the latest valid event.

### 3. Deterministic ETA, Delay Evaluation & Exception Workflow (`EtaService`, `ExceptionService`)
- **Delay Evaluation:** Compares `expected_arrival_date` (end of day) against `actual_arrival_at` (when `DELIVERED`), revised `estimated_arrival_at`, or current time:
  - `0 – 6 hours` late: **`LOW`**
  - `>6 – 24 hours` late: **`MEDIUM`**
  - `>24 hours` late: **`HIGH`**
  - Thresholds are configurable via `.env` (`CARGOTRACE_DELAY_LOW_HOURS`, `CARGOTRACE_DELAY_MEDIUM_HOURS`, `CARGOTRACE_GROUP_SLA_HOURS`).
- **Exception Management:**
  - Supported types: `CUSTOMS_HOLD`, `WEATHER_DELAY`, `PORT_CONGESTION`, `DAMAGED`, `MISROUTED`, `DOCUMENTATION_ISSUE`.
  - Severities: `LOW`, `MEDIUM`, `HIGH`.
  - Lifecycle: `OPEN` → `INVESTIGATING` → `RESOLVED` (records `detected_at`, `resolved_at`, `description`, and `resolution_notes`).

### 4. Interactive Map & External APIs (`WeatherService`, `GeocodingService`)
- **Leaflet.js + OpenStreetMap:** Displays Origin (green), Destination (red), and chronological Tracking Points (navy for normal, amber for exceptions) with status/time/location popups and OpenStreetMap attribution.
- **Weather Integration (`WeatherService`):** Queries **OpenWeatherMap** (when `WEATHER_API_KEY` is configured) or **Open-Meteo** fallback via Laravel HTTP Client (`Http::timeout(5)`), gracefully returning an unavailable fallback on timeout/error. *Note: Destination weather is strictly informational and never claimed as predictive proof of delay.*
- **Geocoding Integration (`GeocodingService`):** Automatically resolves port coordinates via **OpenStreetMap Nominatim** when creating a location without manual latitude/longitude.

### 5. Dashboard, Server-Side Search/Filter/Pagination & Notifications
- **Live DB Metrics & Charts:** Displays Total Shipments, In Transit, Delivered, Delayed (+ Delay Rate %), Open Exceptions (+ Exception Rate %), plus **Chart.js** charts by status and carrier.
- **Server-Side Filtering & Pagination:** Filter by tracking number/cargo keyword, status, carrier, origin/destination, date range, delay status, and sort order (`paginate(10)`).
- **In-App Notifications & Audit Logs:** Notifies customers on shipment creation, status updates, tracking updates, and exceptions; logs critical mutations in `audit_logs`.

---

## System Architecture

CargoTrace follows a **Layered Service Architecture** separating HTTP transport from domain rules:

```mermaid
flowchart LR
    Client["Browser / REST Client"] --> Routes["Routes & Middleware (auth, role)"]
    Routes --> Controllers["Web & API Controllers"]
    Controllers --> Services["Business Service Layer (ShipmentService, TrackingService, EtaService, ExceptionService, NotificationService, AuditLogService)"]
    Services --> DB["Eloquent ORM & MySQL 8+"]
    Services --> External["External APIs (WeatherService, GeocodingService)"]
```

- **Controllers (`app/Http/Controllers/`):** Request validation, auth checks, HTTP/JSON formatting.
- **Services (`app/Services/`):** Transactional business rules, state machine validation, delay computation, audit logging, and notification dispatch.
- **Models (`app/Models/`):** Strict `$fillable` mass-assignment protection, type casts, and Eloquent relationships.

---

## Entity Relationship Diagram (ERD) & Data Dictionary

```mermaid
erDiagram
    USERS ||--o{ SHIPMENTS : owns
    USERS ||--o{ AUDIT_LOGS : performs
    USERS ||--o{ NOTIFICATIONS : receives
    USERS ||--o{ TRACKING_EVENTS : records
    CARRIERS ||--o{ SHIPMENTS : operates
    LOCATIONS ||--o{ SHIPMENTS : originates_from
    LOCATIONS ||--o{ SHIPMENTS : arrives_at
    SHIPMENTS ||--o{ SHIPMENT_ITEMS : contains
    SHIPMENTS ||--o{ TRACKING_EVENTS : tracks
    SHIPMENTS ||--o{ SHIPMENT_EXCEPTIONS : experiences
    SHIPMENTS ||--o{ NOTIFICATIONS : triggers

    USERS {
        bigint id PK
        string name
        string email UK
        string role
    }

    CARRIERS {
        bigint id PK
        string code UK
        string name
        string contact_number
    }

    LOCATIONS {
        bigint id PK
        string name
        string city
        string country
        decimal latitude
        decimal longitude
    }

    SHIPMENTS {
        bigint id PK
        string shipment_number UK
        bigint user_id FK
        bigint carrier_id FK
        bigint origin_location_id FK
        bigint destination_location_id FK
        string cargo_type
        date expected_arrival_date
        string status
        boolean is_delayed
    }

    SHIPMENT_ITEMS {
        bigint id PK
        bigint shipment_id FK
        string item_name
        string sku
        int quantity
    }

    TRACKING_EVENTS {
        bigint id PK
        bigint shipment_id FK
        bigint created_by FK
        string status
        string location_description
        timestamp occurred_at
        boolean is_exception
    }

    SHIPMENT_EXCEPTIONS {
        bigint id PK
        bigint shipment_id FK
        string exception_type
        string severity
        string status
        timestamp detected_at
        timestamp resolved_at
    }

    NOTIFICATIONS {
        bigint id PK
        bigint user_id FK
        bigint shipment_id FK
        string title
        string type
        timestamp read_at
    }

    AUDIT_LOGS {
        bigint id PK
        bigint user_id FK
        string action
        string target_entity
        text details
    }
```

*(Static ERD image export is also available in [`Tabel ERD Cargo.png`](Tabel%20ERD%20Cargo.png).)*

### Data Dictionary (9 Tables)

| Table | Purpose | Key Columns & Constraints |
| :--- | :--- | :--- |
| **`users`** | System accounts & RBAC roles | `id` (PK), `name`, `email` (Unique), `password`, `api_token` (Unique nullable, SHA-256), `role` (`admin` / `operator` / `customer`), `timestamps` |
| **`carriers`** | Shipping lines / fleet operators | `id` (PK), `name`, `code` (Unique), `contact_number` (nullable), `timestamps` |
| **`locations`** | Ports, warehouses & hub coordinates | `id` (PK), `name`, `city`, `country`, `latitude` (`10,7`), `longitude` (`10,7`), `timestamps` |
| **`shipments`** | Core shipment entity & ETA/delay state | `id` (PK), `shipment_number` (Unique), `user_id` (FK), `carrier_id` (FK), `origin_location_id` (FK), `destination_location_id` (FK), `cargo_type`, `weight`, `volume`, `expected_departure_date`, `expected_arrival_date` (Indexed), `estimated_arrival_at`, `actual_arrival_at`, `status` (Indexed), `is_delayed` (Indexed), `delay_hours`, `delay_severity`, `delay_reason`, `timestamps` |
| **`shipment_items`** | Cargo item manifest per shipment | `id` (PK), `shipment_id` (FK → `shipments`), `item_name`, `sku`, `quantity`, `weight`, `volume`, `description`, `timestamps` |
| **`tracking_events`** | Append-only chronological tracking log | `id` (PK), `shipment_id` (FK → `shipments`), `status`, `location_description`, `latitude`, `longitude`, `description`, `occurred_at` (Composite index with `shipment_id`), `is_exception` (bool), `created_by` (FK → `users`), `timestamps` |
| **`shipment_exceptions`** | Disruption & resolution tracking | `id` (PK), `shipment_id` (FK → `shipments`), `exception_type`, `severity`, `status` (`OPEN` / `INVESTIGATING` / `RESOLVED`), `description`, `resolution_notes`, `reported_by` (FK → `users`), `detected_at`, `resolved_at`, `timestamps` |
| **`notifications`** | In-app customer/user alerts | `id` (PK), `user_id` (FK → `users`), `shipment_id` (FK → `shipments`, nullable), `title`, `message`, `type`, `read_at` (Indexed with `user_id`), `timestamps` |
| **`audit_logs`** | Immutable activity audit trail | `id` (PK), `user_id` (FK → `users`), `action`, `target_entity`, `details`, `timestamps` |

### Cardinality & Design Decisions
- **`users` 1 → 0..N `shipments`**: Each customer can own multiple shipments while each shipment belongs to one customer (`cascadeOnDelete`).
- **`locations` 1 → 0..N `shipments` (dual FK)**: Separated into `origin_location_id` and `destination_location_id` (`different:origin_location_id` validated) to reuse master port coordinates cleanly.
- **`shipments` 1 → 0..N `tracking_events` & `shipment_exceptions`**: Events and exceptions are never overwritten; each milestone or issue is stored as a timestamped historical row.
- **`shipments` 1 → 0..N `shipment_items`**: Separates cargo line-item manifests from shipment header metadata.

---

## REST API & Postman Collection

Import [`docs/CargoTrace.postman_collection.json`](docs/CargoTrace.postman_collection.json) into Postman (`base_url` variable defaults to `http://127.0.0.1:8000` and can be pointed to `https://web-production-cb949254.up.railway.app`).

| Category | Method & Endpoint | Access | Notes |
| :--- | :--- | :--- | :--- |
| **Auth** | `POST /api/register` | Public | Registers a `customer` account and returns Bearer token (`201`) |
| **Auth** | `POST /api/login` | Public | Authenticates credentials and issues Bearer token (`200` / `401`) |
| **Auth** | `POST /api/logout`, `GET /api/user` | Authenticated | Revokes token or returns current user profile (`200` / `401`) |
| **Metrics** | `GET /api/dashboard/metrics` | Authenticated | Role-scoped totals, delayed count, open exceptions, delay rate |
| **Notifications** | `GET /api/notifications`, `PATCH /api/notifications/{id}/read` | Authenticated | List recent alerts and mark as read (`200` / `403` / `404`) |
| **Shipments** | `GET /api/shipments` | Authenticated | Paginated & filterable (`search`, `shipment_number`, `status`, `carrier_id`, `origin_location_id`, `destination_location_id`, `date_from`, `date_to`, `delayed`, `sort_by`, `sort_dir`, `per_page`) |
| **Shipments** | `POST /api/shipments` | Admin / Operator | Creates shipment (`CREATED`), items, initial tracking event (`201` / `422`) |
| **Shipments** | `GET /api/shipments/{id}` | Admin / Operator / Owner | Returns shipment, relations, items, timeline, exceptions & `eta_evaluation` |
| **Shipments** | `PUT/PATCH /api/shipments/{id}` | Admin / Operator | Updates shipment with strict status state-machine validation (`200` / `422`) |
| **Shipments** | `DELETE /api/shipments/{id}` | Admin Only | Deletes shipment and logs audit entry (`200` / `403`) |
| **Tracking** | `GET /api/shipments/{id}/tracking` | Admin / Operator / Owner | Returns chronological tracking events (`200` / `403`) |
| **Tracking** | `POST /api/shipments/{id}/tracking` | Admin / Operator | Appends event with chronological `occurred_at` validation (`201` / `422`) |
| **Master Data** | `GET /api/carriers`, `GET /api/locations` | Authenticated | Lists carriers and locations (`200`) |
| **Master Data** | `POST /api/carriers`, `POST /api/locations` | Admin Only | Creates carrier or location with auto-geocoding fallback (`201` / `403`) |
| **Exceptions** | `GET /api/shipments/{id}/exceptions` | Admin / Operator / Owner | Lists shipment exceptions (`200` / `403`) |
| **Exceptions** | `POST /api/shipments/{id}/exceptions` | Admin / Operator | Reports exception (`OPEN`) + adds timeline exception marker (`201`) |
| **Exceptions** | `PATCH /api/exceptions/{id}` | Admin / Operator | Transitions exception (`OPEN` → `INVESTIGATING` → `RESOLVED`) (`200` / `422`) |

---

## Tech Stack

- **Backend:** PHP 8.3+ (tested on PHP 8.5), Laravel 13, Eloquent ORM, MySQL 8+
- **Frontend:** Blade Templates, Tailwind CSS, Vanilla JavaScript, Chart.js
- **Maps & External APIs:** Leaflet.js, OpenStreetMap Tiles, Nominatim Geocoding API, OpenWeatherMap / Open-Meteo Weather API
- **Testing & Deployment:** PHPUnit 12 Feature Tests, Postman Collection, Docker (`Dockerfile`, `start.sh`), Railway

---

## Local Installation & Setup

1. **Clone the repository:**
   ```bash
   git clone https://github.com/nazwazahra210208-afk/cargotrace.git
   cd cargotrace
   ```

2. **Install PHP dependencies:**
   ```bash
   composer install
   ```

3. **Configure environment variables:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Configure database credentials (`DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`) and optional CargoTrace variables in `.env`:
   ```env
   WEATHER_API_KEY=
   CARGOTRACE_DELAY_LOW_HOURS=6
   CARGOTRACE_DELAY_MEDIUM_HOURS=24
   CARGOTRACE_GROUP_SLA_HOURS=12
   ```

4. **Run database migrations and seeders:**
   ```bash
   php artisan migrate --seed
   ```

5. **Start the local development server:**
   ```bash
   php artisan serve
   ```
   Open `http://127.0.0.1:8000` in your browser.

---

## Deployment (Docker & Railway)

The repository includes `Dockerfile`, `nixpacks.toml`, and `start.sh` for containerized cloud deployment:
- `Dockerfile` installs PHP 8.4 CLI extensions (`pdo_mysql`, `mbstring`, `xml`, `curl`, `zip`) and runs `composer install --no-dev --optimize-autoloader --no-interaction`.
- `start.sh` clears cached config/routes, runs `php artisan migrate --force` and `php artisan db:seed --force`, and starts the HTTP server on `0.0.0.0:$PORT`.
- Production environment variables should enforce `APP_ENV=production` and `APP_DEBUG=false`.

---

## Automated Testing & Verification

Run the feature test suite in `tests/Feature/CargoTraceTest.php`:

Using MySQL (`cargotrace_test` configured in `phpunit.xml`):
```bash
php artisan test --filter=CargoTraceTest
```

Or using SQLite in-memory (when `pdo_sqlite` and `sqlite3` PHP extensions are enabled):
```bash
DB_CONNECTION=sqlite DB_DATABASE=:memory: php artisan test --filter=CargoTraceTest
```

### Verified Test Coverage (`11` Tests, `93` Assertions Passed)
- Valid/invalid authentication & unauthenticated route redirects
- Server-side RBAC boundaries across Admin, Operator, and Customer isolation (`403` on unauthorized web & API access)
- Full 5-stage shipment lifecycle transitions, invalid transition rejection, and terminal `DELIVERED` lock
- Chronological tracking event timestamp validation & coordinate storage
- Deterministic ETA & delay severity calculations (`ON_TIME`, `LOW`, `MEDIUM`, `HIGH`)
- Exception workflow (`OPEN` → `INVESTIGATING` → `RESOLVED`), timeline exception marker, and in-app notifications
- REST API authentication (`401`), ownership (`403`), server-side filtering, pagination, and notification read endpoints
- External Weather & Geocoding API graceful failure fallback using `Http::fake()`
- Full seeder execution and `200 OK` rendering verification across all Admin, Operator, Customer, Tracking, and Auth Blade views

---

## Documentation, Known Limitations & Future Work

- **Detailed Technical Docs:** See [`docs/TECHNICAL_DOCUMENTATION.md`](docs/TECHNICAL_DOCUMENTATION.md)
- **Postman Collection:** See [`docs/CargoTrace.postman_collection.json`](docs/CargoTrace.postman_collection.json)

### Known Limitations & Future Work
- **Notification Delivery:** Notifications are stored in-app (`notifications` table); queued email/webhook notifications can be added in future iterations.
- **API Token Scope:** Uses a single hashed `api_token` column per user; migrating to Laravel Sanctum enables multi-device tokens and fine-grained token abilities.
- **Route Geometry:** Leaflet renders geodesic straight polylines connecting origin, intermediate tracking events, and destination rather than maritime sea-lane routing APIs.

---

## Third-Party Libraries & Attributions
- **Laravel Framework** — MIT License
- **Tailwind CSS** — MIT License
- **Leaflet.js** — BSD-2-Clause License
- **OpenStreetMap & Nominatim Geocoding** — ODbL / OpenStreetMap contributors
- **Chart.js** — MIT License
- **OpenWeatherMap / Open-Meteo** — Destination port weather visibility APIs
