# Skema Database & ERD

Database: **MySQL 8**, charset `utf8mb4`, collation `utf8mb4_unicode_ci`.
Seluruh tabel memakai engine InnoDB (default) sehingga foreign key dan transaksi
bekerja penuh.

---

## 1. ERD

```mermaid
erDiagram
    users ||--o{ farms : "memiliki"
    users ||--o{ devices : "ditugaskan sebagai teknisi"
    users ||--o{ feeding_schedules : "membuat"
    users ||--o{ activity_logs : "melakukan"

    farms ||--o{ farm_areas : "memiliki area"
    farms ||--o{ ponds : "memiliki kolam"
    farm_areas ||--o{ ponds : "mengelompokkan"

    ponds ||--o{ devices : "memiliki perangkat"
    ponds ||--o{ feeding_schedules : "memiliki jadwal"
    ponds ||--o{ feeding_logs : "mencatat riwayat"
    ponds ||--o{ feed_commands : "menerima perintah"

    devices ||--o{ feed_commands : "mengeksekusi"
    devices ||--o{ feeding_logs : "menghasilkan"

    feeding_schedules ||--o{ feed_commands : "menghasilkan"
    feeding_schedules ||--o{ schedule_revisions : "memiliki revisi"
    feeding_schedules ||--o{ feeding_logs : "tercatat pada"

    feed_commands ||--o| feeding_logs : "menghasilkan satu log"

    farms ||--o{ graph_nodes : "dipetakan"
    graph_nodes ||--o{ graph_edges : "terhubung"
```

---

## 2. Daftar Tabel

### `users`
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint PK | |
| name | varchar(255) | |
| email | varchar(255) **unique** | login |
| password | varchar(255) | hash bcrypt |
| role | varchar(20) | `admin`, `peternak`, `teknisi` |
| phone | varchar(25) null | |
| is_active | boolean | akun nonaktif tidak bisa login |
| last_login_at | timestamp null | |
| timestamps | | |

Index: `(role, is_active)` — halaman admin memfilter role + status.

### `farms`
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint PK | |
| owner_id | FK users (restrict) | pemilik peternakan |
| code | varchar(20) **unique** | dibuat otomatis (`FRM-XXXXXX`) |
| name | varchar(120) | |
| address, village, district, city, province | varchar | lokasi |
| latitude, longitude | decimal(10,7) null | untuk Graph |
| description | text null | |
| deleted_at | timestamp null | soft delete |

Index: `(owner_id, name)`, `name`.

### `farm_areas`
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint PK | |
| farm_id | FK farms (cascade) | |
| name | varchar(100) | |
| description | text null | |

Unique: `(farm_id, name)` — area tidak boleh duplikat dalam satu peternakan.

### `ponds`
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint PK | |
| farm_id | FK farms (cascade) | |
| farm_area_id | FK farm_areas (null on delete) | opsional |
| code | varchar(30) | unik per peternakan |
| name | varchar(100) | |
| fish_count | int unsigned | populasi |
| capacity | int unsigned | kapasitas |
| location_note | varchar(150) null | |
| status | varchar(20) | `active`, `inactive`, `maintenance` |
| deleted_at | | soft delete |

Unique: `(farm_id, code)`. Index: `(farm_id, name)`, `(farm_id, status)`, `farm_area_id`.

### `devices`
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint PK | |
| pond_id | FK ponds (cascade) | |
| technician_id | FK users (null on delete) | penanggung jawab |
| device_code | varchar(40) **unique** | identitas perangkat/ESP32 |
| name, model, firmware_version | varchar | |
| status | varchar(20) | `online`, `offline`, `maintenance` |
| is_simulation | boolean | penanda perangkat simulasi |
| last_seen_at | timestamp null | heartbeat terakhir |
| deleted_at | | soft delete |

Index: `(pond_id, status)`, `(technician_id, name)`, `last_seen_at`.

### `feeding_schedules`
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint PK | |
| pond_id | FK ponds (cascade) | |
| created_by | FK users (null on delete) | |
| label | varchar(60) null | mis. "Pakan pagi" |
| feed_time | time | jam eksekusi |
| amount_grams | decimal(8,2) | takaran |
| days | json | array ISO-8601 `[1..7]` |
| is_active | boolean | |
| deleted_at | | soft delete |

Index: `(is_active, feed_time)` untuk scheduler, `(pond_id, is_active)` untuk halaman jadwal.

### `schedule_revisions`
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint PK | |
| feeding_schedule_id | FK (cascade) | |
| changed_by | FK users (null on delete) | |
| action | varchar(20) | `created`, `updated`, `deleted`, `restored` |
| before_state | json null | snapshot sebelum |
| after_state | json null | snapshot sesudah |
| created_at | timestamp | |

Index: `(feeding_schedule_id, created_at)` — revisi terbaru lebih dulu.

### `feed_commands`
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint PK | |
| device_id | FK devices (cascade) | |
| pond_id | FK ponds (cascade) | |
| feeding_schedule_id | FK (null on delete) | null bila manual |
| requested_by | FK users (null on delete) | |
| source | varchar(20) | `manual`, `schedule` |
| amount_grams | decimal(8,2) | |
| status | varchar(20) | `pending`, `processing`, `success`, `failed` |
| dedupe_key | varchar(64) **unique** null | anti double-click |
| error_message | varchar null | |
| queued_at | timestamp | |
| processed_at | timestamp null | |

Index: `(status, queued_at)` untuk worker antrean, `(device_id, status, created_at)`,
`(pond_id, created_at)`.

### `feeding_logs`
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint PK | |
| pond_id | FK ponds (cascade) | |
| device_id | FK devices (null on delete) | |
| feeding_schedule_id | FK (null on delete) | |
| feed_command_id | FK (null on delete) **unique** | 1 perintah = 1 log |
| recorded_by | FK users (null on delete) | null = sistem |
| source | varchar(20) | |
| amount_grams | decimal(8,2) | takaran aktual |
| status | varchar(20) | `success`, `failed` |
| fed_at | timestamp | waktu pemberian |
| notes | varchar null | catatan simulasi |

Index: `(pond_id, fed_at)`, `(status, fed_at)`, `(device_id, fed_at)`, `fed_at`.

### `activity_logs`
`id`, `user_id` (null), `action`, `subject_type`/`subject_id` (morph), `description`,
`properties` json, `ip_address`, `user_agent`, `created_at`.
Index: `(user_id, created_at)`, `(action, created_at)`.

### `graph_nodes` / `graph_edges`
`graph_nodes`: `id`, `farm_id`, `name`, `type` (`farm`,`area`,`pond`,`warehouse`),
`latitude`, `longitude`.
`graph_edges`: `id`, `from_node_id`, `to_node_id`, `distance_km`, unique `(from,to)`.

### `notifications`
Tabel notifikasi Laravel (`uuid`, `type`, `notifiable`, `data`, `read_at`),
index `(notifiable_type, notifiable_id, read_at)`.

---

## 3. Keputusan Normalisasi

| Keputusan | Alasan |
|---|---|
| `farm_areas` dipisah dari `farms` | satu peternakan punya banyak area; menghindari kolom berulang |
| `ponds.farm_area_id` nullable | kolam boleh belum dikelompokkan |
| `devices.technician_id` (bukan tabel pivot) | satu perangkat ditangani satu teknisi; many-to-many tidak dibutuhkan |
| `feeding_logs.amount_grams` disimpan | fakta historis takaran aktual, bukan turunan jadwal (jadwal bisa berubah) |
| `feed_commands` dan `feeding_logs` dipisah | perintah = niat/antrean, log = hasil eksekusi; memisahkan lifecycle |
| `devices.status` disimpan | status operasional ditetapkan teknisi/simulator, bukan dihitung dari heartbeat |
| `schedule_revisions.before_state/after_state` JSON | snapshot fleksibel untuk Undo tanpa tabel kolom revision |
| `days` disimpan sebagai JSON | array hari ringkas; MySQL 8 mendukung `JSON_CONTAINS` |

**Tidak ada data yang diduplikasi** antar tabel kecuali `pond_id` pada `feed_commands`
dan `feeding_logs`. Kolom ini sengaja didenormalisasi untuk mempercepat filter
per kolam tanpa JOIN tambahan, dan nilainya selalu berasal dari perangkat yang sama
(`devices.pond_id`) saat perintah dibuat.

---

## 4. Soft Delete

Diterapkan pada `farms`, `ponds`, `devices`, `feeding_schedules`.

Alasan: riwayat pakan dan audit tidak boleh hilang ketika pengguna menghapus
data master. Relasi tetap dapat dibaca (baris tidak benar-benar dihapus),
sementara daftar aktif otomatis mengecualikan data terhapus.

`feeding_logs`, `feed_commands`, `activity_logs` **tidak** memakai soft delete —
keduanya adalah catatan historis yang tidak boleh dihapus pengguna.

---

## 5. Index dan Pola Query

| Index | Kolom | Pola query yang dilayani |
|---|---|---|
| `users_role_active_index` | `(role, is_active)` | daftar pengguna per role & status |
| `farms_owner_name_index` | `(owner_id, name)` | daftar peternakan milik pengguna, urut nama |
| `farms_name_index` | `(name)` | pencarian nama (prefix) |
| `ponds_farm_code_unique` | `(farm_id, code)` | validasi kode kolam per peternakan |
| `ponds_farm_name_index` | `(farm_id, name)` | daftar kolam per peternakan |
| `ponds_farm_status_index` | `(farm_id, status)` | filter status kolam |
| `devices_pond_status_index` | `(pond_id, status)` | perangkat per kolam + filter status |
| `devices_technician_name_index` | `(technician_id, name)` | halaman teknisi |
| `schedules_active_time_index` | `(is_active, feed_time)` | scheduler mencari jadwal jatuh tempo |
| `schedules_pond_active_index` | `(pond_id, is_active)` | daftar jadwal per kolam |
| `revisions_schedule_created_index` | `(feeding_schedule_id, created_at)` | riwayat revisi (LIFO) |
| `commands_status_queued_index` | `(status, queued_at)` | worker antrean FIFO |
| `commands_device_status_created_index` | `(device_id, status, created_at)` | panel antrean per perangkat |
| `logs_pond_fed_index` | `(pond_id, fed_at)` | riwayat per kolam, urut waktu |
| `logs_status_fed_index` | `(status, fed_at)` | laporan berdasarkan status + periode |
| `graph_edges_pair_unique` | `(from_node_id, to_node_id)` | mencegah edge ganda |

Urutan kolom mengikuti pola `WHERE` → `JOIN` → `ORDER BY`. Index tidak ditambahkan
pada kolom yang hanya ditampilkan (mis. `description`).

### Catatan pencarian teks

Pencarian memakai `LIKE '%kata%'` agar pengguna dapat menemukan kata di tengah nama
(mis. "Alpha" pada "Kolam Alpha"). Pola ini tidak memakai index B-Tree, sehingga
query **selalu dibatasi lebih dulu** oleh scope kepemilikan/filter yang ber-index
(`owner_id`, `farm_id`, `pond_id`, `status`). Untuk dataset yang jauh lebih besar,
FULLTEXT index dapat ditambahkan tanpa mengubah API `scopeSearch`.

---

## 6. Bukti `EXPLAIN` (MySQL 8.3, data demo)

```sql
EXPLAIN SELECT id,name FROM farms
WHERE owner_id = 2 AND deleted_at IS NULL ORDER BY name LIMIT 10;
-- type: ref | key: farms_owner_name_index | rows: 2 | Extra: Using where
```

```sql
EXPLAIN SELECT id,name FROM ponds
WHERE farm_id = 1 AND deleted_at IS NULL ORDER BY name LIMIT 10;
-- type: ref | key: ponds_farm_name_index | rows: 3 | Extra: Using where
```

```sql
EXPLAIN SELECT id,pond_id,fed_at FROM feeding_logs
WHERE pond_id = 1 ORDER BY fed_at DESC LIMIT 15;
-- type: ref | key: logs_pond_fed_index | rows: 127
-- Extra: Backward index scan; Using index   ← covering index, tanpa filesort
```

```sql
EXPLAIN SELECT id FROM feed_commands
WHERE status = 'pending' ORDER BY queued_at, id LIMIT 25;
-- type: ref | key: commands_status_queued_index | rows: 3 | Extra: Using index
```

```sql
EXPLAIN SELECT id FROM feeding_schedules
WHERE is_active = 1 AND feed_time <= '23:00:00';
-- type: index | key: schedules_active_time_index | Extra: Using where; Using index
```

**Temuan & perbaikan:** versi awal memakai index `(status, created_at)` sementara
query antrean mengurutkan `queued_at`, sehingga muncul `Using filesort`.
Index diubah menjadi `(status, queued_at)` dan `EXPLAIN` menunjukkan
`Using index` tanpa filesort.

---

## 7. Isolasi Data Multi-User

Isolasi tidak bergantung pada UI, tetapi pada:

1. `scopeVisibleTo(User $user)` pada `Farm`, `Pond`, `Device`, `FeedingSchedule`,
   `FeedCommand`, `FeedingLog`.
2. Policy untuk aksi tulis (`update`, `delete`, `create`).
3. Seluruh pencarian record tunggal memakai `visibleTo()->findOrFail()`,
   sehingga ID milik pengguna lain menghasilkan **404** (bukan 403).

Contoh query yang dihasilkan untuk peternak:

```sql
SELECT * FROM ponds
WHERE EXISTS (
  SELECT * FROM farms
  WHERE ponds.farm_id = farms.id AND farms.owner_id = ? AND farms.deleted_at IS NULL
) AND ponds.deleted_at IS NULL
ORDER BY name LIMIT 10;
```
