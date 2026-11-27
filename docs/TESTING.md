# Pengujian

## 1. Menjalankan

```bash
php artisan test
```

Test memakai **SQLite in-memory** (lihat `phpunit.xml`) sehingga tidak menyentuh
database pengembangan. `RefreshDatabase` dipakai pada seluruh feature test.

Menjalankan sebagian:

```bash
php artisan test --filter=DataStructures     # unit struktur data
php artisan test --filter=FeedingSimulationTest
php artisan test --filter=PageSmokeTest
```

---

## 2. Hasil Terakhir

```
Tests:    83 passed (240 assertions)
Duration: 5.39s
```

Tidak ada test yang dilewati (skipped) dan tidak ada peringatan kritis.

---

## 3. Cakupan

### 3.1 Unit — Struktur Data (`tests/Unit/DataStructures`)

| File | Test | Yang diverifikasi |
|---|---|---|
| `StackTest` | 5 | LIFO, peek tanpa hapus, display, clear, stack kosong |
| `QueueTest` | 6 | FIFO, front, size setelah operasi campuran, reuse, clear |
| `LinkedListTest` | 8 | insert head/tengah/akhir, delete, deleteAt, search, get, list kosong |
| `TreeTest` | 9 | insert, parent tidak ada, duplikat ID, search, preorder, postorder, level-order, delete subtree, depth |
| `GraphTest` | 8 | edge dua arah, BFS, DFS, Dijkstra, vertex terisolasi, remove vertex/edge, `toArray` |
| `RecursiveTraversalTest` | 5 | count, depth, sum, findPath, traversal dengan depth |

### 3.2 Feature

| File | Test | Yang diverifikasi |
|---|---|---|
| `AuthenticationTest` | 7 | render login, login sukses, password salah, akun nonaktif, registrasi peternak, redirect guest, middleware akun nonaktif |
| `AuthorizationTest` | 8 | isolasi peternakan/kolam, admin melihat semua, teknisi hanya perangkatnya, teknisi tidak bisa buat peternakan, akses menu admin |
| `FarmManagementTest` | 5 | create (owner otomatis), validasi nama, update, soft delete, larangan hapus data peternak lain |
| `SearchAndPaginationTest` | 5 | pencarian server-side, pagination 10/halaman, sorting, filter status, **anti N+1** |
| `FeedingSimulationTest` | 6 | perintah manual + log, dedupe double-click, urutan FIFO, jadwal idempoten per hari, kegagalan + notifikasi, kolam tanpa perangkat |
| `ScheduleUndoTest` | 5 | update→undo, delete→undo, undo tanpa revisi, jadwal ganda ditolak, minimal satu hari |
| `PageSmokeTest` | 5 | 28 halaman peternak, halaman admin, halaman teknisi, ekspor CSV, artisan command |
| `ExampleTest` | 1 | root redirect ke dashboard |

---

## 4. Bukti Khusus

### 4.1 Tidak ada N+1

`SearchAndPaginationTest::test_pond_listing_does_not_produce_n_plus_one_queries`
membandingkan jumlah query untuk 3 baris vs 15 baris:

```php
$this->assertSame($queriesForThreeRows, $queriesForFifteenRows);
$this->assertLessThanOrEqual(4, $queriesForFifteenRows);
```

Query yang dihitung: count pagination, select ponds, select farms, select areas
(dan `withCount` perangkat). Jumlahnya konstan.

### 4.2 Antrean FIFO

`test_queue_is_processed_in_fifo_order` membuat tiga perintah dengan `queued_at`
berbeda, memproses antrean, lalu membandingkan `feeding_logs.feed_command_id`
berurutan dengan ID perintah sesuai `queued_at`.

### 4.3 Undo mengembalikan state yang benar

`test_update_then_undo_restores_previous_state` — takaran 500 → 900, undo → 500,
dan revisi `updated` terhapus dari stack.

`test_delete_then_undo_restores_schedule` — jadwal soft-deleted, undo →
`assertNotSoftDeleted` dan jam kembali `07:00:00`.

### 4.4 Double click tidak menduplikasi

`test_double_click_does_not_create_duplicate_command` memanggil `feed()` dua kali
dalam menit yang sama; `feed_commands` dan `feeding_logs` tetap 1 baris.

### 4.5 Isolasi data (IDOR)

`test_peternak_cannot_view_another_peternak_farm` → HTTP 403.
`test_peternak_cannot_delete_another_users_farm` → `ModelNotFoundException`
(404), karena record tidak ditemukan dalam scope pengguna.

### 4.6 Smoke test halaman

`PageSmokeTest` merender 28 URL sebagai peternak, termasuk seluruh halaman lab,
form create/edit, dan detail. Kegagalan render Blade, policy, atau query akan
langsung menggagalkan test.

---

## 5. Yang Belum Diuji / Batasan

| Area | Catatan |
|---|---|
| Integrasi MQTT/ESP32 | Belum diimplementasikan, hanya kontrak & konfigurasi |
| Beban ekstrem (>100 ribu baris) | Diuji secara logis (index + pagination), belum load test nyata |
| Browser end-to-end | Verifikasi visual dilakukan manual (screenshot), belum ada Dusk/Playwright di CI |
| Ekspor PDF | Hanya CSV (stream) |
| Notifikasi real-time | Notifikasi database, belum broadcast (WebSocket) |

---

## 6. Menambah Test Baru

```bash
php artisan make:test Feature/NamaFiturTest
```

Gunakan factory yang tersedia (`FarmFactory`, `PondFactory`, `DeviceFactory`,
`FeedingScheduleFactory`, `FeedingLogFactory`, `UserFactory` dengan state
`admin()`, `teknisi()`, `inactive()`).

Untuk test simulasi, set probabilitas kegagalan agar deterministik:

```php
config(['feeding.simulator.failure_rate' => 0]); // selalu sukses
config(['feeding.simulator.failure_rate' => 1]); // selalu gagal
```
