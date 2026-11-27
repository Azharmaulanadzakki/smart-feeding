@php
    $selectedPond = $ponds->firstWhere('id', (int) $pondId);
    $deviceReady = $selectedPond?->devices->whereNotIn('status', [\App\Enums\DeviceStatus::Maintenance])->count() ?? 0;
@endphp

<div>
    <x-page-header title="Simulasi Pemberian Pakan" subtitle="Jalankan perintah pakan melalui simulator tanpa perangkat fisik.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[['label' => 'Simulasi Pakan']]" />
        </x-slot:breadcrumb>

        <x-slot:actions>
            <button type="button" wire:click="runAutomatic" class="btn-secondary" wire:loading.attr="disabled" wire:target="runAutomatic">
                <x-icon name="refresh-cw" :size="16" class="animate-spin" wire:loading wire:target="runAutomatic" />
                Jalankan Simulasi Otomatis
            </button>
        </x-slot:actions>
    </x-page-header>

    <div class="mb-4 flex items-start gap-2.5 rounded-lg border border-primary/15 bg-primary-soft/40 px-4 py-3 text-xs leading-relaxed text-ink">
        <x-icon name="info" :size="16" class="mt-0.5 text-primary" />
        <p>
            Seluruh perintah pada halaman ini dijalankan oleh <span class="font-medium">SimulatorDevice</span>.
            Sistem tidak mengklaim bahwa pakan fisik benar-benar diberikan — status dan catatan selalu menandai hasil sebagai simulasi.
        </p>
    </div>

    <div class="grid grid-cols-1 gap-4 xl:grid-cols-3">
        {{-- Kontrol manual --}}
        <section class="card xl:col-span-2">
            <div class="card-header">
                <div>
                    <h2 class="text-sm font-semibold text-navy">Pemberian Pakan Manual</h2>
                    <p class="mt-0.5 text-xs text-muted">Perintah akan masuk antrean lalu langsung diproses</p>
                </div>
                <x-icon name="play" :size="16" class="text-muted" />
            </div>

            <form wire:submit="feed" class="card-body space-y-4">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="pondId" class="label">Kolam</label>
                        <select id="pondId" wire:model.live="pondId" class="select">
                            <option value="">Pilih kolam</option>
                            @foreach ($ponds as $pondOption)
                                <option value="{{ $pondOption->id }}">{{ $pondOption->name }}</option>
                            @endforeach
                        </select>
                        @error('pondId') <p class="error-text">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="amount" class="label">Takaran (gram)</label>
                        <input id="amount" type="number" min="1" step="0.5" wire:model="amount" class="input">
                        @error('amount') <p class="error-text">{{ $message }}</p> @enderror

                        <div class="mt-2 flex flex-wrap gap-1.5">
                            @foreach ([100, 250, 500, 1000] as $preset)
                                <button
                                    type="button"
                                    x-on:click="$wire.set('amount', '{{ $preset }}')"
                                    class="rounded-md border border-line px-2 py-1 text-xs text-muted transition-colors hover:border-primary/40 hover:text-primary"
                                >
                                    {{ $preset }} g
                                </button>
                            @endforeach
                        </div>
                    </div>
                </div>

                @if ($selectedPond)
                    <div class="rounded-lg bg-canvas px-3 py-2.5 text-xs">
                        <p class="font-medium text-navy">{{ $selectedPond->name }}</p>
                        <p class="mt-0.5 text-muted">
                            {{ $selectedPond->devices->count() }} perangkat terpasang ·
                            {{ $deviceReady }} siap menerima perintah
                        </p>
                    </div>

                    @if ($selectedPond->devices->isEmpty())
                        <div class="flex items-start gap-2 rounded-lg border border-warning/20 bg-warning/5 px-3 py-2.5 text-xs text-warning">
                            <x-icon name="triangle-alert" :size="14" class="mt-0.5" />
                            Kolam ini belum memiliki perangkat. Tambahkan perangkat terlebih dahulu.
                        </div>
                    @endif
                @endif

                @if ($lastStatus !== '')
                    <div @class([
                        'flex items-start gap-2 rounded-lg border px-3 py-2.5 text-xs',
                        'border-danger/20 bg-danger/5 text-danger' => $lastFailed,
                        'border-success/20 bg-success/5 text-success' => ! $lastFailed,
                    ])>
                        <x-icon :name="$lastFailed ? 'circle-x' : 'circle-check'" :size="14" class="mt-0.5" />
                        <span>{{ $lastStatus }}</span>
                    </div>
                @endif

                <div class="flex items-center justify-between gap-3 border-t border-line pt-4">
                    <p class="text-xs text-muted">
                        Dedupe key aktif: klik ganda dalam satu menit tidak membuat perintah baru.
                    </p>

                    <button type="submit" class="btn-primary" wire:loading.attr="disabled" wire:target="feed">
                        <x-icon name="loader-circle" :size="16" class="animate-spin" wire:loading wire:target="feed" />
                        <span wire:loading.remove wire:target="feed">Beri Pakan Sekarang</span>
                        <span wire:loading wire:target="feed">Memproses…</span>
                    </button>
                </div>
            </form>
        </section>

        {{-- Antrean --}}
        <section class="card">
            <div class="card-header">
                <div>
                    <h2 class="text-sm font-semibold text-navy">Antrean Perintah</h2>
                    <p class="mt-0.5 text-xs text-muted">Prinsip FIFO — yang masuk lebih dulu diproses lebih dulu</p>
                </div>
            </div>

            <div class="grid grid-cols-3 divide-x divide-line border-b border-line text-center">
                <div class="px-2 py-3">
                    <p class="text-lg font-semibold text-navy">{{ $queueSummary['pending'] }}</p>
                    <p class="text-[11px] text-muted">Menunggu</p>
                </div>
                <div class="px-2 py-3">
                    <p class="text-lg font-semibold text-success">{{ $queueSummary['success'] }}</p>
                    <p class="text-[11px] text-muted">Berhasil</p>
                </div>
                <div class="px-2 py-3">
                    <p class="text-lg font-semibold text-danger">{{ $queueSummary['failed'] }}</p>
                    <p class="text-[11px] text-muted">Gagal</p>
                </div>
            </div>

            <div class="card-body">
                @if ($pending->isEmpty())
                    <p class="py-6 text-center text-xs text-muted">Antrean kosong.</p>
                @else
                    <ol class="space-y-2">
                        @foreach ($pending as $index => $command)
                            <li wire:key="pending-{{ $command->id }}" class="flex items-start gap-2.5 rounded-lg border border-line px-3 py-2">
                                <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-primary-soft text-[11px] font-semibold text-primary">
                                    {{ $index + 1 }}
                                </span>

                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-xs font-medium text-navy">
                                        {{ $command->pond?->name }} · {{ number_format((float) $command->amount_grams, 0, ',', '.') }} g
                                    </p>
                                    <p class="mt-0.5 text-[11px] text-muted">
                                        {{ $command->device?->device_code }} · {{ $command->queued_at?->format('H:i:s') }}
                                    </p>
                                </div>

                                <x-badge :tone="$command->status->tone()">{{ $command->status->label() }}</x-badge>
                            </li>
                        @endforeach
                    </ol>
                @endif

                <button
                    type="button"
                    wire:click="processQueue"
                    class="btn-secondary mt-3 w-full"
                    wire:loading.attr="disabled"
                    wire:target="processQueue"
                >
                    <x-icon name="loader-circle" :size="15" class="animate-spin" wire:loading wire:target="processQueue" />
                    <span wire:loading.remove wire:target="processQueue">Proses Antrean (FIFO)</span>
                    <span wire:loading wire:target="processQueue">Memproses…</span>
                </button>
            </div>
        </section>
    </div>

    {{-- Jadwal hari ini --}}
    <section class="card mt-4">
        <div class="card-header">
            <div>
                <h2 class="text-sm font-semibold text-navy">Jadwal Hari Ini</h2>
                <p class="mt-0.5 text-xs text-muted">
                    {{ $todaySchedules->count() }} jadwal · disusun dengan struktur Linked List ({{ $linkedListSize }} node)
                </p>
            </div>

            <span class="text-xs text-muted">{{ now()->translatedFormat('l, d F Y') }}</span>
        </div>

        @if ($todaySchedules->isEmpty())
            <x-empty-state
                icon="calendar-clock"
                title="Tidak ada jadwal untuk hari ini"
                description="Tambahkan jadwal pakan agar simulasi otomatis dapat dijalankan."
            />
        @else
            <div class="table-wrap thin-scroll">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Jam</th>
                            <th>Kolam</th>
                            <th class="text-right">Takaran</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($todaySchedules as $item)
                            <tr wire:key="today-{{ $item['schedule']->id }}">
                                <td class="font-medium">{{ $item['time'] }}</td>
                                <td>
                                    <p class="text-ink">{{ $item['schedule']->pond?->name ?? '-' }}</p>
                                    @if ($item['schedule']->label)
                                        <p class="text-xs text-muted">{{ $item['schedule']->label }}</p>
                                    @endif
                                </td>
                                <td class="text-right">{{ number_format((float) $item['schedule']->amount_grams, 0, ',', '.') }} g</td>
                                <td>
                                    @if ($item['done'])
                                        <x-badge tone="success" icon="check">Sudah dijalankan</x-badge>
                                    @elseif ($item['due'])
                                        <x-badge tone="warning" icon="clock">Jatuh tempo</x-badge>
                                    @else
                                        <x-badge tone="neutral" icon="calendar-clock">Terjadwal</x-badge>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    {{-- Perintah terakhir --}}
    <section class="card mt-4">
        <div class="card-header">
            <h2 class="text-sm font-semibold text-navy">Perintah Terakhir</h2>
            <a href="{{ route('history.index') }}" wire:navigate class="link text-xs">Lihat riwayat</a>
        </div>

        @if ($recent->isEmpty())
            <x-empty-state icon="history" title="Belum ada perintah" />
        @else
            <div class="table-wrap thin-scroll">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>Kolam</th>
                            <th>Perangkat</th>
                            <th>Sumber</th>
                            <th class="text-right">Takaran</th>
                            <th>Status</th>
                            <th>Catatan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($recent as $command)
                            <tr wire:key="recent-{{ $command->id }}">
                                <td class="whitespace-nowrap text-muted">{{ $command->created_at->format('d/m H:i:s') }}</td>
                                <td class="text-ink">{{ $command->pond?->name ?? '-' }}</td>
                                <td class="font-mono text-xs text-muted">{{ $command->device?->device_code ?? '-' }}</td>
                                <td class="text-muted">{{ $command->source->label() }}</td>
                                <td class="text-right">{{ number_format((float) $command->amount_grams, 0, ',', '.') }} g</td>
                                <td><x-badge :tone="$command->status->tone()">{{ $command->status->label() }}</x-badge></td>
                                <td class="max-w-xs truncate text-xs text-muted" title="{{ $command->error_message }}">
                                    {{ $command->error_message ?? '—' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</div>
