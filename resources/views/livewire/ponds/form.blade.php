@php
    $isEdit = $pond !== null;
@endphp

<div>
    <x-page-header
        :title="$isEdit ? 'Ubah Kolam' : 'Tambah Kolam'"
        :subtitle="$isEdit ? 'Perbarui data kolam dan kapasitas budidaya.' : 'Daftarkan kolam baru pada peternakan Anda.'"
    >
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Kolam', 'url' => route('ponds.index')],
                ['label' => $isEdit ? 'Ubah' : 'Tambah'],
            ]" />
        </x-slot:breadcrumb>
    </x-page-header>

    <form wire:submit="save" class="grid grid-cols-1 gap-4 xl:grid-cols-3">
        <div class="space-y-4 xl:col-span-2">
            <section class="card">
                <div class="card-header">
                    <h2 class="text-sm font-semibold text-navy">Informasi Kolam</h2>
                    @if ($isEdit)
                        <span class="font-mono text-xs text-muted">{{ $pond->code }}</span>
                    @endif
                </div>

                <div class="card-body grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="farm_id" class="label">Peternakan</label>
                        <select id="farm_id" wire:model.live="farm_id" class="select">
                            @foreach ($farms as $farmOption)
                                <option value="{{ $farmOption->id }}">{{ $farmOption->name }}</option>
                            @endforeach
                        </select>
                        @error('farm_id') <p class="error-text">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="farm_area_id" class="label">Area <span class="normal-case text-muted/70">(opsional)</span></label>
                        <select id="farm_area_id" wire:model="farm_area_id" class="select">
                            <option value="">Tanpa area</option>
                            @foreach ($areas as $area)
                                <option value="{{ $area->id }}">{{ $area->name }}</option>
                            @endforeach
                        </select>
                        @error('farm_area_id') <p class="error-text">{{ $message }}</p> @enderror

                        <div class="mt-2 flex items-center gap-2">
                            <input type="text" wire:model="newAreaName" class="input" placeholder="Nama area baru">
                            <button type="button" wire:click="addArea" class="btn-secondary btn-sm shrink-0" wire:loading.attr="disabled" wire:target="addArea">
                                <x-icon name="plus" :size="14" />
                                Tambah
                            </button>
                        </div>
                        @error('newAreaName') <p class="error-text">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="name" class="label">Nama Kolam</label>
                        <input id="name" type="text" wire:model="name" class="input" placeholder="Contoh: Kolam A1">
                        @error('name') <p class="error-text">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="code" class="label">Kode Kolam <span class="normal-case text-muted/70">(opsional)</span></label>
                        <input id="code" type="text" wire:model="code" class="input" placeholder="Otomatis bila dikosongkan">
                        @error('code') <p class="error-text">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="fish_count" class="label">Jumlah Ikan (ekor)</label>
                        <input id="fish_count" type="number" min="0" wire:model="fish_count" class="input">
                        @error('fish_count') <p class="error-text">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="capacity" class="label">Kapasitas Kolam (ekor)</label>
                        <input id="capacity" type="number" min="0" wire:model="capacity" class="input">
                        @error('capacity') <p class="error-text">{{ $message }}</p> @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label for="location_note" class="label">Keterangan Lokasi</label>
                        <input id="location_note" type="text" wire:model="location_note" class="input" placeholder="Contoh: Sisi utara, dekat gudang pakan">
                        @error('location_note') <p class="error-text">{{ $message }}</p> @enderror
                    </div>
                </div>
            </section>
        </div>

        <div class="space-y-4">
            <section class="card">
                <div class="card-header">
                    <h2 class="text-sm font-semibold text-navy">Status Kolam</h2>
                </div>

                <div class="card-body space-y-2">
                    @foreach ($statuses as $statusOption)
                        <label class="flex cursor-pointer items-start gap-2.5 rounded-lg border border-line px-3 py-2.5 text-sm transition-colors hover:bg-canvas has-[:checked]:border-primary has-[:checked]:bg-primary-soft/40">
                            <input type="radio" wire:model="status" value="{{ $statusOption->value }}" class="mt-0.5 h-4 w-4 border-line text-primary focus:ring-primary/20">
                            <span>
                                <span class="block font-medium text-navy">{{ $statusOption->label() }}</span>
                                <span class="block text-xs text-muted">
                                    {{ match ($statusOption) {
                                        \App\Enums\PondStatus::Active => 'Kolam beroperasi dan menerima jadwal pakan.',
                                        \App\Enums\PondStatus::Inactive => 'Kolam tidak dijalankan sementara.',
                                        \App\Enums\PondStatus::Maintenance => 'Kolam dalam perawatan, jadwal otomatis dilewati.',
                                    } }}
                                </span>
                            </span>
                        </label>
                    @endforeach

                    @error('status') <p class="error-text">{{ $message }}</p> @enderror
                </div>
            </section>

            <div class="flex items-center gap-2">
                <button type="submit" class="btn-primary flex-1" wire:loading.attr="disabled" wire:target="save">
                    <x-icon name="loader-circle" :size="16" class="animate-spin" wire:loading wire:target="save" />
                    <span wire:loading.remove wire:target="save">{{ $isEdit ? 'Simpan Perubahan' : 'Simpan Kolam' }}</span>
                    <span wire:loading wire:target="save">Menyimpan…</span>
                </button>

                <a href="{{ route('ponds.index') }}" wire:navigate class="btn-secondary">Batal</a>
            </div>
        </div>
    </form>
</div>
