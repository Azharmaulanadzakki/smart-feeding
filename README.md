# Smart Feeding — Intelligent Aquaculture Management System

Platform manajemen dan monitoring pemberian pakan ikan lele berbasis simulasi IoT.
Dibangun dengan **Laravel 13**, **Livewire 3.8**, **Tailwind CSS 4**, dan **MySQL 8**,
menggunakan identitas visual *Professional Ocean Blue*.

> Seluruh perintah pakan saat ini dijalankan oleh **SimulatorDevice**.
> Sistem tidak pernah mengklaim bahwa pakan fisik benar-benar diberikan.

> **Deploy tanpa kartu kredit:** dua jalur tersedia — Render Free manual dengan
> TiDB Cloud Starter ([`docs/DEPLOY.md`](docs/DEPLOY.md)) atau InfinityFree
> PHP + MySQL dengan paket upload-ready ([`docs/INFINITYFREE.md`](docs/INFINITYFREE.md)).
>
> Modal **Add Card** di Render hanya untuk *paid instance* — klik **Cancel**, lalu
> buat Web Service manual dengan compute plan **Free**.

## Tampilan

| Dashboard | Simulasi Pakan |
|---|---|
| ![Dashboard](docs/screenshots/dashboard.png) | ![Simulasi Pakan](docs/screenshots/simulation.png) |

| Login | Data Structure Lab — Stack |
|---|---|
| ![Login](docs/screenshots/login.png) | ![Lab Stack](docs/screenshots/lab-stack.png) |

---

## 1. Fitur

| Modul | Cakupan |
|---|---|
| Autentikasi | Login, registrasi peternak, profil, ubah kata sandi, rate limiting |
| Otorisasi | 3 role (Admin, Peternak, Teknisi) + Policy + middleware + isolasi data |
| Dashboard | Agregasi peternakan, kolam, perangkat, konsumsi pakan, grafik 14 hari |
| Peternakan | CRUD, pencarian, sorting, pagination, area, koordinat, detail |
| Kolam | CRUD, populasi, kapasitas, status, filter per peternakan |
| Perangkat | CRUD, kode perangkat, penugasan teknisi, status online/offline/perawatan |
| Jadwal pakan | CRUD, validasi jadwal ganda, hari ISO-8601, riwayat revisi, **Undo (Stack)** |
| Simulasi pakan | Perintah manual, antrean **FIFO (Queue)**, status pending→processing→success/failed, dedupe anti double-click |
| Riwayat pakan | Filter tanggal/kolam/status, pencarian, pagination, detail jejak perintah |
| Laporan | Grafik harian, statistik per kolam, ringkasan periode, ekspor CSV (stream) |
| Data Structure Lab | 7 halaman demo: Stack, Queue, Linked List, Rekursif, Tree, Graph, Database |
| Audit | Log aktivitas pengguna, notifikasi kegagalan pakan |

---

## 2. Tech Stack

- Laravel Framework **13.44**
- PHP **8.3+**
- Livewire **3.8** + Alpine.js (bawaan Livewire)
- Tailwind CSS **4** (build via Vite, tanpa CDN)
- Chart.js **4**
- Lucide Icons (SVG inline, di-generate dari paket `lucide-static`)
- MySQL **8**
- PHPUnit **12**
- Vite **8**, NPM, Composer

---

## 3. Kebutuhan Sistem

| Perangkat | Versi |
|---|---|
| PHP | ≥ 8.3 (`pdo_mysql`, `mbstring`, `intl`, `zip`, `bcmath`) |
| Composer | ≥ 2.6 |
| Node.js | ≥ 20 |
| MySQL | ≥ 8.0 |
| Web server | Laragon / Apache / Nginx / `php artisan serve` |

---

## 4. Instalasi

```bash
# 1. Masuk ke direktori project
cd C:\laragon\www\smart_feeder

# 2. Install dependency PHP
composer install

# 3. Siapkan environment
copy .env.example .env
php artisan key:generate

# 4. Buat database
mysql -u root -p -e "CREATE DATABASE smart_feeder CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# 5. Sesuaikan kredensial database pada .env (DB_USERNAME / DB_PASSWORD)

# 6. Migrasi + data demo
php artisan migrate:fresh --seed

# 7. Build asset
npm install
npm run build

# 8. Jalankan
php artisan serve
```

Akses: `http://127.0.0.1:8000` (atau `http://smart-feeder.test` bila memakai Laragon virtual host).

Panduan lengkap + troubleshooting: [`docs/INSTALL.md`](docs/INSTALL.md).

### Akun demo (hasil seeder)

| Role | Email | Kata sandi |
|---|---|---|
| Admin | `admin@smartfeeding.test` | `password` |
| Peternak | `budi@smartfeeding.test` | `password` |
| Peternak | `siti@smartfeeding.test` | `password` |
| Peternak | `joko@smartfeeding.test` | `password` |
| Teknisi | `agus@smartfeeding.test` | `password` |
| Teknisi | `rina@smartfeeding.test` | `password` |

Data demo: 5 peternakan, 12 kolam, 12 perangkat, ±30 jadwal, **1.389 riwayat pakan**
(45 hari terakhir), 3 perintah pending, 1 kegagalan + notifikasi, dan data graph
gudang → peternakan → kolam.

---

## 5. Menjalankan Penjadwalan Otomatis

```bash
php artisan schedule:work     # menjalankan feeding:run-due setiap menit
```

Atau manual:

```bash
php artisan feeding:run-due
php artisan feeding:run-due --user=2 --limit=10
```

Halaman **Simulasi Pakan** juga memiliki tombol *Jalankan Simulasi Otomatis*
yang memanggil logika yang sama tanpa perlu daemon.

---

## 6. Struktur Folder Penting

```
app/
├── Console/Commands/          # feeding:run-due
├── Contracts/                 # FeedingDeviceInterface
├── DataStructures/            # Stack, Queue, LinkedList, Tree, Graph, RecursiveTraversal
├── Enums/                     # UserRole, DeviceStatus, FeedCommandStatus, dll.
├── Exceptions/                # FeedingException (domain error)
├── Http/Middleware/           # EnsureUserIsActive, EnsureUserHasRole
├── Livewire/                  # Komponen per modul + Lab
├── Models/                    # 12 model Eloquent
├── Notifications/             # FeedingFailedNotification
├── Policies/                  # 7 policy otorisasi
└── Services/
    ├── Feeding/               # FeedingService, ScheduleRunner, SimulatorDevice, manager
    ├── DashboardService.php
    ├── ReportService.php
    ├── ScheduleService.php    # revisi + undo (Stack)
    └── FarmHierarchyService.php

resources/
├── css/app.css                # design token Ocean Blue + komponen
├── js/app.js                  # Chart.js
└── views/
    ├── components/            # icon, badge, modal, stat-card, empty-state, dll.
    ├── layouts/               # app + guest + partials
    └── livewire/              # view setiap komponen

docs/                          # dokumentasi teknis
tests/                         # unit + feature test
```

---

## 7. Dokumentasi

| Dokumen | Isi |
|---|---|
| [`docs/INSTALL.md`](docs/INSTALL.md) | Instalasi, konfigurasi, troubleshooting |
| [`docs/ARCHITECTURE.md`](docs/ARCHITECTURE.md) | Lapisan aplikasi, alur data, kesiapan IoT, matriks otorisasi |
| [`docs/DATABASE.md`](docs/DATABASE.md) | ERD, skema tabel, alasan index, hasil `EXPLAIN` |
| [`docs/DATA-STRUCTURES.md`](docs/DATA-STRUCTURES.md) | 7 struktur data: algoritma, kompleksitas, penerapan nyata |
| [`docs/USAGE.md`](docs/USAGE.md) | Panduan penggunaan per role |
| [`docs/TESTING.md`](docs/TESTING.md) | Cakupan dan hasil pengujian |
| [`docs/DEPLOY.md`](docs/DEPLOY.md) | Deploy gratis Render + TiDB Cloud, variabel lingkungan, troubleshooting |
| [`docs/INFINITYFREE.md`](docs/INFINITYFREE.md) | Deploy PHP+MySQL tanpa kartu kredit, paket upload-ready, installer web |

---

## 8. Pengujian

```bash
php artisan test
```

Hasil terakhir: **83 test lulus, 240 assertion** (unit struktur data, autentikasi,
otorisasi, CRUD, pencarian, pagination, simulasi pakan, antrean FIFO, undo jadwal,
smoke test seluruh halaman, ekspor CSV, artisan command).

---

## 9. Catatan Simulasi & Kesiapan IoT

- Kontrak `App\Contracts\FeedingDeviceInterface` dipakai bersama oleh
  `SimulatorDevice` (aktif) dan calon `MqttDevice` (belum dibuat).
- Peralihan driver cukup lewat `FEEDING_DRIVER` dan satu cabang pada
  `FeedingDeviceManager` — `FeedingService` dan seluruh UI tidak berubah.
- Konfigurasi broker MQTT sudah disiapkan pada `config/feeding.php`
  (host, port, topik command/status) tetapi **tidak diaktifkan**.
- Setiap hasil simulasi selalu menyertakan catatan "simulasi" pada
  `feeding_logs.notes` dan status pada `feed_commands`.

---

## 10. Kontribusi SDGs

- **SDG 2 — Zero Hunger**: efisiensi pakan mendukung produktivitas budidaya.
- **SDG 9 — Industry, Innovation and Infrastructure**: otomasi berbasis IoT.
- **SDG 12 — Responsible Consumption and Production**: mengurangi pemborosan pakan.

---

## Lisensi

Proyek akademik. Seluruh kode aplikasi dapat digunakan untuk pembelajaran.
