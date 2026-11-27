# Deploy ke InfinityFree (tanpa kartu kredit)

InfinityFree menyediakan PHP 8.4 + MySQL 8.0 gratis permanen, tanpa kartu
kredit dan tanpa iklan. Karena tidak ada SSH/Composer di hosting, repo ini
menyediakan builder yang menghasilkan paket **upload-ready** berisi vendor
produksi, aset Vite yang sudah di-build, dan installer sekali pakai.

Situs resmi: <https://infinityfree.net/> — pada halaman utamanya tertulis:
*"No credit card required, no hidden fees. Just free hosting."*

## 1. Bangun paket (di komputer lokal)

```bash
cd C:\laragon\www\smart_feeder
mkdir -p build/prod-vendor
cp composer.json composer.lock build/prod-vendor/
cd build/prod-vendor
php C:\laragon\bin\composer\composer.phar install --no-dev --prefer-dist --no-interaction --optimize-autoloader --no-scripts
cd ..\..
php scripts/build-infinityfree.php
```

Hasil:

- `dist/smart-feeding-infinityfree.zip` (~11 MB) — di-upload ke hosting.
- `dist/infinityfree-info.txt` — berisi `APP_KEY`, `INSTALL_TOKEN`, dan URL installer.

Builder juga menyalin `routes/` dan menyesuaikan `index.php` agar berjalan
langsung dari document root `htdocs/` InfinityFree. Cache ENV lokal sengaja
dihapus agar hosting membaca `.env` yang baru.

## 2. Siapkan hosting

1. Daftar di <https://dash.infinityfree.com/register> (cukup email, tanpa kartu).
2. Buat **subdomain**, misalnya `smartfeedingyourname.infinityfreeapp.com`.
3. Buka **MySQL Databases** → buat database baru → catat:
   host, nama database, username, dan password.

## 3. Upload & konfigurasi

1. Extract ZIP, lalu upload **semua isi** folder ke direktori `htdocs/`.
   Boleh lewat File Manager online atau FTP.
2. Edit `.env` di `htdocs/`:

```dotenv
APP_URL=https://<subdomain-anda>.infinityfreeapp.com
DB_HOST=<host MySQL dari panel>
DB_DATABASE=<nama database>
DB_USERNAME=<username database>
DB_PASSWORD=<password database>
```

`APP_KEY` dan `INSTALL_TOKEN` sudah diisi oleh builder — jangan diubah.

3. Lewat File Manager, pastikan `storage/` dan `bootstrap/cache/` writable
   (chmod `755` atau `777`).

## 4. Install database

Buka:

```text
https://<subdomain-anda>.infinityfreeapp.com/install.php?token=<INSTALL_TOKEN>
```

Token ada di `dist/infinityfree-info.txt` dan di baris `INSTALL_TOKEN` pada
`.env`. Installer menjalankan `migrate --force` lalu `db:seed --force`.

Tambahkan `&seed=0` bila hanya ingin migrasi tanpa data demo. Jika seeder
terputus karena batas waktu hosting, buka ulang URL yang sama — seeder punya
guard idempoten sehingga tidak menggandakan data.

**Setelah berhasil, hapus `install.php` dari `htdocs/`.**

## 5. Uji

Buka URL utama dan login:

| Role | Email | Kata sandi |
|---|---|---|
| Peternak | `budi@smartfeeding.test` | `password` |
| Admin | `admin@smartfeeding.test` | `password` |
| Teknisi | `agus@smartfeeding.test` | `password` |

## Verifikasi lokal yang sudah dilakukan

Paket diuji dengan PHP built-in server yang meniru document root `htdocs/`:

| Pemeriksaan | Hasil |
|---|---|
| `/install.php?token=...&seed=0` | `200` |
| `/install.php?token=salah` | `403` |
| `/install.php?token=...` (dengan seeder) | `200`, seeder dilewati bila data ada |
| `/login` | `200` |
| `/build/assets/app-*.css` | `200` (aset Vite terlayani dari root) |
| `/dashboard` tanpa login | `302` ke login |

## 500 Server Error saat klik "Masuk"

Jika yang muncul adalah kotak putih **"500 | Server Error"** tetapi halaman
login masih terlihat di belakangnya, berarti halaman utama berhasil dimuat —
yang gagal adalah **request AJAX Livewire** saat tombol Masuk ditekan.
Penyebab paling sering: folder `storage/` belum writable, koneksi MySQL gagal,
atau `.env` rusak setelah diedit.

1. Upload `dist/fix-and-check.php` ke `htdocs/`, lalu buka:

```text
https://<subdomain-anda>.infinityfreeapp.com/fix-and-check.php?token=<INSTALL_TOKEN>
```

Skrip ini membuat + mengatur izin folder, lalu menguji bootstrap Laravel,
koneksi MySQL, cache, dan session. Jika ada baris bertanda `GAGAL`, itu
penyebabnya.

2. Jika semua `OK` tapi login masih 500, ubah sementara di `.env`:

```dotenv
APP_DEBUG=true
LOG_CHANNEL=single
```

Lalu coba login lagi. Laravel akan menampilkan exception lengkap (atau tulis
ke `storage/logs/laravel.log`). **Kembalikan ke `APP_DEBUG=false` setelah selesai.**

3. Cek juga menu **Error Logs** di panel InfinityFree untuk baris PHP terakhir.

**Hapus `fix-and-check.php` setelah selesai.**

## Error `SQLSTATE[HY000] [1044] Access denied ... to database`

InfinityFree **menambahkan prefix akun** ke nama database. Di panel, daftar
database bertuliskan misalnya `if0_43552844_smart_feeding`, bukan
`smart_feeding`. Isi `.env` harus memakai nama lengkap itu:

```dotenv
DB_USERNAME=if0_43552844
DB_HOST=sql306.infinityfree.com
DB_DATABASE=if0_43552844_smart_feeding
DB_PASSWORD=<password dari panel>
```

Setelah mengubah `.env`:

1. Buka ulang `fix-and-check.php?token=<INSTALL_TOKEN>` — baris **Koneksi MySQL** harus `OK`.
2. Buka ulang `install.php?token=<INSTALL_TOKEN>` — migrasi + seeder dijalankan ke database yang sekarang benar.
3. Hapus kedua file diagnostics, lalu coba login.

Jika masih `Access denied`, periksa `DB_PASSWORD` (copy dari panel MySQL, bukan dari
tempat lain) dan pastikan tidak ada spasi tambahan di baris `.env`.

## Jika login terasa lambat

Hal ini **biasanya bukan salah konfigurasi `.env`**. Penyebab yang paling sering
pada shared hosting gratis:

1. **Permintaan pertama setelah upload** — Laravel mengompilasi seluruh Blade
   ke `storage/framework/views`. Di lokal butuh ±0,8 detik; di hosting gratis
   bisa beberapa detik. Buka halaman 2–3 kali, biasanya langsung cepat.
2. **`storage/` tidak writable** — Blade dikompilasi ulang setiap request.
   Cek lewat File Manager: `storage/`, `storage/framework/`, `storage/framework/views/`,
   `storage/logs/`, dan `bootstrap/cache/` harus `755`/`777`.
3. **CPU/MySQL hosting gratis** — kuota CPU bersama membuat bootstrap PHP dan
   query lebih lambat daripada Laragon di komputer Anda.
4. **Session berbasis file** — Livewire mengirim beberapa request berurutan
   dan file session dikunci; di disk jaringan ini bisa terasa lambat.

### Cara mengukur dengan tepat

Upload `dist/speedtest.php` ke `htdocs/`, lalu buka:

```text
https://<subdomain-anda>.infinityfreeapp.com/speedtest.php?token=<INSTALL_TOKEN>&email=budi@smartfeeding.test
```

Contoh hasil di lokal (sebagai pembanding):

```text
Bootstrap + autoload           0.638 detik
Dashboard summary              0.027 detik
Render Blade dashboard         0.801 detik
Total query: 13
query terlama: ~1,9 ms
writable: YA
```

Cara membaca hasilnya:

| Baris yang lambat | Artinya | Tindakan |
|---|---|---|
| `Bootstrap + autoload` > 3 detik | Hosting/IO lambat | Bukan bug aplikasi; tunggu atau pindah paket hosting |
| `Render Blade` > 2 detik & `writable: TIDAK` | Blade dikompilasi terus | chmod `storage/` dan `bootstrap/cache/` |
| Query terlama > 500 ms | MySQL hosting lambat / index belum terpasang | Kirim output ke saya untuk dianalisis |
| Semua < 1 detik, tapi UI tetap lama | Jaringan / Livewire AJAX | Cek tab Network di DevTools |

**Hapus `speedtest.php` setelah selesai** karena file ini dapat login sebagai user demo.

## Batasan

- Session berbasis file; bisa ter-reset bila hosting membersihkan `storage/`.
- Tidak ada antrean worker; jadwal otomatis perlu cron panel hosting (tidak
  tersedia di paket gratis). Simulasi manual lewat UI tetap berfungsi.
- Seeder demo membuat akun dengan kata sandi `password` — ganti setelah
  demonstrasi bila situs dibagikan publik.
- `install.php` **wajib dihapus** setelah instalasi.
