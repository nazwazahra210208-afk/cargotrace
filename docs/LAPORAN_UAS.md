# PROJECT FINAL

**CargoTrace: Global Shipment Visibility & Tracking Platform (Platform Pelacakan Pengiriman Maritim Berbasis Web)**

| Keterangan | Detail |
| :--- | :--- |
| **NAMA** | Nazwa Zahra Sabrina |
| **NIM** | 250180121 |
| **PROGRAM STUDI** | Sistem Informasi — Fakultas Teknik, Universitas Malikussaleh (2026) |
| **MATA KULIAH** | Pemrograman Web (*Web Programming*) |
| **DOSEN PENGAMPU** | Muhammad Ikhwani, S. Pd.I., M. Sc |
| **GITHUB** | `https://github.com/nazwazahra210208-afk/cargotrace` |
| **LIVE URL** | `https://web-production-cb949254.up.railway.app` |

**Akun Demo:** `admin@cargotrace.com` | `operator@cargotrace.com` | `customer@cargotrace.com` *(Password semua akun: `password123`)*

---

## Spesifikasi

Project ini dirancang sebagai platform *shipment visibility* yang bergantung pada data terstruktur untuk:
- Mengelola master data pelabuhan/hub, armada *carrier*, item muatan (*cargo manifest*), dan pesanan pengiriman (*shipments*).
- Mengendalikan siklus hidup pengiriman (*shipment lifecycle*) melalui validasi transisi status di backend.
- Mencatat riwayat pergerakan (*tracking events*) secara kronologis beserta titik koordinat dan status kendala (*exceptions*).
- Memvisualisasikan rute origin, titik checkpoint tracking, dan pelabuhan tujuan pada peta interaktif 2D (**Leaflet.js + OpenStreetMap**).
- Menyediakan konteks cuaca pelabuhan tujuan melalui integrasi API eksternal serta deteksi keterlambatan ETA secara deterministik.

Project ini memperlihatkan kemampuan engineering dalam:
- Full Stack Development (Laravel 13 & MySQL 8+)
- Layered Service Architecture (`Routes → Controllers → Services → Models`)
- Database Design (9 tabel terelasi) & Server-Side Role-Based Access Control (RBAC)
- RESTful JSON API & Dokumentasi Postman
- Geospatial Visualization (Leaflet.js) & Dashboard Analitik (Chart.js)
- Automated Feature Testing (PHPUnit) & Cloud Deployment (Docker / Railway)

---

## Studi Kasus

Dalam pengiriman kargo internasional lintas pelabuhan, informasi perjalanan sering tersebar di banyak pihak sehingga pelanggan dan operator kehilangan visibilitas terpusat.

**Masalah yang diselesaikan:**
- Status pengiriman tersebar di beberapa tahap operasi tanpa aturan transisi yang konsisten.
- Pelanggan sulit mengetahui lokasi terkini, estimasi kedatangan (ETA), dan riwayat perjalanan secara real-time.
- Keterlambatan dan kendala operasional (*customs hold*, *port congestion*, *weather delay*) tidak terpantau dan terklasifikasi secara terpusat.
- Operator membutuhkan dashboard KPI aktual berbasis database untuk memprioritaskan pengiriman bermasalah, serta admin memerlukan jejak audit yang tertib.

---

## Teknologi

- **Backend:** PHP 8.3+ (dijalankan pada PHP 8.5 / Docker PHP 8.4), Laravel 13, Eloquent ORM, Laravel HTTP Client, MySQL 8+
- **Frontend:** Blade Templates, Tailwind CSS, Vanilla JavaScript, dukungan dwibahasa (`ID | EN`)
- **Visualisasi & Peta:** Leaflet.js + OpenStreetMap Tiles (peta 2D interaktif), Chart.js (grafik distribusi status & carrier)
- **Testing & Delivery:** PHPUnit 12 Feature Tests, Postman (`docs/CargoTrace.postman_collection.json`), Git + GitHub, Docker (`Dockerfile`, `start.sh`), Railway

---

## API & Layanan Eksternal yang Digunakan

1. **OpenWeatherMap / Open-Meteo API (`WeatherService`)**
   - Mengambil kondisi cuaca, temperatur, dan kecepatan angin pada koordinat pelabuhan tujuan melalui Laravel HTTP Client (`Http::timeout(5)`) dengan fallback otomatis jika salah satu layanan tidak tersedia.
   - *Catatan:* Data cuaca bersifat informasional semata dan tidak digunakan sebagai bukti prediksi keterlambatan.
2. **OpenStreetMap Nominatim Geocoding API (`GeocodingService`)**
   - Mencari koordinat `latitude` dan `longitude` secara otomatis saat Administrator menambahkan lokasi pelabuhan baru tanpa mengisi koordinat manual, dilengkapi timeout 5 detik dan penanganan error aman.
3. **OpenStreetMap Tile Provider (via Leaflet.js)**
   - Menyediakan layer peta dunia 2D untuk menampilkan marker Origin, Destination, dan titik-titik tracking event beserta atribusi resmi `OpenStreetMap contributors`.
4. **Data Internal & REST API CargoTrace (`/api/*`)**
   - Sumber utama seluruh status dan riwayat perjalanan berasal dari basis data **MySQL** internal aplikasi, disertai JSON REST API dengan Bearer Token (`SHA-256`) dan koleksi Postman.

*Catatan batasan:* Belum ada integrasi langsung dengan perangkat GPS IoT fisik, sistem bea cukai/pelabuhan sungguhan, transaksi pembayaran finansial, maupun model prediksi berbasis AI/ML.

---

## Fitur Utama

1. **Dashboard & RBAC per Peran:**
   - **Administrator:** Kelola user, carrier, lokasi (auto-geocode), seluruh shipment, melihat dashboard KPI + grafik Chart.js, dan memfilter `audit_logs`.
   - **Logistics Operator:** Membuat shipment, memperbarui status maju sesuai state machine, mencatat tracking event kronologis, serta melaporkan dan menyelesaikan exception.
   - **Customer:** Hanya melihat shipment miliknya (`403 Forbidden` jika mengakses milik customer lain), melacak rute di peta, melihat cuaca tujuan, menerima notifikasi *in-app*, serta melakukan pencarian/filter riwayat.
   - **Pelacakan Publik (`/track`):** Pencarian cepat berdasarkan nomor resi.
2. **Shipment Lifecycle & Terminal Lock (`ShipmentService`):**
   - Alur status resmi: `CREATED → BOOKED → PICKED_UP → IN_TRANSIT → DELIVERED`.
   - Backend menolak transisi mundur, loncat tahap, maupun perubahan pada shipment yang sudah berstatus terminal `DELIVERED` (HTTP `422` pada API / error validasi pada web).
3. **Tracking Event Kronologis (`TrackingService`):**
   - Riwayat disimpan secara *append-only* (tidak menimpa event lama), memvalidasi agar `occurred_at` event baru tidak lebih awal dari event terakhir, dan membedakan event normal vs gangguan (`is_exception = true`).
4. **Evaluasi ETA & Delay Deterministik (`EtaService`):**
   - Membandingkan `expected_arrival_date` terhadap `actual_arrival_at`, revisi `estimated_arrival_at`, atau waktu saat ini dengan ambang batas configurable: `0–6 jam` (`LOW`), `>6–24 jam` (`MEDIUM`), `>24 jam` (`HIGH`).
5. **Manajemen Exception & Notifikasi (`ExceptionService`, `NotificationService`):**
   - Mendukung 6 jenis resmi (`CUSTOMS_HOLD`, `WEATHER_DELAY`, `PORT_CONGESTION`, `DAMAGED`, `MISROUTED`, `DOCUMENTATION_ISSUE`), severity (`LOW`, `MEDIUM`, `HIGH`), dan status `OPEN → INVESTIGATING → RESOLVED`.
   - Setiap pembuatan shipment, pembaruan status/tracking, dan exception otomatis memicu notifikasi *in-app* untuk customer terkait.
6. **Peta Rute Global & Pencarian Server-Side:**
   - Peta Leaflet menampilkan Origin, Destination, polyline rute, dan popup titik tracking.
   - Pencarian, multi-filter (status, carrier, lokasi, rentang tanggal, status delay), sorting, dan pagination berjalan di sisi server (`paginate(10)`).

---

## Logika Bisnis & Contoh Alur Perjalanan

**Contoh Perjalanan (`CRG-2026-001`):**
- **Asal:** Pelabuhan Tanjung Priok, Jakarta (`-6.1054, 106.8856`) → **Tujuan:** Port of Rotterdam, Netherlands (`51.9244, 4.4777`) melalui *Maersk Line*.
- **Skema Pembaruan Status:**
  - Shipment dibuat (`CREATED`) + manifest `shipment_items` + event awal tercatat + notifikasi dikirim.
  - Operator memajukan status bertahap (`BOOKED → PICKED_UP → IN_TRANSIT`) dan menambah checkpoint (mis. *Port of Singapore*, *Port of Dubai*).
  - Jika terjadi kendala, operator mencatat exception (`OPEN`), penanda exception muncul di timeline, lalu diselesaikan ke `RESOLVED`.
  - Ketika tiba, status berpindah ke `DELIVERED` (terkunci permanen), `actual_arrival_at` tersimpan, dan `EtaService` mengevaluasi ketepatan waktu.

**Batasan Prediksi:** Evaluasi keterlambatan dan ETA bersifat deterministik berdasarkan jadwal yang ditetapkan dan data checkpoint tersimpan, bukan prediksi berbasis AI/ML atau telemetri GPS perangkat fisik.

---

## Database & Arsitektur

Aplikasi memakai **Layered Service Architecture** (`Routes + Middleware → Controllers → Services [ShipmentService, TrackingService, EtaService, ExceptionService, NotificationService, AuditLogService, WeatherService, GeocodingService] → Eloquent Models → MySQL`) dengan **9 tabel utama**:

| Tabel | Peran Utama | Relasi Kunci |
| :--- | :--- | :--- |
| `users` | Akun, role RBAC, dan `api_token` | `1:N` ke `shipments`, `notifications`, `audit_logs`, `tracking_events` |
| `carriers` | Master perusahaan pelayaran | `1:N` ke `shipments` |
| `locations` | Master pelabuhan/hub + koordinat | `1:N` ke `shipments` (`origin_location_id` & `destination_location_id`) |
| `shipments` | Data utama pengiriman & hasil evaluasi delay | `N:1` ke `users`, `carriers`, `locations`; `1:N` ke anak shipment |
| `shipment_items` | Detail barang/manifest per shipment | `N:1` ke `shipments` |
| `tracking_events` | Riwayat kronologis & titik peta | `N:1` ke `shipments` & `users` (`created_by`) |
| `shipment_exceptions` | Catatan kendala & resolusi | `N:1` ke `shipments` & `users` (`reported_by`) |
| `notifications` | Notifikasi *in-app* pengguna | `N:1` ke `users` & `shipments` |
| `audit_logs` | Jejak audit perubahan entitas | `N:1` ke `users` |

![Entity Relationship Diagram CargoTrace](../Tabel%20ERD%20Cargo.png)

---

## Antarmuka, REST API & Hasil Pengujian

### Rute & Tampilan Aplikasi
- **Publik:** `/login`, `/track`, `/track/{shipmentNumber}`
- **Customer & Operator:** `/dashboard` (notifikasi, KPI, filter), `/shipments`, `/shipments/create`, `/shipments/detail/{id}`
- **Administrator:** `/admin/dashboard` (KPI, Chart.js, Audit Log), `/admin/shipments`, `/admin/carriers`, `/admin/locations`, `/admin/users`
- **REST API (`/api/*`):** Endpoint JSON lengkap untuk Auth (`register`, `login`, `logout`, `user`), `dashboard/metrics`, `notifications`, `shipments` CRUD + `tracking`, `carriers`, `locations`, dan `exceptions`.

*(Pada dokumen Word/PDF akhir, lampirkan 4–5 screenshot utama: Login/Track, Admin Dashboard, Operator Shipments, Customer Dashboard, dan Halaman Tracking + Peta Leaflet agar total laporan tetap ≤ 8 halaman.)*

### Ringkasan Pengujian Otomatis & REST API
- **PHPUnit (`tests/Feature/CargoTraceTest.php`):** **11 tests passed, 93 assertions, 0 failures** (menguji login valid/invalid, otorisasi 403 tiap role & isolasi customer, lifecycle state machine & terminal lock, urutan waktu tracking, kalkulasi delay `LOW/MEDIUM/HIGH`, alur exception `OPEN → RESOLVED`, notifikasi, API filter/pagination, fallback error API eksternal via `Http::fake()`, serta render seluruh halaman utama).
- **Postman (`docs/CargoTrace.postman_collection.json`):** Diuji langsung terhadap server produksi Railway dengan hasil `200 OK` (login, metrics, list/detail shipment, resolve exception), `201 Created` (create shipment, tracking, report exception), `422 Unprocessable Content` (transisi status tidak valid), `401 Unauthorized` (tanpa token), dan `403 Forbidden` (customer mengakses shipment customer lain).
- **Produksi & Keamanan:** Live URL terverifikasi aktif tanpa membocorkan stack trace (`APP_DEBUG=false`), tanpa secret di repository (`.env` di-ignore), dan mendukung migrasi + seeding otomatis via `start.sh`.
