@php
    $totalDevices = array_sum($deviceStatus);
    $totalSeries = array_sum($series['totals']);
@endphp

<div>
    <x-page-header
        :title="'Selamat datang, '.auth()->user()->name"
        subtitle="Ringkasan operasional pemberian pakan hari ini."
    >
        <x-slot:actions>
            <a href="{{ route('reports.index') }}" wire:navigate class="btn-secondary">
                <x-icon name="chart-column" :size="16" />
                Laporan
            </a>

            @if (auth()->user()->canManageOperationalData())
                <a href="{{ route('simulation.index') }}" wire:navigate class="btn-primary">
                    <x-icon name="play" :size="16" />
                    Simulasi Pakan
                </a>
            @endif
        </x-slot:actions>
    </x-page-header>

    {{-- Statistik utama --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat-card
            label="Peternakan"
            :value="number_format($summary['farms'], 0, ',', '.')"
            icon="warehouse"
            :hint="$summary['ponds'].' kolam terdaftar'"
        />

        <x-stat-card
            label="Kolam"
            :value="number_format($summary['ponds'], 0, ',', '.')"
            icon="waves"
            tone="info"
            hint="Total kolam aktif dan nonaktif"
        />

        <x-stat-card
            label="Perangkat Online"
            :value="$summary['devices_online'].' / '.$summary['devices']"
            icon="cpu"
            :tone="$summary['devices_offline'] > 0 ? 'warning' : 'success'"
            :hint="$summary['devices_maintenance'].' perangkat dalam perawatan'"
        />

        <x-stat-card
            label="Pakan Hari Ini"
            :value="number_format($summary['grams_today'], 0, ',', '.').' g'"
            icon="droplets"
            :hint="$summary['feeds_today'].' transaksi pemberian pakan'"
        />
    </div>

    {{-- Grafik & panel samping --}}
    <div class="mt-4 grid grid-cols-1 gap-4 xl:grid-cols-3">
        <section class="card xl:col-span-2">
            <div class="card-header">
                <div>
                    <h2 class="text-sm font-semibold text-navy">Konsumsi Pakan 14 Hari Terakhir</h2>
                    <p class="mt-0.5 text-xs text-muted">Total pakan berhasil diberikan per hari (gram)</p>
                </div>

                <x-badge tone="info" icon="trending-up">
                    {{ number_format($totalSeries, 0, ',', '.') }} g
                </x-badge>
            </div>

            <div class="card-body">
                <div class="h-64">
                    <canvas data-chart="consumption" aria-label="Grafik konsumsi pakan harian" role="img"></canvas>
                </div>
            </div>
        </section>

        <div class="space-y-4">
            {{-- Jadwal berikutnya --}}
            <section class="card">
                <div class="card-header">
                    <h2 class="text-sm font-semibold text-navy">Jadwal Berikutnya</h2>
                    <x-icon name="calendar-clock" :size="16" class="text-muted" />
                </div>

                <div class="card-body">
                    @if ($nextSchedule)
                        <p class="text-2xl font-semibold tracking-tight text-navy">
                            {{ $nextSchedule['next_run_at']->format('H:i') }}
                        </p>
                        <p class="mt-1 text-sm text-ink">{{ $nextSchedule['schedule']->pond?->name ?? '-' }}</p>
                        <p class="mt-0.5 text-xs text-muted">
                            {{ $nextSchedule['next_run_at']->translatedFormat('l, d F') }} ·
                            {{ number_format((float) $nextSchedule['schedule']->amount_grams, 0, ',', '.') }} gram
                        </p>
                    @else
                        <div class="py-4 text-center">
                            <p class="text-sm text-muted">Belum ada jadwal aktif.</p>

                            @if (auth()->user()->canManageOperationalData())
                                <a href="{{ route('schedules.create') }}" wire:navigate class="link mt-2 inline-block text-xs">
                                    Buat jadwal pertama
                                </a>
                            @endif
                        </div>
                    @endif
                </div>
            </section>

            {{-- Status perangkat --}}
            <section class="card">
                <div class="card-header">
                    <h2 class="text-sm font-semibold text-navy">Status Perangkat</h2>
                    <span class="text-xs text-muted">{{ $totalDevices }} unit</span>
                </div>

                <div class="card-body space-y-3">
                    @foreach ($deviceStatus as $label => $count)
                        @php
                            $tone = match ($label) {
                                'Online' => 'bg-success',
                                'Perawatan' => 'bg-warning',
                                default => 'bg-slate-300',
                            };
                            $percentage = $totalDevices > 0 ? round(($count / $totalDevices) * 100) : 0;
                        @endphp

                        <div>
                            <div class="flex items-center justify-between text-xs">
                                <span class="flex items-center gap-2 text-ink">
                                    <span class="h-2 w-2 rounded-full {{ $tone }}"></span>
                                    {{ $label }}
                                </span>
                                <span class="font-medium text-navy">{{ $count }}</span>
                            </div>

                            <div class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-canvas">
                                <div class="h-full rounded-full {{ $tone }}" style="width: {{ $percentage }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        </div>
    </div>

    {{-- Riwayat terakhir --}}
    <section class="card mt-4">
        <div class="card-header">
            <div>
                <h2 class="text-sm font-semibold text-navy">Pemberian Pakan Terakhir</h2>
                <p class="mt-0.5 text-xs text-muted">Enam transaksi terbaru dari kolam Anda</p>
            </div>

            <a href="{{ route('history.index') }}" wire:navigate class="link text-xs">Lihat semua</a>
        </div>

        @if ($recentLogs->isEmpty())
            <x-empty-state
                icon="droplets"
                title="Belum ada riwayat pemberian pakan"
                description="Jalankan simulasi pakan untuk mulai mencatat aktivitas."
            />
        @else
            <div class="table-wrap thin-scroll">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>Kolam</th>
                            <th>Perangkat</th>
                            <th class="text-right">Takaran</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($recentLogs as $log)
                            <tr>
                                <td class="whitespace-nowrap text-muted">{{ $log->fed_at->format('d/m/Y H:i') }}</td>
                                <td class="font-medium text-navy">{{ $log->pond?->name ?? '-' }}</td>
                                <td class="text-muted">{{ $log->device?->device_code ?? '-' }}</td>
                                <td class="text-right font-medium">{{ number_format((float) $log->amount_grams, 0, ',', '.') }} g</td>
                                <td>
                                    <x-badge :tone="$log->status->tone()">{{ $log->status->label() }}</x-badge>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <script type="application/json" id="chart-data-consumption">
        {!! json_encode([
            'type' => 'line',
            'labels' => $series['labels'],
            'values' => $series['totals'],
            'label' => 'Konsumsi pakan (gram)',
        ], JSON_THROW_ON_ERROR) !!}
    </script>
</div>
