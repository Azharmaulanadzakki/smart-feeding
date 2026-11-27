<div>
    <x-page-header :title="$farm->name" :subtitle="($farm->city ? $farm->city.', ' : '').($farm->province ?: 'Lokasi belum diisi')">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Peternakan', 'url' => route('farms.index')],
                ['label' => $farm->name],
            ]" />
        </x-slot:breadcrumb>

        <x-slot:actions>
            <x-badge tone="neutral" class="font-mono">{{ $farm->code }}</x-badge>

            @can('update', $farm)
                <a href="{{ route('farms.edit', $farm) }}" wire:navigate class="btn-secondary">
                    <x-icon name="pencil" :size="16" />
                    Ubah
                </a>
            @endcan

            @can('create', [\App\Models\Pond::class, $farm])
                <a href="{{ route('ponds.create', ['farm' => $farm->id]) }}" wire:navigate class="btn-primary">
                    <x-icon name="plus" :size="16" />
                    Tambah Kolam
                </a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat-card label="Kolam" :value="$farm->ponds->count()" icon="waves" />
        <x-stat-card label="Perangkat" :value="$deviceTotal" icon="cpu" tone="info" />
        <x-stat-card label="Pakan 30 Hari" :value="number_format($gramsLast30Days, 0, ',', '.').' g'" icon="droplets" tone="success" />
        <x-stat-card label="Transaksi 30 Hari" :value="number_format($feedsLast30Days, 0, ',', '.')" icon="history" tone="neutral" />
    </div>

    <div class="mt-4 grid grid-cols-1 gap-4 xl:grid-cols-3">
        <section class="card xl:col-span-2">
            <div class="card-header">
                <div>
                    <h2 class="text-sm font-semibold text-navy">Daftar Kolam</h2>
                    <p class="mt-0.5 text-xs text-muted">Kolam yang terdaftar pada peternakan ini</p>
                </div>
            </div>

            @if ($farm->ponds->isEmpty())
                <x-empty-state
                    icon="waves"
                    title="Belum ada kolam"
                    description="Tambahkan kolam agar perangkat dan jadwal pakan dapat dikelola."
                />
            @else
                <div class="table-wrap thin-scroll">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Kolam</th>
                                <th>Area</th>
                                <th class="text-right">Populasi</th>
                                <th class="text-center">Perangkat</th>
                                <th>Status</th>
                                <th class="text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($farm->ponds as $pond)
                                <tr wire:key="pond-{{ $pond->id }}">
                                    <td>
                                        <a href="{{ route('ponds.show', $pond) }}" wire:navigate class="font-medium text-navy hover:text-primary">
                                            {{ $pond->name }}
                                        </a>
                                        <p class="mt-0.5 font-mono text-xs text-muted">{{ $pond->code }}</p>
                                    </td>
                                    <td class="text-muted">
                                        {{ $farm->areas->firstWhere('id', $pond->farm_area_id)?->name ?? '—' }}
                                    </td>
                                    <td class="text-right">{{ number_format($pond->fish_count, 0, ',', '.') }} ekor</td>
                                    <td class="text-center">{{ $pond->devices->count() }}</td>
                                    <td>
                                        <x-badge :tone="$pond->status->tone()">{{ $pond->status->label() }}</x-badge>
                                    </td>
                                    <td class="text-right">
                                        <a href="{{ route('ponds.show', $pond) }}" wire:navigate class="btn-ghost btn-sm" title="Detail kolam">
                                            <x-icon name="arrow-right" :size="15" />
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <div class="space-y-4">
            <section class="card">
                <div class="card-header">
                    <h2 class="text-sm font-semibold text-navy">Informasi</h2>
                </div>

                <div class="card-body space-y-3.5 text-sm">
                    <div>
                        <p class="stat-label">Pemilik</p>
                        <p class="mt-0.5 font-medium text-navy">{{ $farm->owner?->name ?? '-' }}</p>
                        <p class="text-xs text-muted">{{ $farm->owner?->email }}</p>
                    </div>

                    <div class="divider pt-3">
                        <p class="stat-label">Alamat</p>
                        <p class="mt-0.5 text-ink">{{ $farm->address ?: 'Belum diisi' }}</p>
                        <p class="text-xs text-muted">
                            {{ collect([$farm->village, $farm->district, $farm->city, $farm->province])->filter()->implode(', ') ?: '—' }}
                        </p>
                    </div>

                    <div class="divider pt-3">
                        <p class="stat-label">Koordinat</p>
                        <p class="mt-0.5 font-mono text-xs text-ink">
                            @if ($farm->latitude && $farm->longitude)
                                {{ $farm->latitude }}, {{ $farm->longitude }}
                            @else
                                Belum diisi
                            @endif
                        </p>
                    </div>

                    @if ($farm->description)
                        <div class="divider pt-3">
                            <p class="stat-label">Catatan</p>
                            <p class="mt-0.5 text-xs leading-relaxed text-muted">{{ $farm->description }}</p>
                        </div>
                    @endif
                </div>
            </section>

            @if ($farm->areas->isNotEmpty())
                <section class="card">
                    <div class="card-header">
                        <h2 class="text-sm font-semibold text-navy">Area</h2>
                        <span class="text-xs text-muted">{{ $farm->areas->count() }}</span>
                    </div>

                    <div class="card-body space-y-2">
                        @foreach ($farm->areas as $area)
                            <div class="flex items-center justify-between rounded-lg bg-canvas px-3 py-2 text-sm">
                                <span class="text-ink">{{ $area->name }}</span>
                                <span class="text-xs text-muted">
                                    {{ $farm->ponds->where('farm_area_id', $area->id)->count() }} kolam
                                </span>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif
        </div>
    </div>

    <section class="card mt-4">
        <div class="card-header">
            <h2 class="text-sm font-semibold text-navy">Riwayat Pakan Terakhir</h2>
            <a href="{{ route('history.index') }}" wire:navigate class="link text-xs">Lihat semua</a>
        </div>

        @if ($logs->isEmpty())
            <x-empty-state icon="droplets" title="Belum ada riwayat pakan" />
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
                        @foreach ($logs as $log)
                            <tr wire:key="log-{{ $log->id }}">
                                <td class="whitespace-nowrap text-muted">{{ $log->fed_at->format('d/m/Y H:i') }}</td>
                                <td class="font-medium text-navy">{{ $log->pond?->name ?? '-' }}</td>
                                <td class="text-muted">{{ $log->device?->device_code ?? '-' }}</td>
                                <td class="text-right">{{ number_format((float) $log->amount_grams, 0, ',', '.') }} g</td>
                                <td><x-badge :tone="$log->status->tone()">{{ $log->status->label() }}</x-badge></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</div>
