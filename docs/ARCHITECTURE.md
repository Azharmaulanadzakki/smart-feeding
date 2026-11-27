# Arsitektur Aplikasi

## 1. Prinsip

- **Separation of Concerns** — komponen Livewire hanya menangani state UI,
  service menangani aturan bisnis, model menangani relasi & cast.
- **Single Responsibility** — satu service untuk satu domain
  (`FeedingService`, `ScheduleService`, `ReportService`, `DashboardService`).
- **Dependency Injection** — service di-resolve container, tidak diinstansiasi manual.
- **Kontrak untuk integrasi** — perangkat fisik dan simulator berbagi
  `FeedingDeviceInterface`.
- **Tidak overengineering** — tidak ada repository/helper yang hanya membungkus satu baris.

---

## 2. Lapisan

```
┌──────────────────────────────────────────────────────────┐
│ Presentation                                             │
│ Blade + Livewire component + Alpine + Chart.js            │
│ (validasi input, state UI, pagination, modal, toast)      │
└───────────────────────────┬──────────────────────────────┘
                            │ memanggil
┌───────────────────────────▼──────────────────────────────┐
│ Application Service                                      │
│ FeedingService, ScheduleService, ScheduleRunner,          │
│ DashboardService, ReportService, FarmHierarchyService     │
│ (transaksi DB, aturan bisnis, orkestrasi struktur data)   │
└───────────────────────────┬──────────────────────────────┘
                            │ memakai
┌───────────────────────────▼──────────────────────────────┐
│ Domain                                                   │
│ Model Eloquent, Enum, Policy, DataStructures,            │
│ FeedingDeviceInterface + SimulatorDevice                 │
└───────────────────────────┬──────────────────────────────┘
                            │
┌───────────────────────────▼──────────────────────────────┐
│ Infrastructure                                           │
│ MySQL 8, session/cache/queue database, Vite build         │
└──────────────────────────────────────────────────────────┘
```

### Peta folder

| Lapisan | Lokasi |
|---|---|
| Presentasi | `resources/views`, `app/Livewire` |
| Service | `app/Services` |
| Domain | `app/Models`, `app/Enums`, `app/Policies`, `app/DataStructures`, `app/Contracts` |
| Infrastruktur | `database/migrations`, `config`, `routes`, `resources/css`, `resources/js` |

---

## 3. Alur Pemberian Pakan

```
User klik "Beri Pakan"
        │
        ▼
Simulation\Index::feed()
        │  validasi + Gate::authorize(create, FeedCommand, pond)
        ▼
FeedingService::queueManual()
        │  dedupe_key = manual:{pond}:{user}:{gram}:{menit}
        │  INSERT feed_commands (status = pending)
        ▼
FeedingService::process()
        │  DB::transaction + lockForUpdate
        │  status → processing
        ▼
FeedingDeviceManager::for(device) ──► SimulatorDevice::dispatch()
        │  (atau MqttDevice di masa depan)
        ▼
DeviceDispatchResult {successful, message, simulated}
        │
        ├── INSERT feeding_logs (success / failed)
        ├── UPDATE feed_commands (status, processed_at, error_message)
        ├── INSERT activity_logs
        └── (jika gagal) notifikasi database ke pemilik peternakan
```

Antrean diproses FIFO:

```
FeedCommand::pending()->orderBy('queued_at')->orderBy('id')
        │
        ▼
new Queue(); enqueue setiap perintah
        │
        ▼
while (! $queue->isEmpty()) { process($queue->dequeue()); }
```

`process()` bersifat idempoten: bila perintah sudah berstatus `success`/`failed`,
log yang ada dikembalikan tanpa mengeksekusi ulang perangkat.

---

## 4. Kesiapan Integrasi IoT

```
FeedingService
      │
      ▼
FeedingDeviceInterface  (identifier(), dispatch())
      │
      ├── SimulatorDevice   ← aktif saat ini
      └── MqttDevice        ← rencana, belum dibuat
```

Langkah menambah MQTT tanpa mengubah domain:

1. Buat `app/Services/Feeding/MqttDevice.php` yang mengimplementasikan
   `FeedingDeviceInterface` (publish ke `MQTT_COMMAND_TOPIC`, tunggu status).
2. Tambahkan cabang pada `FeedingDeviceManager::for()`:

```php
return match (config('feeding.driver')) {
    'simulator' => new SimulatorDevice($device),
    'mqtt' => new MqttDevice($device),
    default => throw new RuntimeException('Driver tidak dikenali.'),
};
```

3. Set `FEEDING_DRIVER=mqtt` beserta kredensial broker pada `.env`.
4. Buat listener untuk topik status yang memperbarui `feed_commands` dan
   `devices.last_seen_at`.

Karena kontrak dan tabel sudah sama, seluruh UI, laporan, dan pengujian
tidak perlu diubah.

---

## 5. Otorisasi

### Matriks akses

| Aksi | Admin | Peternak (pemilik) | Teknisi (ditugaskan) |
|---|---|---|---|
| Lihat peternakan | semua | miliknya | yang punya perangkatnya |
| CRUD peternakan | ✔ | miliknya | ✘ |
| CRUD kolam | ✔ | miliknya | ✘ (hanya lihat) |
| CRUD perangkat | ✔ | miliknya | ubah status perangkatnya |
| CRUD jadwal | ✔ | miliknya | lihat |
| Jalankan pakan | ✔ | miliknya | perangkatnya |
| Lihat riwayat | semua | miliknya | perangkatnya |
| Kelola pengguna | ✔ | ✘ | ✘ |

### Mekanisme

1. **Route middleware** — `auth`, `active`, `role:admin`.
2. **Policy** — `FarmPolicy`, `PondPolicy`, `DevicePolicy`, `FeedingSchedulePolicy`,
   `FeedCommandPolicy`, `FeedingLogPolicy`, `UserPolicy`.
3. **Scope query** — `visibleTo(User)` pada setiap model utama, sehingga data
   yang tidak berhak tidak pernah masuk hasil query (bukan hanya disembunyikan di UI).
4. **Anti-IDOR** — pencarian record selalu melalui `visibleTo()` + `findOrFail()`,
   sehingga ID milik pengguna lain menghasilkan 404, bukan 403 yang membocorkan keberadaan data.
5. **Tombol UI** — `@can` hanya untuk kenyamanan; keputusan akhir tetap di server.

---

## 6. Performa

| Keputusan | Alasan |
|---|---|
| Eager loading `with()` / `withCount()` | mencegah N+1; diuji dengan perbandingan jumlah query |
| `select()` terbatas pada kolom yang dipakai | mengurangi I/O dan memori |
| Pagination database (`paginate`) | tidak memuat seluruh baris ke PHP/browser |
| Server-side search + debounce 400 ms | satu request per jeda, bukan per ketikan |
| Index komposit sesuai pola WHERE/ORDER BY | lihat `docs/DATABASE.md` (bukti `EXPLAIN`) |
| Agregasi di database (`SUM`, `COUNT`, `GROUP BY`) | dashboard tidak menghitung di PHP |
| `Model::preventLazyLoading()` saat local | mendeteksi N+1 lebih awal |
| Chart.js hanya dimuat pada halaman bergrafik | grafik tidak membebani halaman tabel |

---

## 7. Struktur Data dalam Arsitektur

| Struktur | Dipakai oleh | Peran |
|---|---|---|
| Stack | `ScheduleService::undoLastChange` | membatalkan revisi terakhir (LIFO) |
| Queue | `FeedingService::processPending` | antrean perintah FIFO |
| Linked List | `ScheduleRunner::runDue`, `Simulation\Index` | daftar jadwal dinamis |
| Rekursif | `RecursiveTraversal` + Lab | hitung/kedalaman/jalur hierarki |
| Tree | `FarmHierarchyService` | representasi peternakan→area→kolam→perangkat |
| Graph | `GraphLab` + tabel `graph_nodes`/`graph_edges` | jalur distribusi pakan (BFS/DFS/Dijkstra) |
| Database | seluruh aplikasi | CRUD relasional multi-user |

Detail algoritma dan kompleksitas: `docs/DATA-STRUCTURES.md`.

---

## 8. Design System

Token warna terpusat di `resources/css/app.css` (`@theme`):

| Token | Nilai | Pemakaian |
|---|---|---|
| `--color-navy` | `#0F172A` | sidebar, heading |
| `--color-primary` | `#2563EB` | tombol utama, link, grafik |
| `--color-primary-hover` | `#1D4ED8` | hover/active |
| `--color-primary-soft` | `#DBEAFE` | latar ikon/badge |
| `--color-canvas` | `#F5F9FF` | latar halaman |
| `--color-surface` | `#FFFFFF` | kartu |
| `--color-ink` | `#334155` | teks utama |
| `--color-muted` | `#64748B` | teks sekunder |
| `--color-line` | `#E2E8F0` | border |
| success / warning / danger | `#16A34A` / `#F59E0B` / `#DC2626` | status |

Komponen reusable: `.btn-*`, `.card`, `.input`, `.select`, `.table`, `.badge-*`,
serta Blade component `x-icon`, `x-badge`, `x-modal`, `x-stat-card`,
`x-empty-state`, `x-page-header`, `x-breadcrumb`, `x-tree-node`.

Ikon: SVG Lucide di-generate ke `App\Support\LucideIcons` — tanpa CDN dan tanpa
JavaScript runtime.
