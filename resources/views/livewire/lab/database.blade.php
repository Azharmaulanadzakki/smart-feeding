<div>
    <x-page-header title="Database — CRUD & Relasi" subtitle="Penyimpanan data multi-user dengan transaksi dan isolasi kepemilikan.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Data Structure Lab', 'url' => route('lab.index')],
                ['label' => 'Database'],
            ]" />
        </x-slot:breadcrumb>
    </x-page-header>

    <div class="grid grid-cols-1 gap-4 xl:grid-cols-3">
        <div class="space-y-4">
            @if (auth()->user()->canManageOperationalData())
                <section class="card">
                    <div class="card-header">
                        <h2 class="text-sm font-semibold text-navy">Create</h2>
                        <span class="font-mono text-[11px] text-muted">INSERT</span>
                    </div>

                    <form wire:submit="createFarm" class="card-body space-y-3">
                        <div>
                            <label for="db-name" class="label">Nama Peternakan</label>
                            <input id="db-name" type="text" wire:model="name" class="input" placeholder="Peternakan Lab">
                            @error('name') <p class="error-text">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="db-city" class="label">Kota</label>
                            <input id="db-city" type="text" wire:model="city" class="input" placeholder="Sidoarjo">
                            @error('city') <p class="error-text">{{ $message }}</p> @enderror
                        </div>

                        <button type="submit" class="btn-primary w-full" wire:loading.attr="disabled" wire:target="createFarm">
                            <x-icon name="plus" :size="15" />
                            Simpan (dalam transaksi)
                        </button>
                    </form>
                </section>

                <section class="card">
                    <div class="card-header">
                        <h2 class="text-sm font-semibold text-navy">Uji Rollback</h2>
                    </div>

                    <div class="card-body space-y-2">
                        <p class="text-xs leading-relaxed text-muted">
                            Membuat record lalu sengaja melempar exception di dalam transaksi.
                            Jika rollback bekerja, jumlah baris tidak berubah.
                        </p>

                        <button type="button" wire:click="rollbackDemo" class="btn-secondary w-full" wire:loading.attr="disabled" wire:target="rollbackDemo">
                            <x-icon name="undo-2" :size="15" />
                            Jalankan rollback
                        </button>
                    </div>
                </section>
            @else
                <section class="card">
                    <div class="card-body">
                        <p class="text-xs leading-relaxed text-muted">
                            Anda masuk sebagai teknisi. Operasi tulis (create/update/delete) dibatasi
                            untuk admin dan peternak, sehingga lab ini hanya menampilkan operasi baca.
                        </p>
                    </div>
                </section>
            @endif
        </div>

        <div class="space-y-4 xl:col-span-2">
            @if ($message !== '')
                <div @class([
                    'flex items-start gap-2 rounded-lg border px-4 py-3 text-xs',
                    'border-success/20 bg-success/5 text-success' => $messageTone === 'success',
                    'border-warning/20 bg-warning/5 text-warning' => $messageTone === 'warning',
                    'border-danger/20 bg-danger/5 text-danger' => $messageTone === 'danger',
                    'border-line bg-surface text-ink' => $messageTone === 'info',
                ])>
                    <x-icon name="info" :size="15" class="mt-0.5" />
                    <span>{{ $message }}</span>
                </div>
            @endif

            <section class="card">
                <div class="card-header">
                    <div>
                        <h2 class="text-sm font-semibold text-navy">Read — Relational Query</h2>
                        <p class="mt-0.5 text-xs text-muted">
                            withCount() untuk kolam & perangkat, dibatasi 10 baris
                        </p>
                    </div>
                </div>

                @if ($rows === [])
                    <x-empty-state icon="database" title="Belum ada data" description="Tambahkan peternakan melalui form di samping." />
                @else
                    <div class="table-wrap thin-scroll">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Nama</th>
                                    <th>Kode</th>
                                    <th>Kota</th>
                                    <th class="text-center">Kolam</th>
                                    <th class="text-center">Perangkat</th>
                                    @if (auth()->user()->canManageOperationalData())
                                        <th class="text-right">Aksi</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($rows as $row)
                                    <tr wire:key="db-row-{{ $row['id'] }}">
                                        <td class="font-medium text-navy">{{ $row['name'] }}</td>
                                        <td class="font-mono text-xs text-muted">{{ $row['code'] }}</td>
                                        <td class="text-muted">{{ $row['city'] }}</td>
                                        <td class="text-center">{{ $row['ponds'] }}</td>
                                        <td class="text-center">{{ $row['devices'] }}</td>
                                        @if (auth()->user()->canManageOperationalData())
                                            <td>
                                            <div class="flex items-center justify-end gap-1">
                                                <button type="button" wire:click="renameFarm({{ $row['id'] }})" class="btn-ghost btn-sm" title="Ubah nama">
                                                    <x-icon name="pencil" :size="14" />
                                                </button>

                                                <button
                                                    type="button"
                                                    wire:click="deleteFarm({{ $row['id'] }})"
                                                    wire:confirm="Hapus data ini? (soft delete)"
                                                    class="btn-ghost btn-sm text-danger hover:bg-danger/10 hover:text-danger"
                                                    title="Hapus"
                                                >
                                                    <x-icon name="trash-2" :size="14" />
                                                </button>
                                            </div>
                                        </td>
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            <section class="card">
                <div class="card-header">
                    <div>
                        <h2 class="text-sm font-semibold text-navy">Query Terakhir</h2>
                        <p class="mt-0.5 text-xs text-muted">{{ $totalQueries }} query · {{ $totalTime }} ms</p>
                    </div>
                </div>

                <div class="card-body">
                    @if ($queries === [])
                        <p class="py-4 text-center text-xs text-muted">Belum ada query pada sesi ini.</p>
                    @else
                        <div class="space-y-2">
                            @foreach ($queries as $query)
                                <div class="rounded-lg bg-navy px-3 py-2">
                                    <p class="break-all font-mono text-[11px] leading-relaxed text-slate-200">{{ $query['sql'] }}</p>
                                    <p class="mt-1 text-[10px] text-slate-400">{{ $query['time'] }} ms</p>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </section>
        </div>
    </div>

    <section class="card mt-4">
        <div class="card-header">
            <h2 class="text-sm font-semibold text-navy">Mengapa Transaksi & Index Penting</h2>
        </div>

        <div class="card-body grid grid-cols-1 gap-5 text-xs leading-relaxed text-muted lg:grid-cols-3">
            <div>
                <p class="font-medium text-navy">Transaksi (ACID)</p>
                <p class="mt-1">
                    Operasi yang menyentuh beberapa tabel dibungkus <span class="font-mono text-ink">DB::transaction()</span>.
                    Jika satu langkah gagal, seluruh perubahan dibatalkan sehingga tidak ada data setengah jadi.
                </p>
            </div>

            <div>
                <p class="font-medium text-navy">Isolasi Multi-User</p>
                <p class="mt-1">
                    Setiap query memakai scope <span class="font-mono text-ink">visibleTo()</span> dan Policy,
                    sehingga peternak tidak dapat membaca atau mengubah data peternak lain meskipun menebak ID.
                </p>
            </div>

            <div>
                <p class="font-medium text-navy">Index & N+1</p>
                <p class="mt-1">
                    Kolom yang sering difilter diberi index komposit, dan relasi dimuat dengan
                    <span class="font-mono text-ink">with()/withCount()</span> agar jumlah query tidak tumbuh
                    mengikuti jumlah baris.
                </p>
            </div>
        </div>
    </section>
</div>
