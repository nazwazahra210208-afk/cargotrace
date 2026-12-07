# LAPORAN PROYEK AKHIR (UAS) — CARGOTRACE: GLOBAL SHIPMENT VISIBILITY & TRACKING PLATFORM

**Disusun guna memenuhi tugas mata kuliah Pemrograman Web**

---

## Halaman Identitas & Tautan Proyek

| Keterangan | Detail |
| :--- | :--- |
| **Nama Proyek** | CargoTrace — Global Shipment Visibility & Tracking Platform |
| **Mata Kuliah** | Pemrograman Web / Web Programming |
| **Nama Mahasiswa** | Nazwa Zahra Sabrina (`250180121`) |
| **Program Studi / Jurusan** | Program Studi Sistem Informasi, Jurusan Teknik Elektro, Fakultas Teknik |
| **Institusi** | Universitas Malikussaleh (2026) |
| **Dosen Pengampu** | Muhammad Ikhwani, S. Pd.I., M. Sc |
| **Repository GitHub** | `https://github.com/nazwazahra210208-afk/cargotrace` |
| **Live URL Aplikasi** | `https://web-production-cb949254.up.railway.app` |
| **Halaman Pelacakan Publik** | `https://web-production-cb949254.up.railway.app/track` |
| **Postman Collection** | `docs/CargoTrace.postman_collection.json` |

### Akun Demo (Seeder Database)

| Role | Email | Password |
| :--- | :--- | :--- |
| **Administrator** | `admin@cargotrace.com` | `password123` |
| **Logistics Operator** | `operator@cargotrace.com` | `password123` |
| **Customer** | `customer@cargotrace.com` | `password123` |

---

## BAB I — PENDAHULUAN

### 1.1 Latar Belakang Masalah
Dalam operasional logistik dan pengiriman kargo maritim, informasi status perjalanan sering kali tersebar di berbagai pihak. Hal ini menimbulkan beberapa kendala utama:
1. Informasi status pengiriman dan perpindahan pelabuhan sulit dipantau secara terpusat.
2. Pelanggan (*customer*) tidak mengetahui lokasi terkini, estimasi waktu tiba (*Estimated Time of Arrival / ETA*), maupun riwayat perjalanan kargo secara transparan.
3. Keterlambatan pengiriman dan gangguan operasional (*exception*) seperti penahanan bea cukai atau kemacetan pelabuhan tidak terklasifikasi dengan aturan yang jelas.
4. Operator logistik membutuhkan dashboard operasional berbasis data aktual untuk memprioritaskan pengiriman yang terlambat atau mengalami kendala.

### 1.2 Solusi CargoTrace
**CargoTrace** dibangun sebagai platform *shipment visibility* berbasis web (Laravel + MySQL) dan REST API yang menyediakan:
1. Manajemen master data (*users*, *carriers*, *locations*) dan data pengiriman (*shipments* beserta *shipment_items*).
2. Pengendalian siklus hidup pengiriman (*shipment lifecycle*) melalui validasi transisi status di backend.
3. Linimasa pelacakan historis (*tracking events*) dan visualisasi rute pada peta interaktif **Leaflet.js + OpenStreetMap**.
4. Deteksi keterlambatan deterministik berdasarkan perbandingan `expected_arrival_date` terhadap waktu kedatangan aktual / estimasi terbaru / waktu saat ini, serta manajemen *exception* terstruktur.
5. Dashboard KPI berbasis database dengan grafik **Chart.js**, pencarian/filter/pagination *server-side*, notifikasi *in-app*, dan audit log.

### 1.3 Ruang Lingkup & Batasan Sistem
- **Termasuk dalam Scope:**
  - *Shipment lifecycle* dan validasi transisi status di backend.
  - *Tracking timeline* kronologis dan peta lokasi interaktif.
  - Aturan ETA/delay deterministik dan manajemen *exception*.
  - *Role-Based Access Control* (Admin, Logistics Operator, Customer).
  - REST API JSON, integrasi layanan eksternal (*Weather* & *Geocoding*), dashboard, *automated testing*, dan deployment *cloud* (Railway).
- **Di Luar Scope:**
  - Integrasi langsung (*real-time EDI*) dengan sistem pelabuhan, bea cukai, atau perusahaan pelayaran komersial sungguhan.
  - Transaksi pembayaran finansial atau *invoicing*.
  - Pelacakan sinyal GPS langsung dari perangkat keras IoT fisik.
  - Prediksi keterlambatan berbasis *machine learning* / AI.
  - Data demonstrasi menggunakan data sintetis yang konsisten dan terdokumentasi melalui `DatabaseSeeder.php`.

---

## BAB II — ANALISIS KEBUTUHAN, ROLE & BUSINESS RULES

### 2.1 Hak Akses Pengguna (Role-Based Access Control / RBAC)
Seluruh route web dilindungi oleh middleware `auth` dan `App\Http\Middleware\CheckRole` (`routes/web.php`), sedangkan seluruh endpoint REST API dilindungi otentikasi Bearer Token dan pengecekan role/kepemilikan pada `App\Http\Controllers\Api\CargoApiController`.

| Fitur / Akses | Administrator | Logistics Operator | Customer |
| :--- | :---: | :---: | :---: |
| Kelola User, Carrier, dan Lokasi | ✅ | ❌ (`403`) | ❌ (`403`) |
| Melihat Audit Log Sistem | ✅ | ❌ (`403`) | ❌ (`403`) |
| Membuat & Memperbarui Shipment | ✅ | ✅ | ❌ (`403`) |
| Menghapus Shipment | ✅ | ❌ (`403`) | ❌ (`403`) |
| Transisi Status Lifecycle (`CREATED` → `DELIVERED`) | ✅ | ✅ | ❌ (`403`) |
| Menambah Tracking Event Kronologis | ✅ | ✅ | ❌ (`403`) |
| Mencatat & Menyelesaikan Exception | ✅ | ✅ | ❌ (`403`) |
| Melihat Dashboard Operasional & Grafik | ✅ | ✅ | ❌ (`403`) |
| Melihat Shipment, Peta, Timeline & Notifikasi | ✅ (Semua) | ✅ (Semua) | ✅ (Milik sendiri; `403` milik orang lain) |

### 2.2 Aturan Bisnis (*Business Rules*)

#### A. Shipment Lifecycle & Penguncian Status Terminal (`ShipmentService`)
Alur status resmi yang divalidasi oleh `App\Services\ShipmentService::assertValidTransition()` berdasarkan konfigurasi di `config/cargotrace.php`:
```text
CREATED ──▶ BOOKED ──▶ PICKED_UP ──▶ IN_TRANSIT ──▶ DELIVERED (Terminal Lock)
```
- Status hanya dapat berpindah maju satu tahap sesuai peta transisi di `config/cargotrace.php`.
- Transisi loncat (misalnya `CREATED` langsung ke `DELIVERED`) atau mundur (misalnya `IN_TRANSIT` ke `BOOKED`) ditolak oleh backend (`ValidationException` / HTTP `422` pada API).
- Status `DELIVERED` bersifat **terminal (final)**: tidak dapat dikembalikan ke status sebelumnya dan otomatis mencatat `actual_arrival_at`.

#### B. Tracking Event & Timeline Kronologis (`TrackingService`)
- Setiap peristiwa pergerakan disimpan sebagai baris historis baru di tabel `tracking_events` tanpa menimpa riwayat sebelumnya.
- `App\Services\TrackingService::addEvent()` memvalidasi agar `occurred_at` event baru tidak lebih awal dari event terakhir pada shipment yang sama.
- Timeline membedakan event normal dan event gangguan (`is_exception = true`), serta menampilkan **lokasi terkini** berdasarkan event valid terbaru.

#### C. Deteksi ETA & Delay Deterministik (`EtaService`)
`App\Services\EtaService::evaluate()` membandingkan batas akhir `expected_arrival_date` (`endOfDay()`) dengan `actual_arrival_at` (jika sudah `DELIVERED`), `estimated_arrival_at` (jika ada revisi ETA), atau waktu pengecekan saat ini (`now()`):
- Terlambat `0 – 6 jam` → Severity **`LOW`**
- Terlambat `> 6 – 24 jam` → Severity **`MEDIUM`**
- Terlambat `> 24 jam` → Severity **`HIGH`**
- Seluruh nilai batas jam dapat dikonfigurasi melalui `.env` (`CARGOTRACE_DELAY_LOW_HOURS`, `CARGOTRACE_DELAY_MEDIUM_HOURS`, `CARGOTRACE_GROUP_SLA_HOURS`).

#### D. Manajemen Exception (`ExceptionService`)
- Jenis yang diizinkan: `CUSTOMS_HOLD`, `WEATHER_DELAY`, `PORT_CONGESTION`, `DAMAGED`, `MISROUTED`, `DOCUMENTATION_ISSUE`.
- Tingkat keparahan (*severity*): `LOW`, `MEDIUM`, `HIGH`.
- Alur status penanganan: `OPEN` → `INVESTIGATING` → `RESOLVED` (mencatat `detected_at`, `resolved_at`, `description`, dan `resolution_notes`, serta menyisipkan penanda `is_exception = true` ke timeline dan mengirim notifikasi ke customer).

---

## BAB III — PERANCANGAN SISTEM & BASIS DATA

### 3.1 Tech Stack
- **Backend:** PHP 8.3+ (dijalankan pada PHP 8.5 / 8.4 Docker), Laravel 13, Eloquent ORM, Laravel HTTP Client
- **Frontend:** Blade Templates, Tailwind CSS, Vanilla JavaScript, Chart.js
- **Peta & Layanan Eksternal:** Leaflet.js, OpenStreetMap Tiles, Nominatim Geocoding API, OpenWeatherMap / Open-Meteo API
- **Database:** MySQL 8+ (SQLite `:memory:` didukung untuk eksekusi test terisolasi)
- **Testing & Delivery:** PHPUnit 12, Postman, Git + GitHub, Docker (`Dockerfile`, `start.sh`), Railway

### 3.2 Arsitektur Aplikasi (*Layered Service Architecture*)
Aplikasi memisahkan penanganan HTTP dari logika bisnis agar kode modular dan mudah diuji:

```text
Browser / REST Client
   │
   ▼
Routes & Middleware (auth, CheckRole)
   │
   ▼
Controllers (Web & CargoApiController) ── Validasi Request & Otorisasi
   │
   ▼
Business Service Layer (app/Services/)
   ├── ShipmentService      (Lifecycle state machine, filter/pagination, transaksi)
   ├── TrackingService      (Validasi urutan waktu kronologis & timeline)
   ├── EtaService           (Kalkulasi & sinkronisasi keterlambatan deterministik)
   ├── ExceptionService     (Workflow OPEN → INVESTIGATING → RESOLVED)
   ├── NotificationService  (Notifikasi in-app untuk customer)
   ├── AuditLogService      (Pencatatan jejak audit aksi penting)
   ├── WeatherService       (HTTP Client cuaca pelabuhan tujuan + fallback)
   └── GeocodingService     (HTTP Client geocoding koordinat lokasi + fallback)
   │
   ▼
Eloquent Models & MySQL 8+
```

### 3.3 Entity Relationship Diagram (ERD)

![Entity Relationship Diagram CargoTrace](../Tabel%20ERD%20Cargo.png)

#### Penjelasan Cardinality & Keputusan Desain
1. **`users` (1) → `shipments` (0..N):** Satu customer dapat memiliki banyak pengiriman, sedangkan setiap pengiriman dimiliki satu customer (`cascadeOnDelete`).
2. **`carriers` (1) → `shipments` (0..N):** Satu perusahaan pelayaran/kurir melayani banyak pengiriman.
3. **`locations` (1) → `shipments` (0..N) [Dual Foreign Key]:** Dipisah menjadi `origin_location_id` dan `destination_location_id` (dengan validasi `different:origin_location_id`) agar koordinat pelabuhan dapat digunakan ulang secara konsisten.
4. **`shipments` (1) → `shipment_items` (0..N):** Memisahkan detail item barang (*manifest*) dari informasi utama shipment.
5. **`shipments` (1) → `tracking_events` (0..N) & `shipment_exceptions` (0..N):** Menyimpan riwayat pergerakan dan kendala secara kronologis tanpa menimpa catatan lama.
6. **`users` (1) → `notifications` (0..N) & `audit_logs` (0..N):** Menyimpan notifikasi in-app pengguna dan jejak audit seluruh perubahan penting.
7. **Indexing:** Penambahan index pada `shipments.status`, `shipments.expected_arrival_date`, `shipments.is_delayed`, `(tracking_events.shipment_id, occurred_at)`, `(shipment_exceptions.shipment_id, status)`, dan `(notifications.user_id, read_at)` untuk mempercepat query dashboard dan filter server-side.

### 3.4 Data Dictionary (9 Tabel)

| Tabel | Deskripsi | Kolom Utama & Constraint |
| :--- | :--- | :--- |
| **`users`** | Akun pengguna & role | `id` (PK), `name`, `email` (Unique), `password` (Hashed), `api_token` (Unique nullable, SHA-256), `role` (`admin`/`operator`/`customer`), `timestamps` |
| **`carriers`** | Master data perusahaan pengangkut | `id` (PK), `name`, `code` (Unique), `contact_number`, `timestamps` |
| **`locations`** | Master lokasi pelabuhan / gudang | `id` (PK), `name`, `city`, `country`, `latitude` (`10,7`), `longitude` (`10,7`), `timestamps` |
| **`shipments`** | Data utama pengiriman & status ETA | `id` (PK), `shipment_number` (Unique), `user_id` (FK), `carrier_id` (FK), `origin_location_id` (FK), `destination_location_id` (FK), `cargo_type`, `weight`, `volume`, `expected_departure_date`, `expected_arrival_date`, `estimated_arrival_at`, `actual_arrival_at`, `status`, `is_delayed`, `delay_hours`, `delay_severity`, `delay_reason`, `timestamps` |
| **`shipment_items`** | Detail item barang per pengiriman | `id` (PK), `shipment_id` (FK), `item_name`, `sku`, `quantity`, `weight`, `volume`, `description`, `timestamps` |
| **`tracking_events`** | Riwayat pergerakan historis | `id` (PK), `shipment_id` (FK), `status`, `location_description`, `latitude`, `longitude`, `description`, `occurred_at`, `is_exception`, `created_by` (FK), `timestamps` |
| **`shipment_exceptions`** | Catatan kendala & penyelesaian | `id` (PK), `shipment_id` (FK), `exception_type`, `severity`, `status`, `description`, `resolution_notes`, `reported_by` (FK), `detected_at`, `resolved_at`, `timestamps` |
| **`notifications`** | Notifikasi *in-app* pelanggan | `id` (PK), `user_id` (FK), `shipment_id` (FK nullable), `title`, `message`, `type`, `read_at`, `timestamps` |
| **`audit_logs`** | Jejak audit perubahan sistem | `id` (PK), `user_id` (FK), `action`, `target_entity`, `details`, `timestamps` |

---

## BAB IV — IMPLEMENTASI FITUR, REST API & TAMPILAN APLIKASI

### 4.1 Integrasi Peta & Layanan Eksternal
- **Peta Interaktif (Leaflet.js + OpenStreetMap):** Menampilkan marker Origin (hijau), Destination (merah), dan titik-titik `tracking_events` berkoordinat (navy untuk normal, amber untuk exception) yang dihubungkan garis rute serta dilengkapi popup status, waktu, lokasi, dan atribusi `OpenStreetMap contributors`.
- **WeatherService (`app/Services/WeatherService.php`):** Mengambil cuaca lokasi tujuan melalui Laravel HTTP Client (`Http::timeout(5)`) dari **OpenWeatherMap** (bila `WEATHER_API_KEY` diisi) atau fallback **Open-Meteo**, dengan penanganan error/timeout agar halaman tetap berjalan normal. Informasi cuaca hanya bersifat informasional (bukan bukti prediksi keterlambatan).
- **GeocodingService (`app/Services/GeocodingService.php`):** Ketika Admin menambahkan lokasi baru tanpa mengisi koordinat manual, sistem mencari koordinat otomatis melalui **OpenStreetMap Nominatim** dengan timeout 5 detik dan fallback aman bila tidak ditemukan.

### 4.2 Dokumentasi Singkat REST API (`routes/api.php`)
Seluruh endpoint mengembalikan format JSON dengan status HTTP standar (`200`, `201`, `401`, `403`, `404`, `422`) tanpa membocorkan stack trace di mode produksi (`APP_DEBUG=false`). Koleksi lengkap tersedia pada `docs/CargoTrace.postman_collection.json`.

- **Authentication:** `POST /api/register`, `POST /api/login`, `POST /api/logout`, `GET /api/user`
- **Dashboard & Notifications:** `GET /api/dashboard/metrics`, `GET /api/notifications`, `PATCH /api/notifications/{id}/read`
- **Shipments & Tracking:** `GET /api/shipments` (filter `search`, `shipment_number`, `status`, `carrier_id`, `origin_location_id`, `destination_location_id`, `date_from`, `date_to`, `delayed`, `sort_by`, `sort_dir`, `per_page`), `POST /api/shipments`, `GET /api/shipments/{id}`, `PUT/PATCH /api/shipments/{id}`, `DELETE /api/shipments/{id}`, `GET /api/shipments/{id}/tracking`, `POST /api/shipments/{id}/tracking`
- **Carriers, Locations & Exceptions:** `GET/POST /api/carriers`, `GET/POST /api/locations`, `GET/POST /api/shipments/{id}/exceptions`, `PATCH /api/exceptions/{id}`

### 4.3 Tampilan Antarmuka Aplikasi
Seluruh halaman utama aplikasi telah diverifikasi berjalan secara langsung pada server hosting Railway (`https://web-production-cb949254.up.railway.app`):
1. Halaman Login (`/login`) dan Halaman Pelacakan Resi Publik (`/track`).
2. Dashboard Administrator (`/admin/dashboard`) dengan KPI pengguna & shipment, grafik Chart.js, serta tabel Audit Logs.
3. Dashboard Operator (`/dashboard`) dan Manajemen Pengiriman (`/shipments`) dengan pencarian, multi-filter, dan pagination.
4. Dashboard Customer (`/dashboard`) dengan notifikasi *in-app*, *Quick Track*, dan riwayat shipment milik pelanggan.
5. Halaman Tracking Detail (`/track/CRG-2026-001`) dengan 5-stage lifecycle stepper, spesifikasi cargo & *shipment items*, cuaca pelabuhan tujuan, peta interaktif Leaflet + titik tracking, serta linimasa & exception.

*(Dokumentasi tangkapan layar terlampir pada dokumen laporan Word/PDF akhir.)*

---

## BAB V — KEAMANAN, PENGUJIAN & DEPLOYMENT

### 5.1 Pengamanan Aplikasi
1. **Password Hashing & Token:** Password disimpan menggunakan `Hash::make()` (Bcrypt); token API disimpan dalam bentuk hash `SHA-256` pada `users.api_token`.
2. **Otorisasi Backend & Isolasi Data:** Middleware `auth` & `CheckRole` membatasi akses halaman Admin/Operator; customer hanya dapat mengakses shipment miliknya sendiri baik di web maupun REST API (`403 Forbidden` jika mengakses milik customer lain).
3. **Validasi & Proteksi Mass-Assignment:** Seluruh input divalidasi melalui `$request->validate(...)` dan setiap model Eloquent mendefinisikan `$fillable` secara eksplisit.
4. **Proteksi CSRF, XSS, SQL Injection & Secrets:** Blade escaping `{{ ... }}`, token `@csrf`, Eloquent parameter binding, `.env` dikecualikan melalui `.gitignore`, serta `APP_DEBUG=false` di produksi.

### 5.2 Hasil Pengujian (*Test Evidence*)

#### A. Automated Feature Tests (`tests/Feature/CargoTraceTest.php`)
Seluruh skenario diuji menggunakan PHPUnit meliputi:
1. Login kredensial valid/invalid dan redirect halaman terproteksi saat belum login.
2. Pembatasan otorisasi role Admin, Operator, dan isolasi shipment antar-Customer (`403`).
3. Transisi lifecycle 5 tahap (`CREATED → BOOKED → PICKED_UP → IN_TRANSIT → DELIVERED`), penolakan transisi loncat/mundur, dan penguncian terminal `DELIVERED`.
4. Validasi urutan waktu kronologis `tracking_events` (`occurred_at`).
5. Perhitungan deterministik ETA & delay (`ON_TIME`, `LOW`, `MEDIUM`, `HIGH`).
6. Siklus exception (`OPEN → RESOLVED`), penanda `is_exception` di timeline, dan notifikasi in-app.
7. Autentikasi REST API (`401`), otorisasi (`403`), filter pencarian, pagination, dan endpoint notifikasi.
8. Penanganan kegagalan API eksternal (`WeatherService` & `GeocodingService`) menggunakan `Http::fake()`.
9. Eksekusi `DatabaseSeeder` dan verifikasi render `200 OK` seluruh halaman utama.

**Ringkasan Hasil Eksekusi Automated Test:**
Pengujian dijalankan menggunakan PHPUnit melalui file `tests/Feature/CargoTraceTest.php` dengan hasil **11 tests passed, 93 assertions, 0 failures, dan 0 errors**. Pengujian dapat direproduksi oleh penguji melalui perintah `php artisan test --filter=CargoTraceTest` (atau `DB_CONNECTION=sqlite DB_DATABASE=:memory: php artisan test --filter=CargoTraceTest` menggunakan SQLite in-memory).

#### B. Pengujian REST API via Postman (`docs/CargoTrace.postman_collection.json`)
Seluruh endpoint REST API telah diuji terhadap server produksi (`https://web-production-cb949254.up.railway.app`) menggunakan koleksi Postman pada file `docs/CargoTrace.postman_collection.json`. Ringkasan hasil pengujian kontrak API adalah sebagai berikut:

| Skenario Pengujian | Endpoint | Status HTTP yang Dihasilkan |
| :--- | :--- | :--- |
| Login & penerbitan Bearer token | `POST /api/login` | `200 OK` |
| Pengambilan metrik dashboard & daftar shipment terpaginasi | `GET /api/dashboard/metrics`, `GET /api/shipments` | `200 OK` |
| Pembuatan shipment baru, pencatatan tracking event, & pelaporan exception | `POST /api/shipments`, `POST /api/shipments/{id}/tracking`, `POST /api/shipments/{id}/exceptions` | `201 Created` |
| Penyelesaian status exception (`OPEN` → `RESOLVED`) | `PATCH /api/exceptions/{id}` | `200 OK` |
| Penolakan transisi status tidak valid / terminal lock `DELIVERED` | `PATCH /api/shipments/{id}` | `422 Unprocessable Content` |
| Akses endpoint terproteksi tanpa Bearer token | `GET /api/shipments` | `401 Unauthorized` |
| Akses shipment milik customer lain oleh akun customer | `GET /api/shipments/{id}` | `403 Forbidden` |

### 5.3 Deployment (Docker & Railway)
Aplikasi di-deploy ke **Railway** menggunakan `Dockerfile` (PHP 8.4 CLI + ekstensi `pdo_mysql`, `mbstring`, `xml`, `curl`, `zip`) dan skrip `start.sh` yang secara otomatis menjalankan `php artisan config:clear`, `php artisan route:clear`, `php artisan migrate --force`, dan `php artisan db:seed --force` sebelum melayani trafik HTTP pada `$PORT`.

---

## BAB VI — PENUTUP

### 6.1 Keterbatasan Sistem (*Known Limitations*) & Pengembangan Lanjutan (*Future Work*)
1. **Saluran Notifikasi:** Saat ini notifikasi bersifat *in-app* berbasis database (`notifications`); pengembangan berikutnya dapat menambahkan notifikasi email/webhook berbasis antrean (*queued jobs*).
2. **Manajemen Token API:** Menggunakan kolom `api_token` tunggal per user; dapat ditingkatkan ke Laravel Sanctum untuk mendukung multi-perangkat dan *token abilities*.
3. **Geometri Rute Peta:** Peta Leaflet menggunakan garis poligon lurus antar koordinat pelabuhan/checkpoint; ke depan dapat diintegrasikan dengan API *maritime sea-lane routing*.

### 6.2 Atribusi Library & Sumber Eksternal
- **Laravel Framework** — MIT License
- **Tailwind CSS** — MIT License
- **Leaflet.js** — BSD-2-Clause License
- **OpenStreetMap & Nominatim Geocoding API** — ODbL / OpenStreetMap Contributors
- **Chart.js** — MIT License
- **OpenWeatherMap & Open-Meteo API** — Weather Data Visibility
