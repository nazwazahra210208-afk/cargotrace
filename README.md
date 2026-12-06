# CargoTrace — Global Shipment Visibility & Tracking Platform

CargoTrace is a web-based maritime and cargo shipment visibility platform built with **Laravel**, **MySQL**, **Tailwind CSS**, **Leaflet.js**, **Chart.js**, and a **JSON REST API**. It enables administrators, logistics operators, and customers to manage shipment lifecycles, record chronological tracking events, visualize route coordinates on interactive maps, evaluate deterministic ETA delays, manage operational exceptions, receive in-app notifications, and inspect audit logs.

---

## Problem & Solution
- **Problem:** Shipment status, route progress, and operational exceptions are often fragmented across carriers, leaving customers and logistics operators without centralized visibility or clear delay accountability.
- **Solution:** CargoTrace centralizes shipment lifecycle state transitions (`CREATED` → `BOOKED` → `PICKED_UP` → `IN_TRANSIT` → `DELIVERED`), chronological tracking timelines, interactive Leaflet maps with tracking point markers, deterministic ETA delay evaluation, exception workflows (`OPEN` → `INVESTIGATING` → `RESOLVED`), operational Chart.js dashboards, in-app notifications, and REST APIs.

---

## Core Features
1. **Role-Based Access Control (RBAC):**
   - **Administrator:** Manage users, carriers, locations, shipments, operational metrics, and filterable system audit logs.
   - **Logistics Operator:** Create shipments, enforce forward-only lifecycle transitions, record chronological tracking events with coordinates, and manage exceptions (`OPEN` → `INVESTIGATING` → `RESOLVED`).
   - **Customer:** View only owned shipments (server-enforced authorization on web & API), inspect cargo items, maps, weather, timelines, and manage in-app notifications.
2. **Deterministic Business Rules (`app/Services/`):**
   - **Lifecycle State Machine (`ShipmentService`):** Enforces valid forward transitions (`CREATED` → `BOOKED` → `PICKED_UP` → `IN_TRANSIT` → `DELIVERED`) and locks terminal `DELIVERED` shipments.
   - **Chronological Tracking (`TrackingService`):** Prevents inserting tracking events with timestamps earlier than the latest recorded event and distinguishes normal events from exception events.
   - **ETA & Delay Rules (`EtaService`):** Configurable thresholds (`config/cargotrace.php`) evaluating `0–6h: LOW`, `>6–24h: MEDIUM`, `>24h: HIGH`.
   - **Exception Management (`ExceptionService`):** Supports `CUSTOMS_HOLD`, `WEATHER_DELAY`, `PORT_CONGESTION`, `DAMAGED`, `MISROUTED`, and `DOCUMENTATION_ISSUE`.
3. **Interactive Map & External APIs:**
   - **Leaflet.js + OpenStreetMap:** Plots origin, destination, and intermediate tracking points with popups (status, time, location).
   - **WeatherService:** Uses OpenWeatherMap (when `WEATHER_API_KEY` is configured) or Open-Meteo fallback via Laravel HTTP Client with timeout/error handling (informational only).
   - **GeocodingService:** Auto-resolves coordinates via OpenStreetMap Nominatim when creating locations without manual lat/lon.
4. **Operational Dashboard, Search, Filter & Pagination:**
   - Real-time database metrics (`Total`, `In Transit`, `Delivered`, `Delayed`, `Open Exceptions`, `Delay Rate`, `Exception Rate`), Chart.js visualizations, and server-side search/filtering/sorting/pagination.

---

## Tech Stack
- **Backend:** PHP 8.3+, Laravel 13, Eloquent ORM, MySQL 8+
- **Frontend:** Blade Templates, Tailwind CSS, Vanilla JavaScript, Chart.js
- **Maps & External APIs:** Leaflet.js, OpenStreetMap Tiles, Nominatim Geocoding, OpenWeatherMap / Open-Meteo
- **Testing & Docs:** PHPUnit Feature Tests, Postman Collection (`docs/CargoTrace.postman_collection.json`), Technical Docs (`docs/TECHNICAL_DOCUMENTATION.md`)

---

## Installation & Setup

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
Update `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` in `.env`. Optionally configure `WEATHER_API_KEY` and delay thresholds (`CARGOTRACE_DELAY_LOW_HOURS`, `CARGOTRACE_DELAY_MEDIUM_HOURS`, `CARGOTRACE_GROUP_SLA_HOURS`).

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

## Live Deployment & Demo Accounts
- **Live URL:** [https://web-production-cb949254.up.railway.app](https://web-production-cb949254.up.railway.app)
- **Public Shipment Lookup:** [https://web-production-cb949254.up.railway.app/track](https://web-production-cb949254.up.railway.app/track)

| Role | Email | Password |
| :--- | :--- | :--- |
| **Administrator** | `admin@cargotrace.com` | `password123` |
| **Logistics Operator** | `operator@cargotrace.com` | `password123` |
| **Customer** | `customer@cargotrace.com` | `password123` |

*(Credentials are defined in `database/seeders/DatabaseSeeder.php`.)*

---

## REST API & Postman Collection
Import `docs/CargoTrace.postman_collection.json` into Postman, or call the JSON endpoints:
- `POST /api/register`, `POST /api/login`, `POST /api/logout`, `GET /api/user`
- `GET /api/dashboard/metrics`
- `GET /api/notifications`, `PATCH /api/notifications/{id}/read`
- `GET /api/shipments` (filters: `search`, `shipment_number`, `status`, `carrier_id`, `origin_location_id`, `destination_location_id`, `date_from`, `date_to`, `delayed`, `sort_by`, `sort_dir`, `per_page`)
- `POST /api/shipments`, `GET /api/shipments/{id}`, `PUT/PATCH /api/shipments/{id}`, `DELETE /api/shipments/{id}`
- `GET /api/shipments/{id}/tracking`, `POST /api/shipments/{id}/tracking`
- `GET /api/carriers`, `POST /api/carriers`, `GET /api/locations`, `POST /api/locations`
- `GET /api/shipments/{id}/exceptions`, `POST /api/shipments/{id}/exceptions`, `PATCH /api/exceptions/{id}`

---

## Running Automated Tests
With MySQL configured in `phpunit.xml` (`cargotrace_test`):
```bash
php artisan test --filter=CargoTraceTest
```
Or using SQLite in-memory (with `pdo_sqlite` enabled):
```bash
DB_CONNECTION=sqlite DB_DATABASE=:memory: php artisan test
```

---

## Documentation & Attributions
- Architecture, ERD, Data Dictionary, Known Limitations & Future Work: [docs/TECHNICAL_DOCUMENTATION.md](docs/TECHNICAL_DOCUMENTATION.md)
- Postman Collection: [docs/CargoTrace.postman_collection.json](docs/CargoTrace.postman_collection.json)
- **Attributions:** Laravel (MIT), Tailwind CSS (MIT), Leaflet.js (BSD-2-Clause), OpenStreetMap / Nominatim (ODbL), Chart.js (MIT), OpenWeatherMap / Open-Meteo.
