# Panduan Instalasi

## 1. Prasyarat

| Komponen | Versi minimum | Catatan |
|---|---|---|
| PHP | 8.3 | Ekstensi: `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`, `fileinfo`, `intl`, `zip` |
| Composer | 2.6 | Project memakai Composer 2.11 |
| Node.js | 20 | Project diuji pada Node 22 |
| MySQL | 8.0 | Project diuji pada MySQL 8.3 |
| Git | opsional | Untuk versioning |

Cek cepat:

```bash
php -v
composer -V
node -v && npm -v
mysql --version
```

---

## 2. Langkah Instalasi

### 2.1 Dependency PHP

```bash
cd C:\laragon\www\smart_feeder
composer install
```

### 2.2 Environment

```bash
copy .env.example .env
php artisan key:generate
```

Sesuaikan bagian berikut pada `.env`:

```env
APP_URL=http://smart-feeder.test

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=smart_feeder
DB_USERNAME=root
DB_PASSWORD=
```

> `APP_TIMEZONE=Asia/Jakarta` dipakai agar jadwal pakan mengikuti waktu lokal.

### 2.3 Database

```bash
mysql -u root -p -e "CREATE DATABASE smart_feeder CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
php artisan migrate:fresh --seed
```

`migrate:fresh` akan menghapus seluruh tabel lalu membuat ulang. Jangan jalankan
pada database yang berisi data produksi.

### 2.4 Asset frontend

```bash
npm install
npm run build
```

Untuk pengembangan:

```bash
npm run dev
```

> **Wajib** menjalankan `npm run build` (atau `npm run dev`) sebelum membuka
> aplikasi. Tanpa manifest Vite, halaman akan error
> `ViteManifestNotFoundException`.

### 2.5 Menjalankan aplikasi

```bash
php artisan serve
```

Atau gunakan Laragon: klik **Start All**, lalu buka `http://smart-feeder.test`.

### 2.6 Penjadwalan otomatis (opsional)

```bash
php artisan schedule:work
```

Tanpa ini, jadwal tetap dapat dijalankan manual dari halaman **Simulasi Pakan**
tombol *Jalankan Simulasi Otomatis*, atau lewat:

```bash
php artisan feeding:run-due
```

---

## 3. Konfigurasi Simulasi

Pada `.env`:

```env
FEEDING_DRIVER=simulator
FEEDING_SIMULATOR_FAILURE_RATE=0.05
FEEDING_SIMULATOR_LATENCY_MS=850
FEEDING_QUEUE_BATCH_SIZE=25
```

- `FAILURE_RATE` — probabilitas kegagalan simulasi (0–1). Set `0` agar selalu sukses
  saat demonstrasi, `1` untuk menguji alur gagal + notifikasi.
- `BATCH_SIZE` — jumlah maksimum perintah yang diproses dalam satu eksekusi antrean.

---

## 4. Troubleshooting

| Gejala | Penyebab | Solusi |
|---|---|---|
| `Vite manifest not found` | Asset belum dibuild | `npm install && npm run build` |
| `SQLSTATE[HY000] [1045] Access denied` | Kredensial DB salah | Perbaiki `DB_USERNAME`/`DB_PASSWORD` pada `.env` |
| `could not find driver` | Ekstensi `pdo_mysql` mati | Aktifkan di `php.ini`, restart web server |
| Halaman 500 setelah ubah view | Cache view lama | `php artisan view:clear` |
| Perubahan `.env` tidak terbaca | Config ter-cache | `php artisan config:clear` |
| Grafik tidak muncul | Asset lama / JS error | `npm run build`, cek console browser |
| Jadwal tidak berjalan sendiri | Scheduler tidak aktif | `php artisan schedule:work` atau cron `* * * * * php artisan schedule:run` |
| Notifikasi gagal tidak muncul | `QUEUE_CONNECTION` bukan `sync` dan worker mati | Jalankan `php artisan queue:work` atau set `QUEUE_CONNECTION=sync` |

---

## 5. Reset Data Demo

```bash
php artisan migrate:fresh --seed
```

Perintah ini mengembalikan 6 akun demo, 5 peternakan, 12 kolam, ±30 jadwal, dan
±1.389 riwayat pakan.

---

## 6. Menambah Ikon Lucide

Ikon dirender sebagai inline SVG dari `App\Support\LucideIcons`.

1. Tambahkan nama ikon (format kebab-case Lucide) pada array di
   `scripts/generate-icons.php`.
2. Jalankan:

```bash
php scripts/generate-icons.php
```

3. Gunakan di Blade:

```blade
<x-icon name="fish" :size="18" />
```
