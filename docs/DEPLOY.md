# Deploy Gratis ke Render + TiDB Cloud

Panduan ini membuat Smart Feeding bisa dibuka teman Anda lewat URL publik,
**tanpa biaya dan tanpa kartu kredit**. Kombinasinya:

| Komponen | Layanan | Paket gratis | Catatan |
|---|---|---|---|
| Web + PHP | [Render](https://render.com/) Web Service (Docker) | 0.1 CPU / 512 MB, 750 jam instance per bulan | Service **tidak aktif otomatis setelah ±15 menit tanpa traffic**; kunjungan pertama berikutnya butuh tunggu ±30–60 detik |
| Database | [TiDB Cloud Starter](https://tidbcloud.com/) (MySQL-compatible) | 5 GiB storage + 50 juta Request Unit/bulan, maks. 5 instance gratis per organisasi | TLS wajib; koneksi public endpoint diperbolehkan |

> Kuota dan perilaku free tier dapat berubah. Angka di atas berdasarkan dokumentasi
> resmi Render dan PingCAP yang diverifikasi saat penulisan. Pastikan lagi di halaman
> pricing saat Anda mendaftar.

Artefak yang sudah disiapkan di repo:

- `Dockerfile` — FrankenPHP + PHP 8.3, build aset Vite, install komposer.
- `docker/Caddyfile` — listen sesuai env `PORT` dari Render, root ke `public/`.
- `docker/entrypoint.sh` — `package:discover`, cache, `migrate --force`, seeder idempoten.
- `render.yaml` — Blueprint Render dengan seluruh environment variable.

---

## 1. Buat database TiDB Cloud Starter

1. Daftar/login di <https://tidbcloud.com/>.
2. **My TiDB → Create Cluster → Starter → MySQL-compatible**.
3. Pilih region **Singapore** agar latensi ke Render (juga Singapore) rendah.
4. Beri nama misalnya `smart-feeding`, lalu buat. Tidak ada kartu kredit yang diminta.
5. Setelah cluster aktif, klik **Connect**:
   - Connection type: **Public**.
   - Klik **Generate Password**, lalu **simpan** passwordnya (tidak ditampilkan ulang).
   - Catat **Host**, **Port** (`4000`), **User name** (format `<prefix>.root`), dan
     **Database** (default `test`).

Contoh nilai yang akan Anda masukkan ke Render:

```text
DB_HOST=xxxxxx.ap-southeast-1.prod.aws.tidbcloud.com
DB_PORT=4000
DB_DATABASE=test
DB_USERNAME=xxxxxx.root
DB_PASSWORD=<password yang digenerate>
```

Perhatikan **prefix pada username wajib disertakan** (mis. `a1B2c3.root`), bukan
sekadar `root`.

---

## 2. Siapkan APP_KEY

APP_KEY dipakai Laravel untuk mengenkripsi cookie dan session. Generate di komputer
Anda (Laragon sudah punya PHP):

```bash
cd C:\laragon\www\smart_feeder
php artisan key:generate --show
```

Outputnya berbentuk `base64:...`. Salin utuh — nanti dimasukkan ke Render.

> Jangan memakai APP_KEY dari `.env` lokal yang sudah terpakai untuk data uji
> bila Anda ingin sesi lokal dan produksi benar-benar terpisah. Nilai mana pun
> yang valid selama panjangnya 32 byte.

---

## 3. Deploy manual di Render (paling aman tanpa kartu)

> **Jika muncul modal "Add Card", klik `Cancel`.** Itu halaman untuk *paid
> instance* — bukan syarat membuat web service gratis. Jangan isi kartu.

1. Buka <https://dashboard.render.com/> → **New → Web Service**.
   (Bukan **New Blueprint Instance** — jalur itulah yang kadang membawa Anda
   ke halaman kartu.)
2. Hubungkan GitHub → pilih repo `Azharmaulanadzakki/smart-feeding` → branch `main`.
3. **Language / Runtime → Docker.** Render akan otomatis memakai `Dockerfile`
   di root repo.
4. **Compute plan → `Free`** (0.1 CPU / 512 MB, `$0/month`).
   Jangan pilih `starter`, `0.5c-512mb`, atau plan lain yang berbayar.
5. **Advanced → Health Check Path:** `/up`.
6. **Advanced → Environment Variables:** tambahkan semua baris ini.

| Key | Nilai |
|---|---|
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` |
| `APP_KEY` | Hasil `php artisan key:generate --show` |
| `APP_URL` | `https://smart-feeding.onrender.com` (sesuaikan bila nama sudah dipakai) |
| `LOG_CHANNEL` | `stderr` |
| `CACHE_STORE` | `file` |
| `SESSION_DRIVER` | `file` |
| `QUEUE_CONNECTION` | `sync` |
| `DB_CONNECTION` | `mysql` |
| `DB_HOST` | Host TiDB dari langkah 1 |
| `DB_PORT` | `4000` |
| `DB_DATABASE` | `test` |
| `DB_USERNAME` | `<prefix>.root` — **prefix wajib** |
| `DB_PASSWORD` | Password yang digenerate |
| `MYSQL_ATTR_SSL_CA` | `/etc/ssl/certs/ca-certificates.crt` — **jangan dihapus** |

7. Klik **Deploy Web Service**. Build pertama memakan waktu beberapa menit.
8. Pantau **Logs**. Urutan suksesnya:

```text
Package discovery complete
Config cache cleared / created
Compiled view files
Migrating ... DONE
Seeder dilewati / Seeding ...
frankenphp run --config /etc/caddy/Caddyfile
```

9. Buka URL Render. Halaman login harus tampil dengan CSS dan grafik yang benar.

Render akan otomatis build ulang setiap kali ada push ke `main`. Restart manual:
**Service → Manual Deploy → Deploy latest commit**.

**Kartu kredit tidak diperlukan.** Dokumentasi TiDB menyatakan persis:
*"No credit card is required to get started."* Render menampilkan paket Free
sebagai `$0/month` / *"Deploy for free"*, dan dokumentasinya juga membahas
kondisi workspace yang *belum* memiliki payment method — artinya akun dan
service gratis bisa dibuat tanpa kartu. Kartu baru diperlukan hanya bila Anda
sengaja menambah instance gratis TiDB ke-6 ke atas atau upgrade ke paket berbayar.

### Jalur alternatif: Blueprint

Jika lebih suka sekali klik:
**[Deploy ke Render](https://render.com/deploy?repo=https://github.com/Azharmaulanadzakki/smart-feeding)**
→ pilih `main` → isi 5 variabel `sync: false` (`APP_KEY`, `APP_URL`, `DB_HOST`,
`DB_USERNAME`, `DB_PASSWORD`) → **Apply**. `render.yaml` sudah berisi
`plan: free` dan variabel lainnya. Jika form tetap meminta kartu, kembali ke
jalur manual di atas.

### Jika sudah terlanjur membuat service berbayar

Hapus service itu (**Settings → Delete Service**), lalu buat ulang dari langkah 1.
Mengganti plan lewat **Compute → Edit → Free** juga bisa, tetapi membuat ulang
lebih bersih untuk demo ini.

---

## 4. Uji sebagai teman Anda

Kirim URL `https://smart-feeding.onrender.com` dan akun demo:

| Role | Email | Kata sandi |
|---|---|---|
| Admin | `admin@smartfeeding.test` | `password` |
| Peternak | `budi@smartfeeding.test` | `password` |
| Teknisi | `agus@smartfeeding.test` | `password` |

Karena ini environment publik, **segera ganti kata sandi akun demo** lewat halaman
Profil setelah Anda selesai demonstrasi.

---

## 5. Masalah umum

| Gejala | Penyebab & perbaikan |
|---|---|
| HTTP 500 saat buka, log `SQLSTATE[HY000]`/`SSL` | `DB_USERNAME` tidak memakai prefix TiDB, atau `MYSQL_ATTR_SSL_CA` hilang. Periksa **Environment** di Render lalu restart. |
| `Access denied for user` | Password TiDB salah/terputus saat disalin. Generate ulang di console TiDB, lalu update `DB_PASSWORD`. |
| Halaman putih / aset 404 | Build Vite gagal. Lihat log build; pastikan `npm ci` dan `npm run build` sukses. |
| Load pertama sangat lama | Free Render berhenti setelah idle. Normal — tunggu 30–60 detik. Upgrade ke paid bila ingin selalu aktif. |
| Redirect ke `http://` | `APP_URL` belum https atau trusted proxy tidak aktif. Perbarui `APP_URL` di Render. |
| Session logout sendiri | Render memakai filesystem ephemeral; session file hilang saat **spin-down setelah 15 menit idle**, restart, maupun redeploy. Untuk demo ini dapat diterima. |

---

## 6. Batasan deploy gratis

- **Sleep**: Render free menghentikan instance setelah idle; tidak cocok untuk
  layanan yang harus merespons instan sepanjang waktu.
- **Session berbasis file**: akan ter-reset saat service spin-down (15 menit idle),
  restart, atau redeploy — bukan hanya saat redeploy seperti di server lokal.
- **Database publik**: aman untuk demo, tapi untuk produksi sebaiknya batasi
  IP / pakai private endpoint dan ganti semua kredensial demo.
- **Belum ada MQTT/ESP32 nyata**: perangkat masih disimulasikan lewat
  `SimulatorDevice`.
- **Ekspor**: CSV saja, belum PDF/XLSX.

---

## 7. Alternative bila Render tidak tersedia

- **Fly.io**: harga pay-as-you-go, bukan gratis permanen lagi — tidak memenuhi
  syarat "gratis".
- **Koyeb / Railway**: biasanya hanya kredit trial, bukan free tier permanen.
- **Shared hosting PHP (InfinityFree, dll.)**: gratis, tetapi tidak ada SSH dan
  Laravel perlu penyesuaian `public_html`; kurang cocok untuk project ini.

Rekomendasi tetap **Render + TiDB Cloud Starter** karena keduanya memiliki
free tier permanen tanpa kartu kredit saat panduan ini dibuat.
