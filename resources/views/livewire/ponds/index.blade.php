<div>
    <x-page-header title="Kolam" subtitle="Kelola kolam, populasi, dan kapasitas budidaya.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[['label' => 'Kolam']]" />
        </x-slot:breadcrumb>

        <x-slot:actions>
            @if ($canManage)
                <a href="{{ route('ponds.create') }}" wire:navigate class="btn-primary">
                    <x-icon name="plus" :size="16" />
                    Tambah Kolam
                </a>
            @endif
        </x-slot:actions>
    </x-page-header>

    <section class="card">
        <div class="card-header flex-wrap gap-3">
            <div class="relative w-full max-w-xs">
                <x-icon name="search" :size="16" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-muted" />
                <input type="search" wire:model.live.debounce.400ms="search" class="input pl-9" placeholder="Cari nama atau kode kolam…" aria-label="Cari kolam">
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

        @if ($ponds->isEmpty())
            <x-empty-state
                icon="waves"
                :title="$hasFilter ? 'Tidak ada kolam yang cocok' : 'Belum ada kolam'"
                :description="$hasFilter ? 'Sesuaikan kata kunci atau filter yang digunakan.' : 'Tambahkan kolam pada peternakan Anda untuk mulai mengelola pakan.'"
            />
        @else
            <div class="table-wrap thin-scroll">
                <table class="table">
                    <thead>
                        <tr>
                            <th>
                                <button type="button" wire:click="sortBy('name')" class="flex items-center gap-1 hover:text-ink">
                                    Kolam
                                    <x-icon name="chevron-down" :size="12" class="transition-transform {{ $sortField === 'name' && $sortDirection === 'asc' ? 'rotate-180' : '' }} {{ $sortField !== 'name' ? 'opacity-30' : '' }}" />
                                </button>
                            </th>
                            <th>Peternakan</th>
                            <th>Area</th>
                            <th class="text-right">Populasi</th>
                            <th class="text-right">Kapasitas</th>
                            <th class="text-center">Perangkat</th>
                            <th>Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($ponds as $pond)
                            <tr wire:key="pond-{{ $pond->id }}">
                                <td>
                                    <a href="{{ route('ponds.show', $pond) }}" wire:navigate class="font-medium text-navy hover:text-primary">
                                        {{ $pond->name }}
                                    </a>
                                    <p class="mt-0.5 font-mono text-xs text-muted">{{ $pond->code }}</p>
                                </td>
                                <td class="text-ink">{{ $pond->farm?->name ?? '-' }}</td>
                                <td class="text-muted">{{ $pond->area?->name ?? '—' }}</td>
                                <td class="text-right">{{ number_format($pond->fish_count, 0, ',', '.') }}</td>
                                <td class="text-right text-muted">{{ number_format($pond->capacity, 0, ',', '.') }}</td>
                                <td class="text-center">{{ $pond->devices_count }}</td>
                                <td><x-badge :tone="$pond->status->tone()">{{ $pond->status->label() }}</x-badge></td>
                                <td>
                                    <div class="flex items-center justify-end gap-1">
                                        <a href="{{ route('ponds.show', $pond) }}" wire:navigate class="btn-ghost btn-sm" title="Detail">
                                            <x-icon name="eye" :size="15" />
                                        </a>

                                        @can('update', $pond)
                                            <a href="{{ route('ponds.edit', $pond) }}" wire:navigate class="btn-ghost btn-sm" title="Ubah">
                                                <x-icon name="pencil" :size="15" />
                                            </a>
                                        @endcan

                                        @can('delete', $pond)
                                            <button type="button" wire:click="confirmDelete({{ $pond->id }})" class="btn-ghost btn-sm text-danger hover:bg-danger/10 hover:text-danger" title="Hapus">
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
                {{ $ponds->links() }}
            </div>
        @endif
    </section>

    <x-modal name="showDeleteModal" title="Hapus Kolam">
        <p class="text-sm text-ink">Hapus kolam <span class="font-semibold">{{ $deletingName }}</span>?</p>
        <p class="mt-2 text-xs text-muted">
            Perangkat dan jadwal yang terkait tidak lagi tampil, namun riwayat pemberian pakan tetap tersimpan.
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
