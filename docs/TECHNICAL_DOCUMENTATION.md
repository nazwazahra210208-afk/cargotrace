# CargoTrace Technical Documentation

## 1. Layered Architecture

```mermaid
flowchart LR
    Browser["Browser / API Client"] --> Routes["Routes & Middleware (auth, role)"]
    Routes --> Controllers["Web & API Controllers"]
    Controllers --> Services["Business Service Layer (ShipmentService, TrackingService, EtaService, ExceptionService, NotificationService, AuditLogService)"]
    Services --> Models["Eloquent Models & MySQL"]
    Services --> External["External HTTP Services (WeatherService, GeocodingService)"]
```

- **Controllers (`app/Http/Controllers/`)**: Handle HTTP request validation, authentication, role checks, and response rendering/JSON serialization without embedding business rules.
- **Business Services (`app/Services/`)**:
  - `ShipmentService`: Lifecycle state machine (`CREATED` → `BOOKED` → `PICKED_UP` → `IN_TRANSIT` → `DELIVERED`), terminal lock enforcement, transactional creation with `shipment_items`, and server-side search/filter/sort/pagination.
  - `TrackingService`: Appends historical `TrackingEvent` records, enforces chronological `occurred_at` ordering, updates shipment status if a forward milestone is provided, and notifies the shipment owner.
  - `EtaService`: Deterministic delay calculation comparing `expected_arrival_date` (end of day) against `actual_arrival_at` (when `DELIVERED`), revised `estimated_arrival_at`, or current timestamp using configurable thresholds in `config/cargotrace.php`.
  - `ExceptionService`: Validates official exception types (`CUSTOMS_HOLD`, `WEATHER_DELAY`, `PORT_CONGESTION`, `DAMAGED`, `MISROUTED`, `DOCUMENTATION_ISSUE`), severity (`LOW`, `MEDIUM`, `HIGH`), manages `OPEN` → `INVESTIGATING` → `RESOLVED` transitions, and inserts an `is_exception = true` timeline marker.
  - `WeatherService` & `GeocodingService`: External integrations via Laravel HTTP Client (`Http::timeout(5)`) with graceful fallback on timeout or API failure.

---

## 2. Entity Relationship Diagram (ERD) & Cardinality

```mermaid
erDiagram
    users ||--o{ shipments : "owns (customer)"
    users ||--o{ tracking_events : "records (created_by)"
    users ||--o{ shipment_exceptions : "reports (reported_by)"
    users ||--o{ notifications : "receives"
    users ||--o{ audit_logs : "performs"
    carriers ||--o{ shipments : "transports"
    locations ||--o{ shipments : "origin_location_id"
    locations ||--o{ shipments : "destination_location_id"
    shipments ||--o{ shipment_items : "contains"
    shipments ||--o{ tracking_events : "tracks"
    shipments ||--o{ shipment_exceptions : "experiences"
    shipments ||--o{ notifications : "triggers"
```

### Data Dictionary
- **`users`**: `id`, `name`, `email` (unique), `password`, `api_token` (SHA-256 unique nullable), `role` (`admin` | `operator` | `customer`), timestamps.
- **`carriers`**: `id`, `name`, `code` (unique), `contact_number`, timestamps.
- **`locations`**: `id`, `name`, `city`, `country`, `latitude` (10,7), `longitude` (10,7), timestamps.
- **`shipments`**: `id`, `shipment_number` (unique), `user_id` (FK), `carrier_id` (FK), `origin_location_id` (FK), `destination_location_id` (FK), `cargo_type`, `weight`, `volume`, `expected_departure_date`, `expected_arrival_date`, `estimated_arrival_at`, `actual_arrival_at`, `status`, `is_delayed`, `delay_hours`, `delay_severity`, `delay_reason`, timestamps.
- **`shipment_items`**: `id`, `shipment_id` (FK), `item_name`, `sku`, `quantity`, `weight`, `volume`, `description`, timestamps.
- **`tracking_events`**: `id`, `shipment_id` (FK), `status`, `location_description`, `latitude`, `longitude`, `description`, `occurred_at`, `is_exception`, `created_by` (FK), timestamps.
- **`shipment_exceptions`**: `id`, `shipment_id` (FK), `exception_type`, `severity`, `status` (`OPEN` | `INVESTIGATING` | `RESOLVED`), `description`, `resolution_notes`, `reported_by` (FK), `detected_at`, `resolved_at`, timestamps.
- **`notifications`**: `id`, `user_id` (FK), `shipment_id` (FK nullable), `title`, `message`, `type`, `read_at`, timestamps.
- **`audit_logs`**: `id`, `user_id` (FK), `action`, `target_entity`, `details`, timestamps.

---

## 3. Known Limitations & Future Work
- **Notifications Channel**: Currently uses in-app database notifications (`notifications` table). Email / webhook alerts can be added via Laravel Mailables and queued jobs.
- **API Token Scope**: Uses single hashed `api_token` per user for simplicity; upgrading to Laravel Sanctum enables multi-device personal access tokens with expiration policies.
- **Route Geometry**: Leaflet plots origin, intermediate tracking event coordinates, and destination with straight geodesic polylines rather than maritime sea-lane routing APIs.
- **Weather Disclaimer**: Destination port weather data is strictly informational and never claimed as a predictive delay model.

---

## 4. Third-Party Attributions
- **Laravel Framework** — MIT License
- **Tailwind CSS** (CDN) — MIT License
- **Leaflet.js** — BSD-2-Clause License
- **OpenStreetMap & Nominatim Geocoding** — ODbL / OpenStreetMap contributors
- **Chart.js** — MIT License
- **OpenWeatherMap / Open-Meteo API** — Destination port weather visibility
