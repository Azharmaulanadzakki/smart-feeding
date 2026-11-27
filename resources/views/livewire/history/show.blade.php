<div>
    <x-page-header title="Detail Pemberian Pakan" :subtitle="$log->fed_at->translatedFormat('l, d F Y · H:i:s')">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Riwayat Pakan', 'url' => route('history.index')],
                ['label' => 'Detail #'.$log->id],
            ]" />
        </x-slot:breadcrumb>

        <x-slot:actions>
            <x-badge :tone="$log->status->tone()">{{ $log->status->label() }}</x-badge>
        </x-slot:actions>
    </x-page-header>

    <div class="grid grid-cols-1 gap-4 xl:grid-cols-3">
        <section class="card xl:col-span-2">
            <div class="card-header">
                <h2 class="text-sm font-semibold text-navy">Informasi Transaksi</h2>
            </div>

            <div class="card-body grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2">
                <div>
                    <p class="stat-label">Kolam</p>
                    <p class="mt-0.5 font-medium text-navy">{{ $log->pond?->name ?? '-' }}</p>
                    <p class="text-xs text-muted">{{ $log->pond?->code }}</p>
                </div>

                <div>
                    <p class="stat-label">Peternakan</p>
                    <p class="mt-0.5 font-medium text-navy">{{ $log->pond?->farm?->name ?? '-' }}</p>
                    <p class="text-xs text-muted">Pemilik: {{ $log->pond?->farm?->owner?->name ?? '-' }}</p>
                </div>

                <div>
                    <p class="stat-label">Perangkat</p>
                    <p class="mt-0.5 font-mono text-sm text-navy">{{ $log->device?->device_code ?? '-' }}</p>
                    <p class="text-xs text-muted">{{ $log->device?->name }} · {{ $log->device?->model }}</p>
                </div>

                <div>
                    <p class="stat-label">Takaran</p>
                    <p class="mt-0.5 text-lg font-semibold text-navy">{{ number_format((float) $log->amount_grams, 2, ',', '.') }} g</p>
                </div>

                <div>
                    <p class="stat-label">Sumber</p>
                    <p class="mt-0.5"><x-badge :tone="$log->source->tone()">{{ $log->source->label() }}</x-badge></p>
                </div>

                <div>
                    <p class="stat-label">Dicatat Oleh</p>
                    <p class="mt-0.5 text-ink">{{ $log->recorder?->name ?? 'Sistem (otomatis)' }}</p>
                </div>

                @if ($log->schedule)
                    <div class="sm:col-span-2">
                        <p class="stat-label">Jadwal Terkait</p>
                        <p class="mt-0.5 text-ink">
                            {{ substr((string) $log->schedule->feed_time, 0, 5) }} ·
                            {{ number_format((float) $log->schedule->amount_grams, 0, ',', '.') }} g ·
                            {{ implode(', ', $log->schedule->dayLabels()) }}
                        </p>
                    </div>
                @endif

                <div class="sm:col-span-2">
                    <p class="stat-label">Catatan Simulasi</p>
                    <p class="mt-0.5 rounded-lg bg-canvas px-3 py-2.5 text-sm leading-relaxed text-ink">
                        {{ $log->notes ?: 'Tidak ada catatan.' }}
                    </p>
                </div>
            </div>
        </section>

        <section class="card">
            <div class="card-header">
                <h2 class="text-sm font-semibold text-navy">Jejak Perintah</h2>
                <x-icon name="git-branch" :size="16" class="text-muted" />
            </div>

            <div class="card-body">
                <ol class="relative space-y-4 border-l border-line pl-4">
                    <li>
                        <span class="absolute -left-[5px] mt-1 h-2.5 w-2.5 rounded-full bg-primary"></span>
                        <p class="text-xs font-medium text-navy">Perintah dibuat</p>
                        <p class="text-xs text-muted">{{ $log->command?->queued_at?->format('d/m/Y H:i:s') ?? '-' }}</p>
                    </li>

                    <li>
                        <span class="absolute -left-[5px] mt-1 h-2.5 w-2.5 rounded-full bg-warning"></span>
                        <p class="text-xs font-medium text-navy">Diproses perangkat</p>
                        <p class="text-xs text-muted">{{ $log->command?->processed_at?->format('d/m/Y H:i:s') ?? '-' }}</p>
                    </li>

                    <li>
                        <span @class([
                            'absolute -left-[5px] mt-1 h-2.5 w-2.5 rounded-full',
                            'bg-success' => $log->status === \App\Enums\FeedingStatus::Success,
                            'bg-danger' => $log->status !== \App\Enums\FeedingStatus::Success,
                        ])></span>
                        <p class="text-xs font-medium text-navy">Hasil akhir</p>
                        <p class="text-xs text-muted">{{ $log->status->label() }} · {{ $log->fed_at->format('d/m/Y H:i:s') }}</p>
                    </li>
                </ol>

                @if ($log->command)
                    <div class="mt-4 space-y-2 rounded-lg bg-canvas px-3 py-2.5 text-xs">
                        <div class="flex justify-between gap-2">
                            <span class="text-muted">ID perintah</span>
                            <span class="font-mono text-ink">#{{ $log->command->id }}</span>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span class="text-muted">Status perintah</span>
                            <span class="text-ink">{{ $log->command->status->label() }}</span>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span class="text-muted">Dedupe key</span>
                            <span class="max-w-[9rem] truncate font-mono text-[11px] text-ink" title="{{ $log->command->dedupe_key }}">
                                {{ $log->command->dedupe_key ?? '—' }}
                            </span>
                        </div>
                    </div>
                @endif
            </div>
        </section>
    </div>
</div>
