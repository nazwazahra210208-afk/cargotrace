<div align="center">

# LAPORAN PROYEK AKHIR (UAS)
# CARGOTRACE: GLOBAL SHIPMENT VISIBILITY & TRACKING PLATFORM

**Disusun guna memenuhi tugas Ujian Akhir Semester (UAS) Mata Kuliah Web Programming**

**Dosen Pengampu:** Muhammad Ikhwani, S. Pd.I., M. Sc

<br>

**Disusun Oleh:**

<img src="images/foto-mahasiswa.jpg" alt="Foto Mahasiswa Nazwa Zahra Sabrina" width="160" style="border-radius: 6px; border: 2px solid #0f172a;" />

**NAZWA ZAHRA SABRINA (250180121)**

<br>

**Live URL Aplikasi:** https://web-production-cb949254.up.railway.app  
**Pelacakan Publik:** https://web-production-cb949254.up.railway.app/track  
**Repository GitHub:** https://github.com/nazwazahra210208-afk/cargotrace  

**PROGRAM STUDI SISTEM INFORMASI**  
**JURUSAN TEKNIK ELEKTRO — FAKULTAS TEKNIK**  
**UNIVERSITAS MALIKUSSALEH**  
**2026**

</div>

---

## Halaman Identitas & Tautan Proyek

| Keterangan | Detail |
| :--- | :--- |
| **Nama Proyek** | CargoTrace — Global Shipment Visibility & Tracking Platform |
| **Mata Kuliah** | Web Programming |
| **Nama Mahasiswa** | Nazwa Zahra Sabrina |
| **NIM** | 250180121 |
| **Program Studi** | Sistem Informasi – Fakultas Teknik, Universitas Malikussaleh (2026) |
| **Dosen Pengampu** | Muhammad Ikhwani, S. Pd.I., M. Sc |
| **Repository GitHub** | https://github.com/nazwazahra210208-afk/cargotrace |
| **Live URL Aplikasi** | https://web-production-cb949254.up.railway.app |
| **Halaman Pelacakan Publik** | https://web-production-cb949254.up.railway.app/track |
| **Postman Collection** | [docs/CargoTrace.postman_collection.json](CargoTrace.postman_collection.json) |

### Akun Demo (Seeder Database)

| Role | Email | Password | Hak Akses Utama |
| :--- | :--- | :--- | :--- |
| **Administrator** | `admin@cargotrace.com` | `password123` | Kelola pengguna, carrier, lokasi, shipment, analitik dashboard, dan audit log |
| **Logistics Operator** | `operator@cargotrace.com` | `password123` | Buat shipment, perbarui status *forward-only*, catat tracking event, selesaikan exception |
| **Customer** | `customer@cargotrace.com` | `password123` | Lihat shipment milik sendiri, peta rute, cuaca tujuan, linimasa, exception, & notifikasi |

---

## KATA PENGANTAR

Puji syukur ke hadirat Allah SWT atas segala limpahan rahmat dan karunia-Nya sehingga penulis dapat menyelesaikan pengembangan proyek aplikasi web **CargoTrace (Global Shipment Visibility & Tracking Platform)** beserta laporan proyek akhir ini dengan baik dan tepat pada waktunya. Laporan ini disusun guna memenuhi salah satu syarat penilaian Ujian Akhir Semester (UAS) pada mata kuliah **Pemrograman Web** di Program Studi Sistem Informasi, Universitas Malikussaleh.

Dalam proses perancangan, pengembangan sistem, hingga penyusunan laporan ini, penulis memperoleh banyak bimbingan serta dukungan dari berbagai pihak. Oleh karena itu, penulis mengucapkan terima kasih yang sebesar-besarnya kepada Bapak **Muhammad Ikhwani, S.Pd.I., M.Sc** selaku dosen pengampu mata kuliah Pemrograman Web atas ilmu, arahan, dan masukan yang diberikan selama perkuliahan berlangsung. Ucapan terima kasih juga penulis sampaikan kepada keluarga serta rekan-rekan mahasiswa yang telah memberikan dukungan moral maupun diskusi konstruktif selama pengerjaan proyek ini.

Penulis menyadari sepenuhnya bahwa aplikasi maupun laporan yang disusun ini masih memiliki keterbatasan dan ruang untuk pengembangan lebih lanjut. Oleh karena itu, kritik dan saran yang membangun sangat diharapkan demi penyempurnaan di masa mendatang. Semoga laporan ini dapat memberikan manfaat dan menambah wawasan bagi pembaca.

*Lhokseumawe, 12 Desember 2026*  
*Penulis*

---

## BAB I  
## PENDAHULUAN

### 1.1 Latar Belakang Masalah

Dalam operasional logistik dan pengiriman kargo maritim, informasi mengenai status perjalanan, titik transit pelabuhan, dan detail maskapai pelayaran sering kali tersebar di berbagai saluran yang terpisah. Kondisi tersebut menimbulkan sejumlah permasalahan operasional:

1. Informasi status pengiriman dan perpindahan pelabuhan sulit dipantau secara terpusat oleh pihak internal maupun eksternal.
2. Pelanggan (*customer*) tidak memiliki visibilitas yang transparan dan waktu nyata (*real-time*) terhadap progres rute, rincian muatan kargo (*manifest*), maupun pembaruan estimasi waktu tiba (*Estimated Time of Arrival* / ETA).
3. Keterlambatan jadwal dan gangguan operasional (*exception*), seperti penahanan bea cukai (*customs hold*) atau kemacetan pelabuhan, belum tercatat dan terklasifikasi secara sistematis.
4. Operator logistik membutuhkan *dashboard* operasional berbasis data aktual untuk memprioritaskan penanganan pengiriman yang mengalami keterlambatan maupun kendala aktif.

### 1.2 Rumusan Masalah

Berdasarkan latar belakang di atas, rumusan masalah dalam pengembangan proyek ini adalah:

1. Bagaimana merancang dan membangun platform pemantauan pengiriman kargo global (CargoTrace) berbasis web menggunakan framework Laravel 13, MySQL 8+, dan RESTful JSON API?
2. Bagaimana menerapkan aturan bisnis deterministik untuk siklus hidup pengiriman (*shipment lifecycle state machine*), pencatatan linimasa historis (*append-only tracking events*), evaluasi keterlambatan ETA, serta alur penanganan kendala (*exception workflow*)?
3. Bagaimana mengintegrasikan visualisasi peta interaktif Leaflet.js + OpenStreetMap, layanan cuaca pelabuhan tujuan (OpenWeatherMap / Open-Meteo), *geocoding* koordinat (Nominatim), grafik analitik (Chart.js), serta pembatasan hak akses berbasis peran (*Role-Based Access Control*) secara ketat di sisi server?

### 1.3 Tujuan

Tujuan dari pengembangan proyek CargoTrace adalah membangun aplikasi pemantauan visibilitas pengiriman kargo global berbasis web dan REST API yang mampu:

1. Menyatukan pengelolaan data master (`users`, `carriers`, `locations`), data pengiriman (`shipments`), rincian barang muatan (`shipment_items`), dan riwayat pelacakan dalam satu basis data relasional terpusat.
2. Menjamin integritas alur status pengiriman melalui validasi transisi maju 5 tahap (`CREATED` → `BOOKED` → `PICKED_UP` → `IN_TRANSIT` → `DELIVERED`) beserta penguncian status akhir (*terminal lock*).
3. Menyajikan visualisasi peta rute interaktif, informasi cuaca pelabuhan tujuan, deteksi keterlambatan deterministik, notifikasi *in-app*, serta pencatatan jejak audit (`audit_logs`) dengan kualitas kode yang teruji secara otomatis melalui PHPUnit.

### 1.4 Manfaat

1. **Bagi Operator Logistik & Administrator:** Mempermudah pemantauan seluruh pengiriman aktif, identifikasi dini pengiriman terlambat atau bermasalah melalui KPI dashboard, serta pengelolaan master data armada dan pelabuhan.
2. **Bagi Pelanggan (Customer) & Publik:** Memberikan transparansi posisi kargo, linimasa peristiwa perjalanan, status keterlambatan, dan informasi cuaca pelabuhan tujuan baik melalui portal akun terisolasi maupun halaman pelacakan publik (`/track`).
3. **Bagi Pengembangan Akademik:** Menjadi implementasi nyata rekayasa perangkat lunak web modern berbasis *Layered Service Architecture*, autentikasi token REST API, *automated feature testing*, dan *deployment* kontainer Docker di cloud Railway.

### 1.5 Ruang Lingkup & Batasan Sistem

**Termasuk dalam Ruang Lingkup (In Scope):**
- Manajemen siklus hidup pengiriman (*state machine*) dan validasi transisi status di backend.
- Linimasa pelacakan kronologis (*append-only*) dan peta koordinat interaktif.
- Evaluasi keterlambatan ETA deterministik dan manajemen siklus kendala (*exception*).
- Kontrol akses berbasis peran (RBAC) di sisi server untuk Administrator, Logistics Operator, dan Customer.
- RESTful JSON API dengan autentikasi Bearer Token serta dokumentasi koleksi Postman.
- Integrasi layanan eksternal (*Weather* & *Geocoding*) dengan mekanisme *fallback* saat *timeout/error*, dashboard analitik, pencarian/filter/pagination *server-side*, notifikasi *in-app*, *audit logs*, pengujian otomatis, dan *deployment* cloud.

**Di Luar Ruang Lingkup (Out of Scope):**
- Integrasi produksi EDI/API langsung dengan instansi bea cukai atau sistem perusahaan pelayaran komersial riil.
- Sistem penagihan finansial (*invoicing*) maupun gerbang pembayaran daring.
- Aliran data (*streaming*) langsung dari perangkat keras GPS IoT fisik.
- Pemodelan prediksi keterlambatan berbasis *machine learning* / AI (digantikan dengan aturan deterministik yang dapat diaudit).

---

## BAB II  
## LANDASAN TEORI (TEKNOLOGI, API, PLUGIN & AI YANG DIGUNAKAN)

1. **Laravel 13 & PHP 8.3+**  
   Framework aplikasi web PHP modern yang digunakan untuk membangun arsitektur backend (*Layered Service Architecture*), perutean (*routing*), middleware autentikasi dan otorisasi, Eloquent ORM, validasi permintaan, serta klien HTTP (*Laravel HTTP Client*).
2. **MySQL 8+ & SQLite (Sistem Basis Data Relasional)**  
   MySQL 8+ digunakan sebagai sistem manajemen basis data relasional pada lingkungan produksi untuk menyimpan seluruh 9 entitas aplikasi secara terstruktur dengan dukungan *foreign key constraints* dan pengindeksan (*indexing*), sedangkan SQLite (`:memory:`) digunakan untuk eksekusi pengujian otomatis secara terisolasi.
3. **Tailwind CSS, Blade Templates & Chart.js**  
   Blade digunakan sebagai mesin templating antarmuka *server-side* dengan tema White & Navy yang mendukung mode dwibahasa (`ID | EN`), dipadukan dengan Tailwind CSS untuk tata letak responsif, serta Chart.js untuk merender grafik distribusi pengiriman berdasarkan status siklus hidup dan armada (*carrier*).
4. **Leaflet.js & OpenStreetMap**  
   Pustaka pemetaan interaktif berbasis JavaScript yang digunakan untuk menampilkan penanda (*marker*) pelabuhan asal, pelabuhan tujuan, titik-titik koordinat `tracking_events`, serta garis rute penghubung dilengkapi popup informasi dan atribusi *OpenStreetMap contributors*.
5. **Layanan API Eksternal (OpenWeatherMap / Open-Meteo & Nominatim)**  
   - **Weather API (`WeatherService`):** Mengambil prakiraan cuaca pada koordinat pelabuhan tujuan melalui OpenWeatherMap (jika `WEATHER_API_KEY` dikonfigurasi) atau *fallback* Open-Meteo sebagai informasi pendukung visibilitas operasional (bukan sebagai alat prediksi keterlambatan).
   - **OpenStreetMap Nominatim Geocoding API (`GeocodingService`):** Mengonversi nama pelabuhan, kota, dan negara menjadi koordinat lintang (*latitude*) dan bujur (*longitude*) secara otomatis ketika Administrator menambahkan lokasi baru tanpa koordinat manual.
6. **RESTful JSON API, Bearer Token Authentication & Postman**  
   Antarmuka pemrograman aplikasi berbasis HTTP JSON (`routes/api.php`) yang menggunakan autentikasi *Bearer Token* (disimpan dalam bentuk hash SHA-256 pada kolom `users.api_token`) untuk integrasi klien eksternal serta diuji melalui koleksi **Postman** (`docs/CargoTrace.postman_collection.json`).
7. **Plugin Pengembangan & Pengujian (`Laravel Boost` & `PHPUnit 12`)**  
   - **Laravel Boost (`laravel/boost` v2.11 + MCP Server):** Plugin pengembangan resmi ekosistem Laravel yang dipasang pada `require-dev` (`composer.json`, `boost.json`) untuk membantu pemeriksaan konvensi kode Laravel 13 dan panduan *cloud deployment* selama proses pengembangan.
   - **PHPUnit 12:** Kerangka pengujian otomatis (*feature testing*) yang memverifikasi seluruh alur autentikasi, RBAC, *state machine*, ETA/delay engine, REST API, serta simulasi kegagalan API eksternal (`Http::fake()`).
8. **Docker & Railway Cloud Platform**  
   Teknologi kontainerisasi (`Dockerfile` berbasis PHP 8.4 CLI beserta ekstensi `pdo_mysql`, `mbstring`, `xml`, `curl`, `zip` dan skrip `start.sh`) untuk mengemas aplikasi serta menjalankan migrasi dan *seeding* otomatis saat di-*deploy* ke platform cloud Railway.
9. **AI Engineering Assistant (Gemini & Antigravity)**  
   Digunakan sebagai alat bantu pendukung selama proses pengembangan proyek, meliputi perencanaan arsitektur *Layered Service* pada Laravel 13, penyusunan logika *shipment lifecycle state machine* dan evaluasi keterlambatan deterministik (`EtaService`), pembuatan skenario pengujian otomatis menggunakan PHPUnit, serta penyusunan dokumentasi teknis dan laporan proyek. Seluruh kode maupun dokumentasi yang dibantu oleh asisten AI tersebut telah melalui proses peninjauan, penyesuaian, verifikasi, dan pengujian penuh secara mandiri oleh penulis.

---

## BAB III  
## ANALISIS KEBUTUHAN, ATURAN BISNIS & PERANCANGAN SISTEM

### 3.1 Pembagian Hak Akses Pengguna (Role-Based Access Control / RBAC)

Seluruh rute web dilindungi oleh middleware `auth` dan `App\Http\Middleware\CheckRole` (`routes/web.php`), sedangkan seluruh endpoint REST API dilindungi autentikasi Bearer Token serta validasi peran dan kepemilikan data pada `App\Http\Controllers\Api\CargoApiController`:

| Fitur / Sumber Daya | Administrator | Logistics Operator | Customer |
| :--- | :---: | :---: | :---: |
| Mengelola User, Carrier, dan Lokasi | ✅ | ❌ (`403`) | ❌ (`403`) |
| Melihat Catatan Audit Sistem (Audit Logs) | ✅ | ❌ (`403`) | ❌ (`403`) |
| Membuat & Memperbarui Data Shipment | ✅ | ✅ | ❌ (`403`) |
| Menghapus Data Shipment | ✅ | ❌ (`403`) | ❌ (`403`) |
| Memajukan Status Shipment (`CREATED` → `DELIVERED`) | ✅ | ✅ | ❌ (`403`) |
| Mencatat Tracking Event Kronologis | ✅ | ✅ | ❌ (`403`) |
| Melaporkan & Menyelesaikan Exception (`OPEN` → `RESOLVED`) | ✅ | ✅ | ❌ (`403`) |
| Melihat Dashboard Operasional & Metrik Analitik | ✅ | ✅ | ❌ (`403`) |
| Melihat Shipment, Peta, Linimasa & Notifikasi | ✅ (Semua) | ✅ (Semua) | ✅ (Milik sendiri; `403` milik orang lain) |

### 3.2 Aturan Bisnis (Business Rules)

1. **Siklus Hidup Pengiriman & Penguncian Terminal (`ShipmentService`):**
   ```
   CREATED ──▶ BOOKED ──▶ PICKED_UP ──▶ IN_TRANSIT ──▶ DELIVERED (Terminal Lock)
   ```
   - Transisi status divalidasi di backend berdasarkan konfigurasi pada `config/cargotrace.php` dan `App\Services\ShipmentService::assertValidTransition()`.
   - Transisi melompati tahap (misalnya `CREATED` langsung ke `DELIVERED`) maupun mundur (misalnya `IN_TRANSIT` ke `BOOKED`) ditolak oleh sistem (`ValidationException` / HTTP `422` pada API).
   - Setelah berstatus `DELIVERED`, pengiriman terkunci secara permanen (*terminal lock*) dan otomatis mencatat stempel waktu `actual_arrival_at`.

2. **Linimasa Pelacakan Kronologis (`TrackingService`):**
   - Setiap peristiwa pergerakan disimpan sebagai baris baru yang bersifat *append-only* pada tabel `tracking_events` tanpa menimpa riwayat sebelumnya.
   - Sistem menolak pencatatan peristiwa baru apabila waktu kejadian (`occurred_at`) lebih awal daripada peristiwa terakhir pada pengiriman tersebut.
   - Membedakan peristiwa normal dan peristiwa gangguan (`is_exception = true`) serta menentukan lokasi terkini berdasarkan peristiwa valid terbaru.

3. **Evaluasi ETA & Deteksi Keterlambatan Deterministik (`EtaService`):**
   Sistem membandingkan batas akhir `expected_arrival_date` dengan `actual_arrival_at` (jika sudah `DELIVERED`), revisi `estimated_arrival_at`, atau waktu saat ini (`now()`):
   - Terlambat `0 – 6 jam` → Tingkat keparahan **LOW**
   - Terlambat `> 6 – 24 jam` → Tingkat keparahan **MEDIUM**
   - Terlambat `> 24 jam` → Tingkat keparahan **HIGH**
   - Ambang batas jam dapat dikonfigurasi melalui variabel lingkungan `.env` (`CARGOTRACE_DELAY_LOW_HOURS`, `CARGOTRACE_DELAY_MEDIUM_HOURS`, `CARGOTRACE_DELAY_HIGH_HOURS`).

### 3.3 Arsitektur Sistem (Layered Service Architecture)

CargoTrace menerapkan arsitektur berlapis untuk memisahkan lapisan transport HTTP dari aturan bisnis domain:

```text
Browser / REST Client
         │
         ▼
Routes & Middleware (auth, CheckRole)
         │
         ▼
Controllers (Web Controllers & CargoApiController) ── Validasi Request & Otorisasi
         │
         ▼
Business Service Layer (app/Services/)
 ├── ShipmentService      (State machine lifecycle, filter/pagination, transaksi)
 ├── TrackingService      (Validasi urutan waktu kronologis & linimasa)
 ├── EtaService           (Perhitungan & sinkronisasi keterlambatan deterministik)
 ├── ExceptionService     (Workflow kendala OPEN → INVESTIGATING → RESOLVED)
 ├── NotificationService  (Pengiriman notifikasi in-app untuk customer)
 ├── AuditLogService      (Pencatatan jejak audit perubahan penting)
 ├── WeatherService       (Integrasi HTTP cuaca pelabuhan tujuan + fallback)
 └── GeocodingService     (Integrasi HTTP geocoding koordinat + fallback)
         │
         ▼
Eloquent ORM Models & Database MySQL 8+
```

### 3.4 Perancangan Basis Data (ERD & Kamus Data)

![Entity Relationship Diagram CargoTrace](../Tabel%20ERD%20Cargo.png)

**Kardinalitas & Keputusan Desain:**
- `users (1) → shipments (0..N)`: Satu pelanggan dapat memiliki banyak pengiriman, sedangkan setiap pengiriman dimiliki oleh satu pelanggan (`cascadeOnDelete`).
- `carriers (1) → shipments (0..N)`: Satu armada/perusahaan pelayaran melayani banyak pengiriman.
- `locations (1) → shipments (0..N)` *[Dual Foreign Key]*: Dipisahkan menjadi `origin_location_id` dan `destination_location_id` (divalidasi dengan `different:origin_location_id`) agar data koordinat pelabuhan dapat digunakan kembali secara konsisten.
- `shipments (1) → shipment_items (0..N)`: Memisahkan rincian item muatan (*manifest*) dari metadata utama pengiriman.
- `shipments (1) → tracking_events (0..N)` & `shipment_exceptions (0..N)`: Menyimpan riwayat pergerakan dan gangguan secara historis tanpa menimpa catatan sebelumnya.
- **Optimasi Indeks:** Penambahan indeks pada `shipments.status`, `shipments.expected_arrival_date`, `shipments.is_delayed`, `(tracking_events.shipment_id, occurred_at)`, `(shipment_exceptions.shipment_id, status)`, dan `(notifications.user_id, read_at)` untuk mempercepat kueri filter dan analitik.

**Kamus Data (Data Dictionary — 9 Tabel):**

| Nama Tabel | Fungsi Utama | Kolom Kunci & Batasan (*Constraints*) |
| :--- | :--- | :--- |
| `users` | Akun pengguna sistem & peran RBAC | `id` (PK), `name`, `email` (Unique), `password` (Hashed), `api_token` (Unique nullable, SHA-256), `role` (`admin`/`operator`/`customer`), `timestamps` |
| `carriers` | Master perusahaan pelayaran / pengangkut | `id` (PK), `name`, `code` (Unique), `contact_number` (nullable), `timestamps` |
| `locations` | Master pelabuhan, gudang & koordinat hub | `id` (PK), `name`, `city`, `country`, `latitude` (10,7), `longitude` (10,7), `timestamps` |
| `shipments` | Entitas utama pengiriman & status ETA/delay | `id` (PK), `shipment_number` (Unique), `user_id` (FK), `carrier_id` (FK), `origin_location_id` (FK), `destination_location_id` (FK), `cargo_type`, `weight`, `volume`, `expected_departure_date`, `expected_arrival_date` (Indexed), `estimated_arrival_at`, `actual_arrival_at`, `status` (Indexed), `is_delayed` (Indexed), `delay_hours`, `delay_severity`, `delay_reason`, `timestamps` |
| `shipment_items` | Daftar rincian item barang per pengiriman | `id` (PK), `shipment_id` (FK), `item_name`, `sku`, `quantity`, `weight`, `volume`, `description`, `timestamps` |
| `tracking_events` | Log riwayat pergerakan kronologis (*append-only*) | `id` (PK), `shipment_id` (FK), `status`, `location_description`, `latitude`, `longitude`, `description`, `occurred_at` (Indexed), `is_exception` (bool), `created_by` (FK), `timestamps` |
| `shipment_exceptions` | Pencatatan gangguan & proses penyelesaian | `id` (PK), `shipment_id` (FK), `exception_type`, `severity`, `status` (`OPEN`/`INVESTIGATING`/`RESOLVED`), `description`, `resolution_notes`, `reported_by` (FK), `detected_at`, `resolved_at`, `timestamps` |
| `notifications` | Notifikasi *in-app* untuk pelanggan | `id` (PK), `user_id` (FK), `shipment_id` (FK nullable), `title`, `message`, `type`, `read_at` (Indexed), `timestamps` |
| `audit_logs` | Catatan jejak audit perubahan data kritis | `id` (PK), `user_id` (FK), `action`, `target_entity`, `details`, `timestamps` |

---

## BAB IV  
## IMPLEMENTASI SISTEM & REST API

### 4.1 Integrasi Peta & Layanan Eksternal

1. **Peta Interaktif (Leaflet.js + OpenStreetMap):**  
   Menampilkan penanda lokasi asal berwarna hijau (*Origin*), lokasi tujuan berwarna merah (*Destination*), serta titik-titik koordinat `tracking_events` (biru tua untuk peristiwa normal dan kuning/amber untuk *exception*) yang dihubungkan oleh garis rute serta dilengkapi popup informasi status, waktu, lokasi, dan atribusi *OpenStreetMap contributors*.
2. **Layanan Cuaca Pelabuhan (`WeatherService`):**  
   Mengambil informasi cuaca pada koordinat pelabuhan tujuan menggunakan Laravel HTTP Client (`Http::timeout(5)`) melalui OpenWeatherMap (apabila `WEATHER_API_KEY` dikonfigurasi) atau *fallback* Open-Meteo. Jika terjadi gangguan jaringan atau *timeout*, sistem mengembalikan status *fallback* secara aman tanpa mengganggu tampilan halaman. Informasi cuaca bersifat informasional dan tidak diklaim sebagai prediksi keterlambatan.
3. **Layanan Geocoding Otomatis (`GeocodingService`):**  
   Ketika Administrator menambahkan lokasi pelabuhan baru tanpa mengisi koordinat lintang dan bujur secara manual, sistem otomatis mencari koordinat melalui OpenStreetMap Nominatim dengan batas waktu 5 detik serta *fallback* aman apabila koordinat tidak ditemukan.

### 4.2 Dokumentasi RESTful JSON API (`routes/api.php`)

Seluruh endpoint API mengembalikan respons berformat JSON dengan kode status HTTP standar (`200`, `201`, `401`, `403`, `404`, `422`) serta menyembunyikan *stack trace* pada mode produksi (`APP_DEBUG=false`). Koleksi pengujian lengkap tersedia pada `docs/CargoTrace.postman_collection.json`.

| Kategori | Metode & Endpoint | Hak Akses | Keterangan |
| :--- | :--- | :--- | :--- |
| **Autentikasi** | `POST /api/register`, `POST /api/login` | Publik | Registrasi akun customer atau autentikasi kredensial untuk mendapatkan Bearer Token (`201` / `200` / `401`) |
| **Autentikasi** | `POST /api/logout`, `GET /api/user` | Terautentikasi | Mencabut token aktif atau mengambil profil pengguna saat ini (`200` / `401`) |
| **Analitik** | `GET /api/dashboard/metrics` | Terautentikasi | Mengambil ringkasan metrik KPI sesuai hak akses peran pengguna |
| **Notifikasi** | `GET /api/notifications`, `PATCH /api/notifications/{id}/read` | Terautentikasi | Menampilkan daftar notifikasi terbaru dan menandai notifikasi telah dibaca (`200` / `403` / `404`) |
| **Shipments** | `GET /api/shipments` | Terautentikasi | Daftar pengiriman terpaginasi dengan filter (`search`, `shipment_number`, `status`, `carrier_id`, `origin_location_id`, `destination_location_id`, `date_from`, `date_to`, `delayed`, `sort_by`, `sort_dir`, `per_page`) |
| **Shipments** | `POST /api/shipments`, `GET /api/shipments/{id}`, `PUT/PATCH /api/shipments/{id}`, `DELETE /api/shipments/{id}` | Admin / Operator (Owner untuk GET; Admin saja untuk DELETE) | Operasi CRUD pengiriman dengan validasi *state machine* dan pencatatan *audit log* (`201` / `200` / `403` / `422`) |
| **Tracking** | `GET /api/shipments/{id}/tracking`, `POST /api/shipments/{id}/tracking` | Admin / Operator / Owner (GET) | Mengambil atau menambahkan peristiwa pelacakan baru dengan validasi urutan waktu kronologis (`200` / `201` / `422`) |
| **Master Data** | `GET/POST /api/carriers`, `GET/POST /api/locations` | Terautentikasi (GET), Admin (POST) | Mengelola master armada dan lokasi dengan dukungan *auto-geocoding* (`200` / `201` / `403`) |
| **Exceptions** | `GET/POST /api/shipments/{id}/exceptions`, `PATCH /api/exceptions/{id}` | Admin / Operator / Owner (GET) | Melaporkan kendala baru (`OPEN`) dan memperbarui status penyelesaian (`INVESTIGATING` → `RESOLVED`) |

### 4.3 Tampilan Antarmuka Aplikasi

![Gambar 4.1 Halaman Login Multi-Role CargoTrace](images/gambar-4-1-login.png)  
*Gambar 4.1 Halaman Login Multi-Role CargoTrace (`/login`)*

![Gambar 4.2 Halaman Pelacakan Resi Publik Tanpa Login](images/gambar-4-2-track-publik.png)  
*Gambar 4.2 Halaman Pelacakan Resi Publik Tanpa Login (`/track`)*

![Gambar 4.3 Dashboard Utama Administrator](images/gambar-4-3-admin-dashboard.png)  
*Gambar 4.3 Dashboard Utama Administrator dengan Kartu Metrik KPI & Grafik Chart.js (`/admin/dashboard`)*

![Gambar 4.4 Dashboard Operasional Logistics Operator](images/gambar-4-4-operator-dashboard.png)  
*Gambar 4.4 Dashboard Operasional Logistics Operator (`/dashboard`)*

![Gambar 4.5 Halaman Manajemen Pengiriman, Filter Server-Side & Evaluasi Delay](images/gambar-4-5-shipments.png)  
*Gambar 4.5 Halaman Manajemen Pengiriman, Filter Server-Side & Evaluasi Delay (`/shipments`)*

![Gambar 4.6 Halaman Detail Pelacakan Resi, Spesifikasi Muatan & Cuaca Pelabuhan Tujuan](images/gambar-4-6-detail-cuaca.png)  
*Gambar 4.6 Halaman Detail Pelacakan Resi, Spesifikasi Muatan (Manifest) & Cuaca Pelabuhan Tujuan (`/track/CRG-2026-001`)*

![Gambar 4.7 Dashboard Customer & Panel Notifikasi Pengiriman In-App](images/gambar-4-7-customer-notifikasi.png)  
*Gambar 4.7 Dashboard Customer & Panel Notifikasi Pengiriman In-App (`/dashboard`)*

![Gambar 4.8 Visualisasi Peta Rute Interaktif Leaflet.js, Linimasa Pergerakan & Status Kendala Operasional](images/gambar-4-8-peta-linimasa.png)  
*Gambar 4.8 Visualisasi Peta Rute Interaktif Leaflet.js, Linimasa Pergerakan & Status Kendala Operasional*

---

## BAB V  
## KEAMANAN, PENGUJIAN & DEPLOYMENT

### 5.1 Pengamanan Aplikasi

1. **Enkripsi Kata Sandi & Token API:** Seluruh kata sandi pengguna di-hash menggunakan `Hash::make()` (Bcrypt), sedangkan Bearer Token REST API disimpan dalam bentuk hash SHA-256 pada kolom `users.api_token`.
2. **Otorisasi Sisi Server & Isolasi Data:** Middleware `auth` dan `CheckRole` membatasi akses halaman internal; pengguna dengan peran Customer hanya dapat mengakses pengiriman miliknya sendiri baik melalui antarmuka web maupun endpoint REST API (mengembalikan `403 Forbidden` jika mengakses data milik pengguna lain).
3. **Validasi Input & Perlindungan Mass-Assignment:** Seluruh data masukan divalidasi secara ketat menggunakan `$request->validate(...)` dan setiap model Eloquent mendefinisikan properti `$fillable` secara eksplisit.
4. **Proteksi CSRF, XSS, SQL Injection & Konfigurasi Rahasia:** Menggunakan Blade escaping `{{ ... }}`, perlindungan token `@csrf`, *parameter binding* Eloquent ORM, pengecualian berkas `.env` melalui `.gitignore`, serta penonaktifan *debug mode* (`APP_DEBUG=false`) di lingkungan produksi.

### 5.2 Hasil Pengujian Sistem (Test Evidence)

#### A. Pengujian Otomatis (Automated Feature Tests)
Pengujian fungsional otomatis dijalankan menggunakan PHPUnit 12 pada berkas `tests/Feature/CargoTraceTest.php` dengan perintah `php artisan test --filter=CargoTraceTest` (mendukung MySQL maupun SQLite *in-memory*). Hasil eksekusi mencatat **11 tests passed, 93 assertions, 0 failures, dan 0 errors**, yang mencakup:
- Autentikasi kredensial valid/tidak valid serta pengalihan (*redirect*) rute terproteksi bagi pengguna yang belum login.
- Pembatasan hak akses berbasis peran (RBAC) antara Administrator, Logistics Operator, dan isolasi data antar-Customer (`403 Forbidden`).
- Validasi penuh siklus hidup 5 tahap (`CREATED` → `BOOKED` → `PICKED_UP` → `IN_TRANSIT` → `DELIVERED`), penolakan transisi melompat/mundur, serta penguncian status akhir `DELIVERED`.
- Validasi urutan stempel waktu kronologis (`occurred_at`) dan penyimpanan koordinat pada `tracking_events`.
- Kalkulasi deterministik evaluasi ETA dan tingkat keterlambatan (`ON_TIME`, `LOW`, `MEDIUM`, `HIGH`).
- Siklus penanganan kendala (`OPEN` → `INVESTIGATING` → `RESOLVED`), penyisipan penanda `is_exception` pada linimasa, dan pengiriman notifikasi *in-app*.
- Autentikasi REST API (`401`), otorisasi kepemilikan (`403`), pencarian/filter *server-side*, pagination, dan pembaruan status baca notifikasi.
- Simulasi penanganan kegagalan API eksternal (`WeatherService` dan `GeocodingService`) menggunakan `Http::fake()`.
- Eksekusi `DatabaseSeeder` serta verifikasi respons `200 OK` pada seluruh tampilan halaman utama.

#### B. Pengujian REST API via Postman (`docs/CargoTrace.postman_collection.json`)
Seluruh endpoint REST API telah diuji langsung terhadap server produksi (`https://web-production-cb949254.up.railway.app`) menggunakan koleksi `docs/CargoTrace.postman_collection.json`:

| Skenario Pengujian | Endpoint | Status HTTP yang Dihasilkan |
| :--- | :--- | :---: |
| Login & penerbitan Bearer token | `POST /api/login` | `200 OK` |
| Pengambilan metrik dashboard & daftar shipment terpaginasi | `GET /api/dashboard/metrics`, `GET /api/shipments` | `200 OK` |
| Pembuatan shipment baru, pencatatan tracking event, & pelaporan exception | `POST /api/shipments`, `POST /api/shipments/{id}/tracking`, `POST /api/shipments/{id}/exceptions` | `201 Created` |
| Penyelesaian status exception (`OPEN` → `RESOLVED`) | `PATCH /api/exceptions/{id}` | `200 OK` |
| Penolakan transisi status tidak valid / *terminal lock* `DELIVERED` | `PATCH /api/shipments/{id}` | `422 Unprocessable Content` |
| Akses endpoint terproteksi tanpa Bearer token | `GET /api/shipments` | `401 Unauthorized` |
| Akses shipment milik customer lain oleh akun customer | `GET /api/shipments/{id}` | `403 Forbidden` |

### 5.3 Deployment (Docker & Railway)

Aplikasi CargoTrace di-*deploy* secara daring pada platform cloud Railway yang terhubung langsung dengan repositori GitHub menggunakan konfigurasi `Dockerfile` (PHP 8.4 CLI beserta ekstensi `pdo_mysql`, `mbstring`, `xml`, `curl`, dan `zip`) serta skrip otomasi `start.sh` yang menjalankan `php artisan config:clear`, `php artisan route:clear`, `php artisan migrate --force`, dan `php artisan db:seed --force` sebelum melayani lalu lintas HTTP pada `$PORT`.

---

## BAB VI  
## PENUTUP

### 6.1 Kesimpulan

1. Aplikasi **CargoTrace (Global Maritime Shipment Visibility & Tracking Platform)** berhasil dirancang dan dibangun menggunakan framework Laravel 13, basis data MySQL 8+, Tailwind CSS, Leaflet.js, dan Chart.js sebagai solusi terpadu pemantauan visibilitas pengiriman kargo global.
2. Penerapan *Layered Service Architecture* memisahkan logika bisnis inti—mulai dari validasi siklus hidup pengiriman 5 tahap dengan *terminal status lock*, pencatatan linimasa kronologis *append-only*, evaluasi keterlambatan ETA deterministik, hingga alur penyelesaian kendala (*exception*)—secara rapi dan mudah dipelihara.
3. Seluruh fitur web maupun RESTful JSON API telah terverifikasi melalui pengujian otomatis PHPUnit (11 pengujian dan 93 asersi berhasil) serta berjalan stabil pada lingkungan produksi cloud Railway.

### 6.2 Saran & Pengembangan Lanjutan (Future Work)

1. **Saluran Notifikasi Multi-Kanal:** Saat ini notifikasi disampaikan secara *in-app* melalui tabel `notifications`; ke depan dapat dikembangkan pengiriman notifikasi email atau *webhook* otomatis berbasis antrean (*queued jobs*).
2. **Peningkatan Manajemen Token API:** Migrasi dari kolom tunggal `api_token` ke Laravel Sanctum untuk mendukung manajemen token multi-perangkat dan pembatasan cakupan hak akses (*token abilities*).
3. **Geometri Jalur Pelayaran Maritim:** Peta Leaflet saat ini menghubungkan koordinat asal, titik transit, dan tujuan menggunakan garis lurus geodesik; pengembangan selanjutnya dapat mengintegrasikan API rute jalur laut (*maritime sea-lane routing*).

### 6.3 Atribusi Pustaka & Layanan Pihak Ketiga

- **Laravel Framework & Laravel Boost** — MIT License
- **Tailwind CSS** — MIT License
- **Leaflet.js** — BSD-2-Clause License
- **OpenStreetMap & Nominatim Geocoding API** — ODbL / OpenStreetMap Contributors
- **Chart.js** — MIT License
- **OpenWeatherMap & Open-Meteo API** — Layanan Visibilitas Data Cuaca Pelabuhan Tujuan
