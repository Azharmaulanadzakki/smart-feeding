# Dokumentasi 7 Struktur Data

Semua struktur diimplementasikan dengan **PHP native OOP** pada namespace
`App\DataStructures` — bukan Collection Laravel, bukan sekadar tabel relasional.

Setiap struktur memiliki:

- class tersendiri,
- operasi yang dapat dijalankan dari UI (`/lab/...`),
- unit test pada `tests/Unit/DataStructures`,
- analisis kompleksitas di bawah ini.

---

## 1. Stack (LIFO)

**File:** `app/DataStructures/Stack.php`
**Penerapan nyata:** riwayat revisi jadwal + fitur **Undo**
(`ScheduleService::undoLastChange`).

| Operasi | Deskripsi | Kompleksitas |
|---|---|---|
| `push($item)` | menambah elemen di top | O(1) amortized |
| `pop()` | mengambil & menghapus top | O(1) |
| `peek()` | melihat top tanpa menghapus | O(1) |
| `isEmpty()` | cek kosong | O(1) |
| `size()` | jumlah elemen | O(1) |
| `display()` | top → bottom | O(n) |

**Algoritma Undo**

```
stack ← semua revisi jadwal (urut lama → baru)
revisi ← stack.pop()          // LIFO: perubahan terakhir
jika revisi.action = created → hapus jadwal
jika revisi.action = deleted → restore jadwal + terapkan before_state
selain itu                    → terapkan before_state
hapus baris revisi yang dibatalkan
```

**Demo:** `/lab/stack` — tombol push/pop/peek, visualisasi top, log operasi,
serta daftar revisi nyata dari database.

**Test:** `StackTest` (5 test) — LIFO, peek tidak menghapus, display, clear, stack kosong.

---

## 2. Queue (FIFO)

**File:** `app/DataStructures/Queue.php`
**Penerapan nyata:** antrean perintah pemberian pakan
(`FeedingService::processPending`).

| Operasi | Deskripsi | Kompleksitas |
|---|---|---|
| `enqueue($item)` | menambah di belakang | O(1) |
| `dequeue()` | mengambil dari depan | O(1) amortized |
| `front()` | melihat depan | O(1) |
| `isEmpty()` | cek kosong | O(1) |
| `display()` | depan → belakang | O(n) |

**Mengapa pointer head/tail?**
Implementasi array biasa dengan `array_shift()` berbiaya O(n) karena menggeser
seluruh elemen. Dengan pointer `head`/`tail`, `dequeue()` hanya menaikkan pointer,
dan array dikompaksi saat antrean kosong.

**Alur nyata**

```
FeedCommand::pending()->orderBy('queued_at')->orderBy('id')->limit(25)
        → enqueue ke Queue
        → while (!isEmpty) process(dequeue())
```

Urutan FIFO diuji dengan membandingkan `feeding_logs.feed_command_id`
terhadap urutan `queued_at`.

**Demo:** `/lab/queue` — tombol enqueue/dequeue, visualisasi front/rear,
tombol *Muat dari database* untuk memuat perintah pending nyata.

**Test:** `QueueTest` (6 test) + `FeedingSimulationTest::test_queue_is_processed_in_fifo_order`.

---

## 3. Linked List

**File:** `app/DataStructures/LinkedList.php`, `LinkedListNode.php`
**Penerapan nyata:** daftar jadwal pakan dinamis
(`ScheduleRunner::runDue`, `Simulation\Index` menyusun jadwal hari ini).

| Operasi | Deskripsi | Kompleksitas |
|---|---|---|
| `insert($value, ?$position)` | tambah di akhir / posisi tertentu | O(n) |
| `delete($value)` | hapus node berdasarkan nilai | O(n) |
| `deleteAt($position)` | hapus berdasarkan indeks | O(n) |
| `search($value)` | cari indeks node | O(n) |
| `get($position)` | ambil nilai | O(n) |
| `traverse()` | konversi ke array | O(n) |
| `isEmpty()` / `size()` | status | O(1) |

Setiap node menyimpan `value` dan referensi `next`. Tidak ada array yang
menyimpan urutan; urutan dibentuk oleh pointer.

**Demo:** `/lab/linked-list` — visualisasi node dengan panah, insert pada posisi,
delete, search dengan highlight indeks hasil.

**Test:** `LinkedListTest` (8 test) — insert head/tengah/akhir, delete head,
deleteAt, search, get, edge case kosong.

---

## 4. Rekursif

**File:** `app/DataStructures/RecursiveTraversal.php`
**Penerapan nyata:** penghitungan dan penelusuran hierarki peternakan
(halaman `/lab/recursion`).

| Fungsi | Base case | Recursive case | Kompleksitas |
|---|---|---|---|
| `countNodes($node)` | node null → 0 | 1 + jumlah anak | O(n) |
| `sum($node, $resolver)` | node null → 0 | nilai node + total anak | O(n) |
| `maxDepth($node)` | null → 0, daun → 1 | 1 + max kedalaman anak | O(n) |
| `findPath($node, $id)` | node cocok → jalur | telusuri anak dengan jalur | O(n) |
| `traverseWithDepth($node)` | null → [] | node + anak dengan depth+1 | O(n) |

Ruang bantu O(h) untuk call stack, dengan h = kedalaman pohon (hierarki
peternakan umumnya 4–5 level sehingga aman).

**Demo:** `/lab/recursion` — tombol hitung node, kedalaman, total ikan,
dan pencarian jalur dari root ke node tertentu.

**Test:** `RecursiveTraversalTest` (5 test) — termasuk `findPath` dan depth.

---

## 5. Tree (n-ary)

**File:** `app/DataStructures/Tree.php`, `TreeNode.php`
**Penerapan nyata:** hierarki **Peternakan → Area → Kolam → Perangkat**
dibangun oleh `FarmHierarchyService` dari data relasional.

| Operasi | Deskripsi | Kompleksitas |
|---|---|---|
| `insert($parentId, $id, $label, $data)` | tambah anak | O(1) dengan index bantu |
| `delete($id)` | hapus node + subtree | O(n) |
| `search($id)` | pencarian rekursif | O(n) |
| `preorder()` | induk sebelum anak | O(n) |
| `postorder()` | anak sebelum induk | O(n) |
| `traversal()` | level-order (BFS) | O(n) |
| `depth()` | kedalaman maksimum | O(n) |
| `toArray()` | representasi bersarang untuk UI | O(n) |

Tree bukan sekadar kolom `parent_id`: struktur node dengan `children[]`
dibangun di memori dan ditelusuri dengan algoritma pohon. Data asli di database
tetap ternormalisasi (`farms`, `farm_areas`, `ponds`, `devices`).

**Demo:** `/lab/tree` — insert node lab (di memori), delete, search, serta
tampilan `preorder`, `postorder`, dan level-order. Operasi lab diputar ulang
(replay) di atas pohon hasil database sehingga data asli tidak berubah.

**Test:** `TreeTest` (9 test) — insert, duplikat, parent tidak ada, search,
preorder, postorder, level-order, delete subtree, depth.

---

## 6. Graph (adjacency list)

**File:** `app/DataStructures/Graph.php`
**Penerapan nyata:** pemetaan lokasi dan jalur distribusi pakan
(tabel `graph_nodes`, `graph_edges`).

| Operasi | Deskripsi | Kompleksitas |
|---|---|---|
| `addVertex($v)` | tambah simpul | O(1) |
| `addEdge($from, $to, $w)` | tambah sisi (dua arah default) | O(1) |
| `removeVertex($v)` | hapus simpul + sisi terkait | O(V + E) |
| `removeEdge($from, $to)` | hapus sisi | O(1) |
| `bfs($start)` | telusur level-order (Queue) | O(V + E) |
| `dfs($start)` | telusur mendalam (Stack) | O(V + E) |
| `dijkstra($start)` | jarak terpendek (priority queue) | O((V + E) log V) |
| `shortestPath($start, $end)` | rekonstruksi jalur + biaya | O((V + E) log V) |

Graph dibangun dari adjacency list: `array<string, array<string, float>>`
(vertex → tetangga → bobot km). Representasi ini hemat memori untuk graph
jarang seperti jaringan kolam.

**Demo:** `/lab/graph` — tambah/hapus vertex & edge, jalankan BFS/DFS/Dijkstra,
lihat adjacency list dan jalur terpendek beserta total km.

**Test:** `GraphTest` (8 test) — edge dua arah, BFS, DFS, jalur terpendek,
vertex terisolasi (cost null), remove vertex/edge, isolated vertex pada `toArray`.

---

## 7. Database (CRUD + relasi)

**Penerapan nyata:** seluruh aplikasi (multi-user, relasional).
**Demo:** `/lab/database` — CREATE/UPDATE/DELETE pada data nyata, query relasional
(`withCount`), demonstrasi **rollback transaksi**, dan log SQL + durasi.

| Operasi | Implementasi | Catatan |
|---|---|---|
| Create | `Farm::create()` dalam `DB::transaction` | rollback bila gagal |
| Read | `withCount(['ponds','devices'])` | eager loading, tanpa N+1 |
| Update | `$farm->update()` | dibatasi Policy |
| Delete | soft delete | riwayat tetap utuh |
| Relational query | `whereHas` / `with` | isolasi `visibleTo()` |

Lab ini juga menampilkan query yang dieksekusi (`DB::listen`) sehingga
peserta dapat melihat SQL asli, termasuk `INSERT ... values (...)` di dalam
transaksi dan bukti bahwa rollback tidak menyisakan baris.

**Test:** `SearchAndPaginationTest` (N+1), `FarmManagementTest` (CRUD + soft delete),
`AuthorizationTest` (isolasi), `PageSmokeTest::test_csv_export_streams_content`.

---

## Ringkasan Kompleksitas

| Struktur | Operasi dominan | Kompleksitas | Dipakai di |
|---|---|---|---|
| Stack | push/pop/peek | O(1) | Undo revisi jadwal |
| Queue | enqueue/dequeue | O(1) | Antrean perintah pakan |
| Linked List | insert/delete/search | O(n) | Daftar jadwal dinamis |
| Rekursif | count/depth/path | O(n), ruang O(h) | Hierarki peternakan |
| Tree | traversal/search | O(n) | Struktur peternakan |
| Graph | BFS/DFS/Dijkstra | O(V+E) / O((V+E) log V) | Jalur distribusi pakan |
| Database | CRUD + join | O(log n) dengan index | Seluruh aplikasi |

---

## Cara Menjalankan Demo

1. Login sebagai peternak (`budi@smartfeeding.test` / `password`).
2. Buka menu **Data Structure Lab**.
3. Pilih struktur, jalankan operasi, amati visualisasi dan log.
4. Bandingkan hasil dengan unit test:

```bash
php artisan test --filter=DataStructures
```
