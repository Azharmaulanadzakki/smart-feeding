<div>
    <x-page-header title="Peternakan" subtitle="Kelola data peternakan beserta kolam dan perangkatnya.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[['label' => 'Peternakan']]" />
        </x-slot:breadcrumb>

        <x-slot:actions>
            @if ($canManage)
                <a href="{{ route('farms.create') }}" wire:navigate class="btn-primary">
                    <x-icon name="plus" :size="16" />
                    Tambah Peternakan
                </a>
            @endif
        </x-slot:actions>
    </x-page-header>

    <section class="card">
        <div class="card-header flex-wrap gap-3">
            <div class="relative w-full max-w-sm">
                <x-icon name="search" :size="16" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-muted" />

                <input
                    type="search"
                    wire:model.live.debounce.400ms="search"
                    class="input pl-9"
                    placeholder="Cari nama, kode, atau kota…"
                    aria-label="Cari peternakan"
                >

                <span wire:loading wire:target="search" class="absolute right-3 top-1/2 -translate-y-1/2">
                    <x-icon name="loader-circle" :size="14" class="animate-spin text-muted" />
                </span>
            </div>

            <p class="text-xs text-muted">
                {{ number_format($farms->total(), 0, ',', '.') }} peternakan
            </p>
        </div>

        @if ($farms->isEmpty())
            <x-empty-state
                icon="warehouse"
                :title="$search !== '' ? 'Tidak ada peternakan yang cocok' : 'Belum ada peternakan'"
                :description="$search !== '' ? 'Coba kata kunci lain atau kosongkan pencarian.' : 'Tambahkan peternakan pertama untuk mulai mengelola kolam.'"
            >
                @if ($canManage && $search === '')
                    <x-slot:action>
                        <a href="{{ route('farms.create') }}" wire:navigate class="btn-primary btn-sm">
                            <x-icon name="plus" :size="14" />
                            Tambah Peternakan
                        </a>
                    </x-slot:action>
                @endif
            </x-empty-state>
        @else
            <div class="table-wrap thin-scroll">
                <table class="table">
                    <thead>
                        <tr>
                            <th>
                                <button type="button" wire:click="sortBy('name')" class="flex items-center gap-1 hover:text-ink">
                                    Nama
                                    <x-icon name="chevron-down" :size="12" class="transition-transform {{ $sortField === 'name' && $sortDirection === 'asc' ? 'rotate-180' : '' }} {{ $sortField !== 'name' ? 'opacity-30' : '' }}" />
                                </button>
                            </th>
                            <th>Kode</th>
                            <th>Pemilik</th>
                            <th>Kota</th>
                            <th class="text-center">Kolam</th>
                            <th class="text-center">Perangkat</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($farms as $farm)
                            <tr wire:key="farm-{{ $farm->id }}">
                                <td>
                                    <a href="{{ route('farms.show', $farm) }}" wire:navigate class="font-medium text-navy hover:text-primary">
                                        {{ $farm->name }}
                                    </a>
                                    <p class="mt-0.5 text-xs text-muted">{{ $farm->province ?: 'Lokasi belum diisi' }}</p>
                                </td>
                                <td class="whitespace-nowrap font-mono text-xs text-muted">{{ $farm->code }}</td>
                                <td class="text-ink">{{ $farm->owner?->name ?? '-' }}</td>
                                <td class="text-muted">{{ $farm->city ?: '-' }}</td>
                                <td class="text-center">{{ $farm->ponds_count }}</td>
                                <td class="text-center">{{ $farm->devices_count }}</td>
                                <td>
                                    <div class="flex items-center justify-end gap-1">
                                        <a href="{{ route('farms.show', $farm) }}" wire:navigate class="btn-ghost btn-sm" title="Detail">
                                            <x-icon name="eye" :size="15" />
                                        </a>

                                        @can('update', $farm)
                                            <a href="{{ route('farms.edit', $farm) }}" wire:navigate class="btn-ghost btn-sm" title="Ubah">
                                                <x-icon name="pencil" :size="15" />
                                            </a>
                                        @endcan

                                        @can('delete', $farm)
                                            <button type="button" wire:click="confirmDelete({{ $farm->id }})" class="btn-ghost btn-sm text-danger hover:bg-danger/10 hover:text-danger" title="Hapus">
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
                {{ $farms->links() }}
            </div>
        @endif
    </section>

    <x-modal name="showDeleteModal" title="Hapus Peternakan">
        <p class="text-sm text-ink">
            Hapus peternakan <span class="font-semibold">{{ $deletingName }}</span>?
        </p>
        <p class="mt-2 text-xs text-muted">
            Data akan diarsipkan (soft delete). Riwayat pemberian pakan tetap tersimpan untuk kebutuhan audit.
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
