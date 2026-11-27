<div>
    <x-page-header title="Log Aktivitas" subtitle="Jejak audit tindakan pengguna pada sistem.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[['label' => 'Log Aktivitas']]" />
        </x-slot:breadcrumb>
    </x-page-header>

    <section class="card">
        <div class="card-header flex-wrap gap-3">
            <div class="relative w-full max-w-xs">
                <x-icon name="search" :size="16" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-muted" />
                <input type="search" wire:model.live.debounce.400ms="search" class="input pl-9" placeholder="Cari deskripsi atau pengguna…" aria-label="Cari aktivitas">
            </div>

            <select wire:model.live="action" class="select w-auto min-w-[11rem]" aria-label="Filter aksi">
                <option value="">Semua aksi</option>
                @foreach ($actions as $actionOption)
                    <option value="{{ $actionOption }}">{{ $actionOption }}</option>
                @endforeach
            </select>
        </div>

        @if ($logs->isEmpty())
            <x-empty-state icon="activity" title="Belum ada aktivitas tercatat" />
        @else
            <div class="table-wrap thin-scroll">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>Pengguna</th>
                            <th>Aksi</th>
                            <th>Deskripsi</th>
                            <th>IP</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($logs as $log)
                            <tr wire:key="activity-{{ $log->id }}">
                                <td class="whitespace-nowrap text-muted">{{ $log->created_at?->format('d/m/Y H:i:s') }}</td>
                                <td>
                                    <p class="font-medium text-navy">{{ $log->user?->name ?? 'Sistem' }}</p>
                                    <p class="text-xs text-muted">{{ $log->user?->role?->label() ?? '—' }}</p>
                                </td>
                                <td><x-badge tone="neutral" class="font-mono">{{ $log->action }}</x-badge></td>
                                <td class="max-w-md text-ink">{{ $log->description }}</td>
                                <td class="whitespace-nowrap font-mono text-xs text-muted">{{ $log->ip_address ?? '—' }}</td>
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
