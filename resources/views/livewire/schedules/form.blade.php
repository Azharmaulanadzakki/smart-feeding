@php
    $isEdit = $schedule !== null;
@endphp

<div>
    <x-page-header
        :title="$isEdit ? 'Ubah Jadwal Pakan' : 'Tambah Jadwal Pakan'"
        subtitle="Tentukan waktu, takaran, dan hari pelaksanaan pemberian pakan."
    >
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Jadwal Pakan', 'url' => route('schedules.index')],
                ['label' => $isEdit ? 'Ubah' : 'Tambah'],
            ]" />
        </x-slot:breadcrumb>
    </x-page-header>

    <form wire:submit="save" class="grid grid-cols-1 gap-4 xl:grid-cols-3">
        <div class="space-y-4 xl:col-span-2">
            <section class="card">
                <div class="card-header">
                    <h2 class="text-sm font-semibold text-navy">Detail Jadwal</h2>
                </div>

                <div class="card-body grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label for="pond_id" class="label">Kolam</label>
                        <select id="pond_id" wire:model="pond_id" class="select">
                            @foreach ($ponds as $pondOption)
                                <option value="{{ $pondOption->id }}">
                                    {{ $pondOption->farm?->name }} — {{ $pondOption->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('pond_id') <p class="error-text">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="label" class="label">Label <span class="normal-case text-muted/70">(opsional)</span></label>
                        <input id="label" type="text" wire:model="label" class="input" placeholder="Contoh: Pakan pagi">
                        @error('label') <p class="error-text">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="feed_time" class="label">Jam Pemberian</label>
                        <input id="feed_time" type="time" wire:model="feed_time" class="input">
                        @error('feed_time') <p class="error-text">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="amount_grams" class="label">Takaran (gram)</label>
                        <input id="amount_grams" type="number" min="1" step="0.5" wire:model="amount_grams" class="input">
                        @error('amount_grams') <p class="error-text">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="label">Status</label>
                        <label class="flex cursor-pointer items-center gap-2.5 rounded-lg border border-line px-3 py-2.5 text-sm">
                            <input type="checkbox" wire:model="is_active" class="h-4 w-4 rounded border-line text-primary focus:ring-primary/20">
                            <span class="text-ink">Jadwal aktif</span>
                        </label>
                    </div>
                </div>
            </section>

            <section class="card">
                <div class="card-header">
                    <h2 class="text-sm font-semibold text-navy">Hari Pelaksanaan</h2>
                    <span class="text-xs text-muted">{{ count($days) }} hari dipilih</span>
                </div>

                <div class="card-body">
                    <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                        @foreach ($dayLabels as $value => $dayLabel)
                            <label @class([
                                'flex cursor-pointer items-center gap-2 rounded-lg border px-3 py-2 text-sm transition-colors',
                                'border-primary bg-primary-soft/50 text-primary' => in_array($value, $days, true),
                                'border-line text-ink hover:bg-canvas' => ! in_array($value, $days, true),
                            ])>
                                <input type="checkbox" wire:model.live="days" value="{{ $value }}" class="h-4 w-4 rounded border-line text-primary focus:ring-primary/20">
                                {{ $dayLabel }}
                            </label>
                        @endforeach
                    </div>

                    @error('days') <p class="error-text">{{ $message }}</p> @enderror
                    @error('days.*') <p class="error-text">{{ $message }}</p> @enderror
                </div>
            </section>
        </div>

        <div class="space-y-4">
            <section class="card">
                <div class="card-header">
                    <h2 class="text-sm font-semibold text-navy">Ringkasan</h2>
                    <x-icon name="calendar-clock" :size="16" class="text-muted" />
                </div>

                <div class="card-body space-y-2.5 text-sm">
                    <div class="flex items-center justify-between">
                        <span class="text-muted">Jam</span>
                        <span class="font-medium text-navy">{{ $feed_time ?: '—' }}</span>
                    </div>

                    <div class="flex items-center justify-between">
                        <span class="text-muted">Takaran</span>
                        <span class="font-medium text-navy">{{ number_format((float) $amount_grams, 0, ',', '.') }} g</span>
                    </div>

                    <div class="flex items-center justify-between">
                        <span class="text-muted">Frekuensi</span>
                        <span class="font-medium text-navy">{{ count($days) }} hari / minggu</span>
                    </div>

                    <div class="flex items-center justify-between">
                        <span class="text-muted">Estimasi / minggu</span>
                        <span class="font-medium text-navy">
                            {{ number_format((float) $amount_grams * count($days), 0, ',', '.') }} g
                        </span>
                    </div>

                    <p class="divider pt-3 text-xs leading-relaxed text-muted">
                        Jadwal yang aktif akan masuk antrean otomatis ketika jamnya tiba (dijalankan oleh
                        scheduler atau tombol simulasi otomatis).
                    </p>
                </div>
            </section>

            <div class="flex items-center gap-2">
                <button type="submit" class="btn-primary flex-1" wire:loading.attr="disabled" wire:target="save">
                    <x-icon name="loader-circle" :size="16" class="animate-spin" wire:loading wire:target="save" />
                    <span wire:loading.remove wire:target="save">{{ $isEdit ? 'Simpan Perubahan' : 'Simpan Jadwal' }}</span>
                    <span wire:loading wire:target="save">Menyimpan…</span>
                </button>

                <a href="{{ route('schedules.index') }}" wire:navigate class="btn-secondary">Batal</a>
            </div>
        </div>
    </form>
</div>
