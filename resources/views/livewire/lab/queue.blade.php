<div>
    <x-page-header title="Queue — FIFO" subtitle="Antrean perintah pemberian pakan.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Data Structure Lab', 'url' => route('lab.index')],
                ['label' => 'Queue'],
            ]" />
        </x-slot:breadcrumb>
    </x-page-header>

    <div class="grid grid-cols-1 gap-4 xl:grid-cols-3">
        <section class="card">
            <div class="card-header">
                <h2 class="text-sm font-semibold text-navy">Operasi</h2>
                <span class="font-mono text-[11px] text-muted">App\DataStructures\Queue</span>
            </div>

            <div class="card-body space-y-3">
                <form wire:submit="enqueue" class="space-y-2">
                    <label for="queue-value" class="label">Nilai</label>
                    <input id="queue-value" type="text" wire:model="value" class="input" placeholder="Contoh: Perintah #4 — Kolam B2 (400 g)">
                    @error('value') <p class="error-text">{{ $message }}</p> @enderror

                    <button type="submit" class="btn-primary w-full">
                        <x-icon name="plus" :size="15" />
                        enqueue()
                    </button>
                </form>

                <button type="button" wire:click="dequeue" class="btn-secondary w-full">
                    <x-icon name="arrow-right" :size="15" />
                    dequeue()
                </button>

                <div class="grid grid-cols-2 gap-2">
                    <button type="button" wire:click="seedDemo" class="btn-ghost">Muat contoh</button>
                    <button type="button" wire:click="clear" class="btn-ghost text-danger hover:bg-danger/10 hover:text-danger">clear()</button>
                </div>

                <div class="rounded-lg bg-canvas px-3 py-2.5 text-xs">
                    <div class="flex justify-between">
                        <span class="text-muted">isEmpty()</span>
                        <span class="font-medium text-ink">{{ $isEmpty ? 'true' : 'false' }}</span>
                    </div>
                    <div class="mt-1 flex justify-between gap-2">
                        <span class="text-muted">front()</span>
                        <span class="max-w-[10rem] truncate font-medium text-ink">{{ $front ?? 'null' }}</span>
                    </div>
                    <div class="mt-1 flex justify-between">
                        <span class="text-muted">size()</span>
                        <span class="font-medium text-ink">{{ count($items) }}</span>
                    </div>
                </div>
            </div>
        </section>

        <section class="card xl:col-span-2">
            <div class="card-header">
                <h2 class="text-sm font-semibold text-navy">Visualisasi Antrean</h2>
                <span class="text-xs text-muted">{{ count($items) }} elemen</span>
            </div>

            <div class="card-body">
                @if ($isEmpty)
                    <x-empty-state icon="list" title="Antrean kosong" description="Jalankan enqueue() untuk menambah perintah." />
                @else
                    <div class="flex items-center gap-1.5 overflow-x-auto pb-2 thin-scroll">
                        @foreach ($items as $item)
                            <div class="flex shrink-0 items-center gap-1.5">
                                <div @class([
                                    'w-40 rounded-lg border px-3 py-2.5',
                                    'border-primary bg-primary-soft/60' => $loop->first,
                                    'border-line bg-surface' => ! $loop->first,
                                ])>
                                    @if ($loop->first)
                                        <p class="text-[10px] font-semibold uppercase tracking-wide text-primary">front</p>
                                    @endif

                                    <p class="mt-0.5 line-clamp-2 text-xs text-ink">{{ $item }}</p>
                                    <p class="mt-1 text-[10px] text-muted">posisi {{ $loop->index }}</p>
                                </div>

                                @if (! $loop->last)
                                    <x-icon name="chevron-right" :size="14" class="shrink-0 text-muted" />
                                @endif
                            </div>
                        @endforeach

                        <x-icon name="arrow-left" :size="14" class="shrink-0 rotate-180 text-muted" />
                        <span class="shrink-0 text-[10px] uppercase tracking-wide text-muted">rear</span>
                    </div>
                @endif

                <div class="mt-5">
                    <p class="stat-label">Log operasi</p>

                    <div class="mt-2 space-y-1.5">
                        @forelse ($log as $entry)
                            <p @class([
                                'rounded-md px-2.5 py-1.5 font-mono text-[11px]',
                                'bg-success/5 text-success' => $entry['tone'] === 'success',
                                'bg-warning/5 text-warning' => $entry['tone'] === 'warning',
                                'bg-primary-soft/50 text-primary' => $entry['tone'] === 'info',
                                'bg-canvas text-muted' => $entry['tone'] === 'neutral',
                            ])>
                                {{ $entry['message'] }}
                            </p>
                        @empty
                            <p class="text-xs text-muted">Belum ada operasi.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </section>
    </div>

    <div class="mt-4 grid grid-cols-1 gap-4 xl:grid-cols-3">
        <section class="card xl:col-span-2">
            <div class="card-header">
                <div>
                    <h2 class="text-sm font-semibold text-navy">Penerapan Nyata: Antrean Perintah Pakan</h2>
                    <p class="mt-0.5 text-xs text-muted">{{ $pendingCount }} perintah pending pada database Anda</p>
                </div>

                <button type="button" wire:click="loadRealQueue" class="btn-secondary btn-sm">
                    <x-icon name="database" :size="14" />
                    Muat dari database
                </button>
            </div>

            <div class="card-body text-xs leading-relaxed text-muted">
                <p>
                    <span class="font-mono text-ink">FeedingService::processPending()</span> memuat perintah
                    berstatus <span class="font-medium text-ink">pending</span> ke dalam Queue, lalu memprosesnya
                    satu per satu dengan <span class="font-mono text-ink">dequeue()</span>. Urutan eksekusi
                    dijamin sesuai <span class="font-medium text-ink">queued_at</span> kemudian <span class="font-mono text-ink">id</span>.
                </p>

                <p class="mt-2">
                    Tombol di atas memuat data nyata ke visualisasi agar urutan FIFO dapat diperiksa sebelum diproses
                    pada halaman Simulasi Pakan.
                </p>
            </div>
        </section>

        <section class="card">
            <div class="card-header">
                <h2 class="text-sm font-semibold text-navy">Algoritma</h2>
            </div>

            <div class="card-body space-y-3 text-xs">
                <p class="leading-relaxed text-muted">
                    Queue memakai pointer <span class="font-mono text-ink">head</span> dan
                    <span class="font-mono text-ink">tail</span> pada array sehingga dequeue tidak perlu
                    menggeser seluruh elemen (menghindari O(n)).
                </p>

                <table class="w-full text-left">
                    <thead>
                        <tr class="text-[10px] uppercase tracking-wide text-muted">
                            <th class="pb-1">Operasi</th>
                            <th class="pb-1 text-right">Kompleksitas</th>
                        </tr>
                    </thead>
                    <tbody class="text-ink">
                        <tr class="border-t border-line"><td class="py-1.5">enqueue()</td><td class="py-1.5 text-right font-mono">O(1)</td></tr>
                        <tr class="border-t border-line"><td class="py-1.5">dequeue()</td><td class="py-1.5 text-right font-mono">O(1)*</td></tr>
                        <tr class="border-t border-line"><td class="py-1.5">front()</td><td class="py-1.5 text-right font-mono">O(1)</td></tr>
                        <tr class="border-t border-line"><td class="py-1.5">display()</td><td class="py-1.5 text-right font-mono">O(n)</td></tr>
                    </tbody>
                </table>

                <p class="text-[11px] text-muted">* amortized, dengan kompaksi otomatis saat antrean kosong.</p>
            </div>
        </section>
    </div>
</div>
