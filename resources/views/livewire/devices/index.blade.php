<div>
    <x-page-header title="Perangkat" subtitle="Kelola perangkat pemberi pakan dan penugasan teknisi.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[['label' => 'Perangkat']]" />
        </x-slot:breadcrumb>

        <x-slot:actions>
            @if ($canManage)
                <a href="{{ route('devices.create') }}" wire:navigate class="btn-primary">
                    <x-icon name="plus" :size="16" />
                    Tambah Perangkat
                </a>
            @endif
        </x-slot:actions>
    </x-page-header>

    <section class="card">
        <div class="card-header flex-wrap gap-3">
            <div class="relative w-full max-w-xs">
                <x-icon name="search" :size="16" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-muted" />
                <input type="search" wire:model.live.debounce.400ms="search" class="input pl-9" placeholder="Cari kode atau nama perangkat…" aria-label="Cari perangkat">
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <select wire:model.live="farm" class="select w-auto min-w-[10rem]" aria-label="Filter peternakan">
                    <option value="">Semua peternakan</option>
                    @foreach ($farms as $farmOption)
                        <option value="{{ $farmOption->id }}">{{ $farmOption->name }}</option>
                    @endforeach
                </select>

                <select wire:model.live="status" class="select w-auto min-w-[8rem]" aria-label="Filter status">
                    <option value="">Semua status</option>
                    @foreach ($statuses as $statusOption)
                        <option value="{{ $statusOption->value }}">{{ $statusOption->label() }}</option>
                    @endforeach
                </select>

                @if ($hasFilter)
                    <button type="button" wire:click="resetFilters" class="btn-ghost btn-sm">
                        <x-icon name="x" :size="14" />
                        Reset
                    </button>
                @endif

                <span wire:loading wire:target="search,farm,status" class="text-muted">
                    <x-icon name="loader-circle" :size="14" class="animate-spin" />
                </span>
            </div>
        </div>

        @if ($devices->isEmpty())
            <x-empty-state
                icon="cpu"
                :title="$hasFilter ? 'Tidak ada perangkat yang cocok' : 'Belum ada perangkat'"
                :description="$hasFilter ? 'Sesuaikan filter pencarian Anda.' : 'Tambahkan perangkat pada kolam agar simulasi pakan dapat dijalankan.'"
            />
        @else
            <div class="table-wrap thin-scroll">
                <table class="table">
                    <thead>
                        <tr>
                            <th>
                                <button type="button" wire:click="sortBy('name')" class="flex items-center gap-1 hover:text-ink">
                                    Perangkat
                                    <x-icon name="chevron-down" :size="12" class="transition-transform {{ $sortField === 'name' && $sortDirection === 'asc' ? 'rotate-180' : '' }} {{ $sortField !== 'name' ? 'opacity-30' : '' }}" />
                                </button>
                            </th>
                            <th>Kolam</th>
                            <th>Peternakan</th>
                            <th>Teknisi</th>
                            <th>Status</th>
                            <th>Heartbeat</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($devices as $device)
                            <tr wire:key="device-{{ $device->id }}">
                                <td>
                                    <p class="font-medium text-navy">{{ $device->name }}</p>
                                    <p class="mt-0.5 font-mono text-xs text-muted">{{ $device->device_code }}</p>
                                </td>
                                <td class="text-ink">{{ $device->pond?->name ?? '-' }}</td>
                                <td class="text-muted">{{ $device->pond?->farm?->name ?? '-' }}</td>
                                <td class="text-muted">{{ $device->technician?->name ?? '—' }}</td>
                                <td>
                                    <x-badge :tone="$device->status->tone()">{{ $device->status->label() }}</x-badge>
                                </td>
                                <td class="whitespace-nowrap text-xs text-muted">
                                    {{ $device->last_seen_at?->diffForHumans() ?? 'Belum pernah' }}
                                </td>
                                <td>
                                    <div class="flex items-center justify-end gap-1">
                                        @can('update', $device)
                                            <a href="{{ route('devices.edit', $device) }}" wire:navigate class="btn-ghost btn-sm" title="Ubah">
                                                <x-icon name="pencil" :size="15" />
                                            </a>
                                        @endcan

                                        @can('delete', $device)
                                            <button type="button" wire:click="confirmDelete({{ $device->id }})" class="btn-ghost btn-sm text-danger hover:bg-danger/10 hover:text-danger" title="Hapus">
                                                <x-icon name="trash-2" :size="15" />
                                            </button>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="border-t border-line px-4 py-3">
                {{ $devices->links() }}
            </div>
        @endif
    </section>

    <x-modal name="showDeleteModal" title="Hapus Perangkat">
        <p class="text-sm text-ink">Hapus perangkat <span class="font-semibold font-mono">{{ $deletingName }}</span>?</p>
        <p class="mt-2 text-xs text-muted">
            Perintah yang belum diproses untuk perangkat ini tidak akan dieksekusi. Riwayat pakan tetap tersimpan.
        </p>

        <x-slot:footer>
            <button type="button" class="btn-secondary btn-sm" x-on:click="$wire.set('showDeleteModal', false)">Batal</button>
            <button type="button" class="btn-danger btn-sm" wire:click="delete" wire:loading.attr="disabled" wire:target="delete">
                <x-icon name="loader-circle" :size="14" class="animate-spin" wire:loading wire:target="delete" />
                Hapus
            </button>
        </x-slot:footer>
    </x-modal>
</div>
