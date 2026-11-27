<div>
    <x-page-header :title="$pond->name" :subtitle="'Kolam pada '.($pond->farm?->name ?? '-')">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Kolam', 'url' => route('ponds.index')],
                ['label' => $pond->name],
            ]" />
        </x-slot:breadcrumb>

        <x-slot:actions>
            <x-badge tone="neutral" class="font-mono">{{ $pond->code }}</x-badge>
            <x-badge :tone="$pond->status->tone()">{{ $pond->status->label() }}</x-badge>

            @can('update', $pond)
                <a href="{{ route('ponds.edit', $pond) }}" wire:navigate class="btn-secondary">
                    <x-icon name="pencil" :size="16" />
                    Ubah
                </a>
            @endcan

            @if (auth()->user()->canManageOperationalData())
                <a href="{{ route('simulation.index', ['pond' => $pond->id]) }}" wire:navigate class="btn-primary">
                    <x-icon name="play" :size="16" />
                    Beri Pakan
                </a>
            @endif
        </x-slot:actions>
    </x-page-header>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat-card label="Populasi" :value="number_format($pond->fish_count, 0, ',', '.').' ekor'" icon="fish" />
        <x-stat-card
            label="Kapasitas"
            :value="number_format($pond->capacity, 0, ',', '.').' ekor'"
            icon="gauge"
            tone="info"
            :hint="$pond->occupancyPercentage() !== null ? $pond->occupancyPercentage().'% terisi' : 'Kapasitas belum diisi'"
        />
        <x-stat-card label="Pakan 30 Hari" :value="number_format($gramsLast30Days, 0, ',', '.').' g'" icon="droplets" tone="success" />
        <x-stat-card label="Transaksi" :value="number_format($feedsLast30Days, 0, ',', '.')" icon="history" tone="neutral" />
    </div>

    <div class="mt-4 grid grid-cols-1 gap-4 xl:grid-cols-3">
        <section class="card xl:col-span-2">
            <div class="card-header">
                <div>
                    <h2 class="text-sm font-semibold text-navy">Perangkat</h2>
                    <p class="mt-0.5 text-xs text-muted">Perangkat pemberi pakan pada kolam ini</p>
                </div>

                @if (auth()->user()->canManageOperationalData())
                    <a href="{{ route('devices.create', ['pond' => $pond->id]) }}" wire:navigate class="btn-secondary btn-sm">
                        <x-icon name="plus" :size="14" />
                        Tambah
                    </a>
                @endif
            </div>

            @if ($pond->devices->isEmpty())
                <x-empty-state
                    icon="cpu"
                    title="Belum ada perangkat"
                    description="Kolam tanpa perangkat tidak dapat menerima perintah pakan."
                />
            @else
                <div class="table-wrap thin-scroll">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Nama</th>
                                <th>Status</th>
                                <th>Heartbeat</th>
                                <th class="text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($pond->devices as $device)
                                <tr wire:key="device-{{ $device->id }}">
                                    <td class="font-mono text-xs text-navy">{{ $device->device_code }}</td>
                                    <td>{{ $device->name }}</td>
                                    <td><x-badge :tone="$device->status->tone()">{{ $device->status->label() }}</x-badge></td>
                                    <td class="whitespace-nowrap text-xs text-muted">
                                        {{ $device->last_seen_at?->diffForHumans() ?? 'Belum pernah' }}
                                    </td>
                                    <td class="text-right">
                                        @can('update', $device)
                                            <a href="{{ route('devices.edit', $device) }}" wire:navigate class="btn-ghost btn-sm" title="Ubah">
                                                <x-icon name="pencil" :size="15" />
                                            </a>
                                        @endcan
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <section class="card">
            <div class="card-header">
                <h2 class="text-sm font-semibold text-navy">Jadwal Pakan</h2>
                <span class="text-xs text-muted">{{ $pond->schedules->count() }}</span>
            </div>

            <div class="card-body space-y-2">
                @forelse ($pond->schedules as $schedule)
                    <div class="flex items-start justify-between gap-2 rounded-lg border border-line px-3 py-2">
                        <div>
                            <p class="text-sm font-medium text-navy">{{ $schedule->feed_time }}</p>
                            <p class="text-xs text-muted">
                                {{ number_format((float) $schedule->amount_grams, 0, ',', '.') }} g ·
                                {{ implode(', ', $schedule->dayLabels()) }}
                            </p>
                        </div>

                        <x-badge :tone="$schedule->is_active ? 'success' : 'neutral'">
                            {{ $schedule->is_active ? 'Aktif' : 'Nonaktif' }}
                        </x-badge>
                    </div>
                @empty
                    <p class="py-6 text-center text-xs text-muted">Belum ada jadwal pakan.</p>
                @endforelse
            </div>
        </section>
    </div>

    <section class="card mt-4">
        <div class="card-header">
            <h2 class="text-sm font-semibold text-navy">Riwayat Pemberian Pakan</h2>
            <a href="{{ route('history.index', ['pond' => $pond->id]) }}" wire:navigate class="link text-xs">Lihat semua</a>
        </div>

        @if ($logs->isEmpty())
            <x-empty-state icon="droplets" title="Belum ada riwayat pakan" />
        @else
            <div class="table-wrap thin-scroll">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>Perangkat</th>
                            <th>Sumber</th>
                            <th class="text-right">Takaran</th>
                            <th>Status</th>
                            <th>Catatan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($logs as $log)
                            <tr wire:key="log-{{ $log->id }}">
                                <td class="whitespace-nowrap text-muted">{{ $log->fed_at->format('d/m/Y H:i') }}</td>
                                <td class="font-mono text-xs">{{ $log->device?->device_code ?? '-' }}</td>
                                <td class="text-muted">{{ $log->source->label() }}</td>
                                <td class="text-right">{{ number_format((float) $log->amount_grams, 0, ',', '.') }} g</td>
                                <td><x-badge :tone="$log->status->tone()">{{ $log->status->label() }}</x-badge></td>
                                <td class="max-w-xs truncate text-xs text-muted" title="{{ $log->notes }}">{{ $log->notes }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</div>
