<div>
    <x-page-header title="Riwayat Pemberian Pakan" subtitle="Telusuri transaksi pakan berdasarkan tanggal, kolam, dan status.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[['label' => 'Riwayat Pakan']]" />
        </x-slot:breadcrumb>

        <x-slot:actions>
            <a href="{{ route('reports.export', ['from' => $from, 'to' => $to]) }}" class="btn-secondary">
                <x-icon name="download" :size="16" />
                Ekspor CSV
            </a>
        </x-slot:actions>
    </x-page-header>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <x-stat-card label="Transaksi (filter)" :value="number_format($totalFeeds, 0, ',', '.')" icon="history" />
        <x-stat-card label="Total Pakan" :value="number_format($totalGrams, 0, ',', '.').' g'" icon="droplets" tone="success" />
        <x-stat-card label="Rata-rata / Transaksi" :value="($totalFeeds > 0 ? number_format($totalGrams / $totalFeeds, 0, ',', '.') : '0').' g'" icon="gauge" tone="info" />
    </div>

    <section class="card mt-4">
        <div class="card-header flex-wrap items-end gap-3">
            <div class="relative w-full max-w-xs">
                <x-icon name="search" :size="16" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-muted" />
                <input type="search" wire:model.live.debounce.400ms="search" class="input pl-9" placeholder="Cari kolam, perangkat, catatan…" aria-label="Cari riwayat">
            </div>

            <div class="flex flex-wrap items-end gap-2">
                <div>
                    <label for="from" class="label">Dari</label>
                    <input id="from" type="date" wire:model.live="from" class="input w-auto">
                </div>

                <div>
                    <label for="to" class="label">Sampai</label>
                    <input id="to" type="date" wire:model.live="to" class="input w-auto">
                </div>

                <div>
                    <label for="pond" class="label">Kolam</label>
                    <select id="pond" wire:model.live="pond" class="select w-auto min-w-[9rem]">
                        <option value="">Semua</option>
                        @foreach ($ponds as $pondOption)
                            <option value="{{ $pondOption->id }}">{{ $pondOption->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="status" class="label">Status</label>
                    <select id="status" wire:model.live="status" class="select w-auto min-w-[7rem]">
                        <option value="">Semua</option>
                        @foreach ($statuses as $statusOption)
                            <option value="{{ $statusOption->value }}">{{ $statusOption->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <button type="button" wire:click="resetFilters" class="btn-ghost btn-sm">
                    <x-icon name="refresh-cw" :size="14" />
                    Reset
                </button>
            </div>
        </div>

        @if ($logs->isEmpty())
            <x-empty-state
                icon="history"
                title="Tidak ada riwayat pada filter ini"
                description="Ubah rentang tanggal atau jalankan simulasi pakan terlebih dahulu."
            />
        @else
            <div class="table-wrap thin-scroll">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>Kolam</th>
                            <th>Peternakan</th>
                            <th>Perangkat</th>
                            <th>Sumber</th>
                            <th class="text-right">Takaran</th>
                            <th>Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($logs as $log)
                            <tr wire:key="log-{{ $log->id }}">
                                <td class="whitespace-nowrap text-muted">{{ $log->fed_at->format('d/m/Y H:i') }}</td>
                                <td class="font-medium text-navy">{{ $log->pond?->name ?? '-' }}</td>
                                <td class="text-muted">{{ $log->pond?->farm?->name ?? '-' }}</td>
                                <td class="font-mono text-xs text-muted">{{ $log->device?->device_code ?? '-' }}</td>
                                <td class="text-muted">{{ $log->source->label() }}</td>
                                <td class="text-right font-medium">{{ number_format((float) $log->amount_grams, 0, ',', '.') }} g</td>
                                <td><x-badge :tone="$log->status->tone()">{{ $log->status->label() }}</x-badge></td>
                                <td class="text-right">
                                    <a href="{{ route('history.show', $log) }}" wire:navigate class="btn-ghost btn-sm" title="Detail">
                                        <x-icon name="arrow-right" :size="15" />
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="border-t border-line px-4 py-3">
                {{ $logs->links() }}
            </div>
        @endif
    </section>
</div>
