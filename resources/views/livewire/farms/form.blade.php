@php
    $isEdit = $farm !== null;
@endphp

<div>
    <x-page-header
        :title="$isEdit ? 'Ubah Peternakan' : 'Tambah Peternakan'"
        :subtitle="$isEdit ? 'Perbarui informasi peternakan.' : 'Daftarkan peternakan baru beserta lokasinya.'"
    >
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Peternakan', 'url' => route('farms.index')],
                ['label' => $isEdit ? 'Ubah' : 'Tambah'],
            ]" />
        </x-slot:breadcrumb>
    </x-page-header>

    <form wire:submit="save" class="grid grid-cols-1 gap-4 xl:grid-cols-3">
        <div class="space-y-4 xl:col-span-2">
            <section class="card">
                <div class="card-header">
                    <h2 class="text-sm font-semibold text-navy">Informasi Utama</h2>

                    @if ($isEdit)
                        <span class="font-mono text-xs text-muted">{{ $farm->code }}</span>
                    @endif
                </div>

                <div class="card-body grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label for="name" class="label">Nama Peternakan</label>
                        <input id="name" type="text" wire:model="name" class="input" placeholder="Contoh: Peternakan Lele Sumber Rejeki">
                        @error('name') <p class="error-text">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="owner_id" class="label">Pemilik</label>

                        @if (auth()->user()->isAdmin())
                            <select id="owner_id" wire:model="owner_id" class="select">
                                <option value="">Pilih peternak</option>
                                @foreach ($owners as $owner)
                                    <option value="{{ $owner->id }}">{{ $owner->name }}</option>
                                @endforeach
                            </select>
                        @else
                            <input id="owner_id" type="text" class="input" value="{{ auth()->user()->name }}" disabled>
                        @endif

                        @error('owner_id') <p class="error-text">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="province" class="label">Provinsi</label>
                        <input id="province" type="text" wire:model="province" class="input" placeholder="Jawa Timur">
                        @error('province') <p class="error-text">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="city" class="label">Kabupaten / Kota</label>
                        <input id="city" type="text" wire:model="city" class="input" placeholder="Sidoarjo">
                        @error('city') <p class="error-text">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="district" class="label">Kecamatan</label>
                        <input id="district" type="text" wire:model="district" class="input">
                        @error('district') <p class="error-text">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="village" class="label">Desa / Kelurahan</label>
                        <input id="village" type="text" wire:model="village" class="input">
                        @error('village') <p class="error-text">{{ $message }}</p> @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label for="address" class="label">Alamat Lengkap</label>
                        <textarea id="address" wire:model="address" class="textarea" rows="2"></textarea>
                        @error('address') <p class="error-text">{{ $message }}</p> @enderror
                    </div>
                </div>
            </section>

            <section class="card">
                <div class="card-header">
                    <h2 class="text-sm font-semibold text-navy">Catatan</h2>
                </div>

                <div class="card-body">
                    <label for="description" class="label">Deskripsi <span class="normal-case text-muted/70">(opsional)</span></label>
                    <textarea id="description" wire:model="description" class="textarea" rows="4" placeholder="Informasi tambahan mengenai peternakan"></textarea>
                    @error('description') <p class="error-text">{{ $message }}</p> @enderror
                </div>
            </section>
        </div>

        <div class="space-y-4">
            <section class="card">
                <div class="card-header">
                    <h2 class="text-sm font-semibold text-navy">Koordinat</h2>
                    <x-icon name="map-pin" :size="16" class="text-muted" />
                </div>

                <div class="card-body space-y-4">
                    <div>
                        <label for="latitude" class="label">Latitude</label>
                        <input id="latitude" type="text" wire:model="latitude" class="input" placeholder="-7.4478">
                        @error('latitude') <p class="error-text">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="longitude" class="label">Longitude</label>
                        <input id="longitude" type="text" wire:model="longitude" class="input" placeholder="112.7183">
                        @error('longitude') <p class="error-text">{{ $message }}</p> @enderror
                    </div>

                    <p class="text-xs text-muted">
                        Koordinat dipakai untuk pemetaan jalur distribusi pakan pada Data Structure Lab (Graph).
                    </p>
                </div>
            </section>

            <div class="flex items-center gap-2">
                <button type="submit" class="btn-primary flex-1" wire:loading.attr="disabled" wire:target="save">
                    <x-icon name="loader-circle" :size="16" class="animate-spin" wire:loading wire:target="save" />
                    <span wire:loading.remove wire:target="save">{{ $isEdit ? 'Simpan Perubahan' : 'Simpan Peternakan' }}</span>
                    <span wire:loading wire:target="save">Menyimpan…</span>
                </button>

                <a href="{{ route('farms.index') }}" wire:navigate class="btn-secondary">Batal</a>
            </div>
        </div>
    </form>
</div>
