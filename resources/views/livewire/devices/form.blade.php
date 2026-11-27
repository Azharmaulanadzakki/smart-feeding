@php
    $isEdit = $device !== null;
@endphp

<div>
    <x-page-header
        :title="$isEdit ? 'Ubah Perangkat' : 'Tambah Perangkat'"
        :subtitle="$isEdit ? 'Perbarui data perangkat dan status operasionalnya.' : 'Daftarkan perangkat pemberi pakan pada kolam.'"
    >
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Perangkat', 'url' => route('devices.index')],
                ['label' => $isEdit ? 'Ubah' : 'Tambah'],
            ]" />
        </x-slot:breadcrumb>
    </x-page-header>

    <form wire:submit="save" class="grid grid-cols-1 gap-4 xl:grid-cols-3">
        <div class="space-y-4 xl:col-span-2">
            <section class="card">
                <div class="card-header">
                    <h2 class="text-sm font-semibold text-navy">Informasi Perangkat</h2>
                    @if ($isEdit)
                        <span class="font-mono text-xs text-muted">{{ $device->device_code }}</span>
                    @endif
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
                        <label for="name" class="label">Nama Perangkat</label>
                        <input id="name" type="text" wire:model="name" class="input" placeholder="Contoh: Feeder A1">
                        @error('name') <p class="error-text">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="device_code" class="label">Kode Perangkat <span class="normal-case text-muted/70">(opsional)</span></label>
                        <input id="device_code" type="text" wire:model="device_code" class="input font-mono" placeholder="Otomatis bila dikosongkan">
                        @error('device_code') <p class="error-text">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="model" class="label">Model</label>
                        <input id="model" type="text" wire:model="model" class="input">
                        @error('model') <p class="error-text">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="firmware_version" class="label">Versi Firmware</label>
                        <input id="firmware_version" type="text" wire:model="firmware_version" class="input" placeholder="1.0.0">
                        @error('firmware_version') <p class="error-text">{{ $message }}</p> @enderror
                    </div>

                    @if ($technicians->isNotEmpty())
                        <div class="sm:col-span-2">
                            <label for="technician_id" class="label">Teknisi Penanggung Jawab</label>
                            <select id="technician_id" wire:model="technician_id" class="select">
                                <option value="">Belum ditugaskan</option>
                                @foreach ($technicians as $technician)
                                    <option value="{{ $technician->id }}">{{ $technician->name }}</option>
                                @endforeach
                            </select>
                            <p class="hint">Teknisi hanya dapat melihat dan menangani perangkat yang ditugaskan kepadanya.</p>
                            @error('technician_id') <p class="error-text">{{ $message }}</p> @enderror
                        </div>
                    @endif
                </div>
            </section>
        </div>

        <div class="space-y-4">
            <section class="card">
                <div class="card-header">
                    <h2 class="text-sm font-semibold text-navy">Status Operasional</h2>
                </div>

                <div class="card-body space-y-3">
                    <div>
                        <label for="status" class="label">Status</label>
                        <select id="status" wire:model="status" class="select">
                            @foreach ($statuses as $statusOption)
                                <option value="{{ $statusOption->value }}">{{ $statusOption->label() }}</option>
                            @endforeach
                        </select>
                        @error('status') <p class="error-text">{{ $message }}</p> @enderror
                    </div>

                    <label class="flex items-start gap-2.5 rounded-lg border border-line px-3 py-2.5">
                        <input type="checkbox" wire:model="is_simulation" class="mt-0.5 h-4 w-4 rounded border-line text-primary focus:ring-primary/20">
                        <span>
                            <span class="block text-sm font-medium text-navy">Mode simulasi</span>
                            <span class="block text-xs text-muted">Perintah dijalankan oleh simulator, bukan perangkat fisik.</span>
                        </span>
                    </label>
                </div>
            </section>

            <div class="flex items-center gap-2">
                <button type="submit" class="btn-primary flex-1" wire:loading.attr="disabled" wire:target="save">
                    <x-icon name="loader-circle" :size="16" class="animate-spin" wire:loading wire:target="save" />
                    <span wire:loading.remove wire:target="save">{{ $isEdit ? 'Simpan Perubahan' : 'Simpan Perangkat' }}</span>
                    <span wire:loading wire:target="save">Menyimpan…</span>
                </button>

                <a href="{{ route('devices.index') }}" wire:navigate class="btn-secondary">Batal</a>
            </div>
        </div>
    </form>
</div>
