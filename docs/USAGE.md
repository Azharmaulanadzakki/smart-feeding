# Panduan Penggunaan

Panduan ini menjelaskan alur kerja aplikasi untuk setiap role.

---

## 1. Masuk ke Aplikasi

1. Buka `http://smart-feeder.test` (atau `http://127.0.0.1:8000`).
2. Masuk dengan akun demo:

| Role | Email | Kata sandi |
|---|---|---|
| Admin | `admin@smartfeeding.test` | `password` |
| Peternak | `budi@smartfeeding.test` | `password` |
| Teknisi | `agus@smartfeeding.test` | `password` |

Registrasi mandiri hanya membuat akun **Peternak**. Akun Admin dan Teknisi dibuat
oleh Administrator melalui menu **Pengguna**.

---

## 2. Alur Peternak

### 2.1 Menyiapkan data

1. **Peternakan → Tambah Peternakan**
   Isi nama, lokasi, dan koordinat (opsional). Kode peternakan dibuat otomatis.
2. **Kolam → Tambah Kolam**
   Pilih peternakan, isi nama, populasi, kapasitas. Area dapat dibuat langsung
   dari form (kolom "Nama area baru").
3. **Perangkat → Tambah Perangkat**
   Pilih kolam, isi nama. Kode perangkat otomatis (`ESP32-XXXXXX`) bila dikosongkan.
   Status awal sebaiknya **Online** agar dapat menerima perintah.

### 2.2 Membuat jadwal pakan

1. **Jadwal Pakan → Tambah Jadwal**.
2. Pilih kolam, jam, takaran (gram), dan hari pelaksanaan.
3. Sistem menolak jadwal ganda pada kolam dan jam yang sama.
4. Setiap perubahan tercatat pada **Riwayat Perubahan** (ikon jam).
5. Tombol **Undo** membatalkan perubahan terakhir (LIFO) — dapat dipakai
   untuk mengembalikan jadwal yang terhapus.

### 2.3 Menjalankan pemberian pakan

**Manual**

1. Buka **Simulasi Pakan**.
2. Pilih kolam, isi takaran (atau klik preset 100/250/500/1000 g).
3. Klik **Beri Pakan Sekarang**.
4. Perintah masuk antrean (pending) lalu langsung diproses (processing → success/failed).
5. Catatan hasil muncul di bawah form dan tersimpan di riwayat.

**Antrean**

- Panel **Antrean Perintah** menampilkan perintah pending berurutan (FIFO).
- Klik **Proses Antrean (FIFO)** untuk memproses semuanya berurutan.
- Klik ganda pada tombol pakan tidak membuat perintah baru (dedupe 1 menit).

**Otomatis**

- Klik **Jalankan Simulasi Otomatis** untuk membuat perintah dari semua jadwal
  hari ini yang sudah jatuh tempo, lalu memproses antreannya.
- Untuk otomatis penuh, jalankan `php artisan schedule:work` di server.

### 2.4 Memantau hasil

- **Dashboard** — ringkasan peternakan, kolam, perangkat, pakan hari ini,
  grafik 14 hari, jadwal berikutnya, status perangkat.
- **Riwayat Pakan** — filter tanggal/kolam/status, cari kolam atau perangkat,
  klik panah untuk melihat detail jejak perintah.
- **Laporan** — pilih periode (7/30/90 hari), lihat tren harian dan statistik
  per kolam, unduh CSV.

---

## 3. Alur Teknisi

Teknisi hanya melihat perangkat yang **ditugaskan** kepadanya.

1. **Perangkat** — daftar perangkat yang ditugaskan, status, dan heartbeat terakhir.
2. **Ubah perangkat** — ubah status menjadi **Perawatan** bila perangkat bermasalah.
   Perangkat berstatus perawatan menolak perintah pakan.
3. **Simulasi Pakan** — dapat menjalankan pakan untuk kolam dengan perangkatnya.
4. **Riwayat & Laporan** — hanya data dari perangkat yang ditugaskan.
5. **Notifikasi** — kegagalan pakan muncul pada lonceng di topbar.

Teknisi tidak dapat membuat/mengubah peternakan, kolam, atau jadwal.

---

## 4. Alur Admin

1. **Pengguna** — tambah/ubah akun, ubah role, aktif/nonaktifkan akun.
   Akun sendiri tidak dapat dinonaktifkan.
2. **Peternakan/Kolam/Perangkat/Jadwal** — akses penuh ke seluruh data.
3. **Log Aktivitas** — jejak audit tindakan pengguna (aksi, deskripsi, IP, waktu).
4. **Laporan** — konsumsi seluruh peternakan.

---

## 5. Data Structure Laboratory

Menu **Data Structure Lab** menyediakan tujuh halaman demo:

| Halaman | Yang dapat dicoba |
|---|---|
| Stack | push/pop/peek, visualisasi top, revisi jadwal nyata |
| Queue | enqueue/dequeue, muat perintah pending nyata |
| Linked List | insert posisi, delete, search dengan highlight |
| Rekursif | hitung node, kedalaman, total ikan, jalur ke node |
| Tree | insert/delete/search, preorder/postorder/level-order |
| Graph | tambah/hapus vertex & edge, BFS/DFS/Dijkstra |
| Database | create/update/delete, rollback, log SQL |

Setiap halaman menyertakan penjelasan algoritma dan tabel kompleksitas.

---

## 6. Tips Demonstrasi

1. **Tunjukkan isolasi data** — login sebagai `siti`, buka URL peternakan milik `budi`
   secara manual; sistem mengembalikan 404.
2. **Tunjukkan FIFO** — buat 3 perintah pending, buka Lab Queue → *Muat dari database*,
   lalu proses dari halaman Simulasi.
3. **Tunjukkan Undo (LIFO)** — ubah takaran jadwal dua kali, lalu klik Undo dua kali;
   nilai kembali ke kondisi awal secara berurutan.
4. **Tunjukkan dedupe** — klik *Beri Pakan Sekarang* dua kali cepat; hanya satu
   perintah tercatat.
5. **Tunjukkan kegagalan** — set `FEEDING_SIMULATOR_FAILURE_RATE=1`, jalankan pakan;
   status gagal, notifikasi muncul di lonceng, log tercatat.
6. **Tunjukkan performa** — halaman Riwayat memuat 1.389 baris dengan pagination
   dan filter; jumlah query tetap (tidak tumbuh per baris).

---

## 7. Perawatan Rutin

| Tugas | Perintah |
|---|---|
| Membersihkan cache view | `php artisan view:clear` |
| Membersihkan cache config | `php artisan config:clear` |
| Menjalankan scheduler | `php artisan schedule:work` |
| Menjalankan worker queue | `php artisan queue:work` (jika `QUEUE_CONNECTION=database`) |
| Reset data demo | `php artisan migrate:fresh --seed` |
| Menjalankan test | `php artisan test` |
