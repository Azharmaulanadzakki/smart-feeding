@php
    $formatState = function (?array $state): string {
        if ($state === null) {
            return '—';
        }

        $days = collect($state['days'] ?? [])
            ->map(fn ($day) => \App\Models\FeedingSchedule::DAY_LABELS[(int) $day] ?? $day)
            ->implode(', ');

        return sprintf(
            '%s · %s g · %s',
            substr((string) ($state['feed_time'] ?? ''), 0, 5),
            number_format((float) ($state['amount_grams'] ?? 0), 0, ',', '.'),
            $days !== '' ? $days : 'tanpa hari'
        );
    };
@endphp

<div>
    <x-page-header title="Jadwal Pakan" subtitle="Atur waktu, takaran, dan hari pemberian pakan per kolam.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[['label' => 'Jadwal Pakan']]" />
        </x-slot:breadcrumb>

        <x-slot:actions>
            @if ($canManage)
                <a href="{{ route('schedules.create') }}" wire:navigate class="btn-primary">
                    <x-icon name="plus" :size="16" />
                    Tambah Jadwal
                </a>
            @endif
        </x-slot:actions>
    </x-page-header>

    <section class="card">
        <div class="card-header flex-wrap gap-3">
            <div class="relative w-full max-w-xs">
                <x-icon name="search" :size="16" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-muted" />
                <input type="search" wire:model.live.debounce.400ms="search" class="input pl-9" placeholder="Cari kolam atau label jadwal…" aria-label="Cari jadwal">
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <select wire:model.live="pond" class="select w-auto min-w-[10rem]" aria-label="Filter kolam">
                    <option value="">Semua kolam</option>
                    @foreach ($ponds as $pondOption)
                        <option value="{{ $pondOption->id }}">{{ $pondOption->name }}</option>
                    @endforeach
                </select>

                <select wire:model.live="active" class="select w-auto min-w-[8rem]" aria-label="Filter status">
                    <option value="">Semua status</option>
                    <option value="1">Aktif</option>
                    <option value="0">Nonaktif</option>
                </select>

                @if ($hasFilter)
                    <button type="button" wire:click="resetFilters" class="btn-ghost btn-sm">
                        <x-icon name="x" :size="14" />
                        Reset
                    </button>
                @endif

                <span wire:loading wire:target="search,pond,active" class="text-muted">
                    <x-icon name="loader-circle" :size="14" class="animate-spin" />
                </span>
            </div>
        </div>

        @if ($schedules->isEmpty())
            <x-empty-state
                icon="calendar-clock"
                :title="$hasFilter ? 'Tidak ada jadwal yang cocok' : 'Belum ada jadwal pakan'"
                :description="$hasFilter ? 'Sesuaikan filter pencarian Anda.' : 'Buat jadwal agar pemberian pakan dapat dijalankan otomatis.'"
            />
        @else
            <div class="table-wrap thin-scroll">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Kolam</th>
                            <th>Jam</th>
                            <th class="text-right">Takaran</th>
                            <th>Hari</th>
                            <th>Status</th>
                            <th class="text-center">Revisi</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($schedules as $schedule)
                            <tr wire:key="schedule-{{ $schedule->id }}">
                                <td>
                                    <p class="font-medium text-navy">{{ $schedule->pond?->name ?? '-' }}</p>
                                    <p class="mt-0.5 text-xs text-muted">
                                        {{ $schedule->pond?->farm?->name ?? '-' }}
                                        @if ($schedule->label)
                                            · {{ $schedule->label }}
                                        @endif
                                    </p>
                                </td>
                                <td class="whitespace-nowrap font-medium">{{ substr((string) $schedule->feed_time, 0, 5) }}</td>
                                <td class="text-right">{{ number_format((float) $schedule->amount_grams, 0, ',', '.') }} g</td>
                                <td class="max-w-[13rem] text-xs text-muted">{{ $schedule->daySummary() }}</td>
                                <td>
                                    @can('update', $schedule)
                                        <button
                                            type="button"
                                            wire:click="toggleActive({{ $schedule->id }})"
                                            class="inline-flex items-center gap-1.5"
                                            title="Ubah status"
                                        >
                                            <span @class([
                                                'relative h-4 w-7 rounded-full transition-colors',
                                                'bg-success' => $schedule->is_active,
                                                'bg-slate-300' => ! $schedule->is_active,
                                            ])>
                                                <span @class([
                                                    'absolute top-0.5 h-3 w-3 rounded-full bg-white transition-all',
                                                    'left-3.5' => $schedule->is_active,
                                                    'left-0.5' => ! $schedule->is_active,
                                                ])></span>
                                            </span>
                                            <span class="text-xs text-muted">{{ $schedule->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                                        </button>
                                    @else
                                        <x-badge :tone="$schedule->is_active ? 'success' : 'neutral'">
                                            {{ $schedule->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </x-badge>
                                    @endcan
                                </td>
                                <td class="text-center">
                                    <button type="button" wire:click="showHistory({{ $schedule->id }})" class="text-xs font-medium text-primary hover:underline">
                                        {{ $schedule->revisions_count }}
                                    </button>
                                </td>
                                <td>
                                    <div class="flex items-center justify-end gap-1">
                                        <button type="button" wire:click="showHistory({{ $schedule->id }})" class="btn-ghost btn-sm" title="Riwayat perubahan">
                                            <x-icon name="history" :size="15" />
                                        </button>

                                        @can('undo', $schedule)
                                            <button
                                                type="button"
                                                wire:click="undo({{ $schedule->id }})"
                                                wire:confirm="Batalkan perubahan terakhir pada jadwal ini? (LIFO)"
                                                class="btn-ghost btn-sm"
                                                title="Undo perubahan terakhir"
                                            >
                                                <x-icon name="undo-2" :size="15" />
                                            </button>
                                        @endcan

                                        @can('update', $schedule)
                                            <a href="{{ route('schedules.edit', $schedule) }}" wire:navigate class="btn-ghost btn-sm" title="Ubah">
                                                <x-icon name="pencil" :size="15" />
                                            </a>
                                        @endcan

                                        @can('delete', $schedule)
                                            <button type="button" wire:click="confirmDelete({{ $schedule->id }})" class="btn-ghost btn-sm text-danger hover:bg-danger/10 hover:text-danger" title="Hapus">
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
                {{ $schedules->links() }}
            </div>
        @endif
    </section>

    {{-- Riwayat revisi --}}
    <x-modal name="showHistoryModal" title="Riwayat Perubahan Jadwal" maxWidth="max-w-2xl">
        <p class="mb-3 text-xs text-muted">
            Kolam {{ $selectedPondName }} · revisi terbaru berada di atas (prinsip Stack / LIFO).
        </p>

        @if ($revisions === [])
            <p class="py-6 text-center text-sm text-muted">Belum ada revisi untuk jadwal ini.</p>
        @else
            <div class="max-h-[26rem] space-y-2 overflow-y-auto pr-1">
                @foreach ($revisions as $revision)
                    <div class="rounded-lg border border-line px-3 py-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <x-badge :tone="$revision['tone']">{{ $revision['action'] }}</x-badge>
                            <span class="text-xs text-muted">{{ $revision['at'] }}</span>
                        </div>

                        <p class="mt-1.5 text-xs text-muted">oleh {{ $revision['user'] }}</p>

                        <div class="mt-1.5 space-y-0.5 text-xs">
                            <p class="text-muted">
                                Sebelum: <span class="text-ink">{{ $formatState($revision['before']) }}</span>
                            </p>
                            <p class="text-muted">
                                Sesudah: <span class="text-ink">{{ $formatState($revision['after']) }}</span>
                            </p>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        <x-slot:footer>
            <button type="button" class="btn-secondary btn-sm" x-on:click="$wire.set('showHistoryModal', false)">Tutup</button>

            @if ($selectedId)
                @php $selectedSchedule = \App\Models\FeedingSchedule::find($selectedId); @endphp

                @if ($selectedSchedule)
                    @can('undo', $selectedSchedule)
                        <button
                            type="button"
                            class="btn-primary btn-sm"
                            wire:click="undo({{ $selectedId }})"
                            wire:confirm="Batalkan revisi teratas?"
                        >
                            <x-icon name="undo-2" :size="14" />
                            Undo revisi terakhir
                        </button>
                    @endcan
                @endif
            @endif
        </x-slot:footer>
    </x-modal>

    <x-modal name="showDeleteModal" title="Hapus Jadwal">
        <p class="text-sm text-ink">Hapus jadwal pada kolam <span class="font-semibold">{{ $selectedPondName }}</span>?</p>
        <p class="mt-2 text-xs text-muted">Jadwal akan diarsipkan. Perubahan dapat dikembalikan melalui tombol Undo.</p>

        <x-slot:footer>
            <button type="button" class="btn-secondary btn-sm" x-on:click="$wire.set('showDeleteModal', false)">Batal</button>
            <button type="button" class="btn-danger btn-sm" wire:click="delete" wire:loading.attr="disabled" wire:target="delete">
                <x-icon name="loader-circle" :size="14" class="animate-spin" wire:loading wire:target="delete" />
                Hapus
            </button>
        </x-slot:footer>
    </x-modal>
</div>
