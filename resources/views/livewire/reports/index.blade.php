<div>
    <x-page-header title="Laporan Konsumsi Pakan" subtitle="Analisis konsumsi pakan berdasarkan periode dan kolam.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[['label' => 'Laporan']]" />
        </x-slot:breadcrumb>

        <x-slot:actions>
            <a href="{{ route('reports.export', ['from' => $from, 'to' => $to]) }}" class="btn-secondary">
                <x-icon name="download" :size="16" />
                Ekspor CSV
            </a>
        </x-slot:actions>
    </x-page-header>

    <section class="card mb-4">
        <div class="card-body flex flex-wrap items-end gap-3">
            <div>
                <label for="from" class="label">Dari Tanggal</label>
                <input id="from" type="date" wire:model.live="from" class="input w-auto">
                @error('from') <p class="error-text">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="to" class="label">Sampai Tanggal</label>
                <input id="to" type="date" wire:model.live="to" class="input w-auto">
                @error('to') <p class="error-text">{{ $message }}</p> @enderror
            </div>

            <div class="flex items-center gap-1.5">
                @foreach ([7 => '7 hari', 30 => '30 hari', 90 => '90 hari'] as $days => $label)
                    <button type="button" wire:click="setRange({{ $days }})" class="btn-secondary btn-sm">
                        {{ $label }}
                    </button>
                @endforeach
            </div>

            <p class="ml-auto text-xs text-muted">{{ $rangeDays }} hari dianalisis</p>
        </div>
    </section>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat-card label="Total Konsumsi" :value="number_format($summary['total_grams'], 0, ',', '.').' g'" icon="droplets" />
        <x-stat-card label="Total Transaksi" :value="number_format($summary['total_feeds'], 0, ',', '.')" icon="history" tone="info" />
        <x-stat-card label="Tingkat Keberhasilan" :value="$summary['success_rate'].'%'" icon="circle-check" tone="success" />
        <x-stat-card label="Rata-rata Harian" :value="number_format($summary['avg_per_day'], 0, ',', '.').' g'" icon="trending-up" tone="neutral" />
    </div>

    <section class="card mt-4">
        <div class="card-header">
            <div>
                <h2 class="text-sm font-semibold text-navy">Tren Konsumsi Harian</h2>
                <p class="mt-0.5 text-xs text-muted">Total pakan berhasil diberikan per hari (gram)</p>
            </div>
        </div>

        <div class="card-body">
            <div class="h-72">
                <canvas data-chart="daily" aria-label="Grafik konsumsi pakan harian" role="img"></canvas>
            </div>
        </div>
    </section>

    <section class="card mt-4">
        <div class="card-header">
            <div>
                <h2 class="text-sm font-semibold text-navy">Statistik per Kolam</h2>
                <p class="mt-0.5 text-xs text-muted">Sepuluh kolam dengan konsumsi tertinggi pada periode ini</p>
            </div>
        </div>

        @if ($ponds === [])
            <x-empty-state
                icon="waves"
                title="Belum ada data konsumsi"
                description="Jalankan simulasi pakan atau ubah rentang tanggal laporan."
            />
        @else
            <div class="table-wrap thin-scroll">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Kolam</th>
                            <th>Peternakan</th>
                            <th class="text-right">Transaksi</th>
                            <th class="text-right">Total Pakan</th>
                            <th class="text-right">Rata-rata</th>
                            <th class="w-40">Proporsi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php $maxTotal = max(array_column($ponds, 'total')) ?: 1; @endphp

                        @foreach ($ponds as $pond)
                            <tr wire:key="report-{{ $loop->index }}">
                                <td class="font-medium text-navy">{{ $pond['pond'] }}</td>
                                <td class="text-muted">{{ $pond['farm'] }}</td>
                                <td class="text-right">{{ number_format($pond['feeds'], 0, ',', '.') }}</td>
                                <td class="text-right font-medium">{{ number_format($pond['total'], 0, ',', '.') }} g</td>
                                <td class="text-right text-muted">
                                    {{ number_format($pond['feeds'] > 0 ? $pond['total'] / $pond['feeds'] : 0, 0, ',', '.') }} g
                                </td>
                                <td>
                                    <div class="h-1.5 w-full overflow-hidden rounded-full bg-canvas">
                                        <div class="h-full rounded-full bg-primary" style="width: {{ round(($pond['total'] / $maxTotal) * 100) }}%"></div>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <script type="application/json" id="chart-data-daily">
        {!! json_encode([
            'type' => 'line',
            'labels' => $daily['labels'],
            'values' => $daily['totals'],
            'label' => 'Konsumsi pakan (gram)',
        ], JSON_THROW_ON_ERROR) !!}
    </script>
</div>
