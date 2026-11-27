<div>
    <x-page-header title="Profil Saya" subtitle="Perbarui informasi akun dan kata sandi Anda.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[['label' => 'Profil']]" />
        </x-slot:breadcrumb>
    </x-page-header>

    <div class="grid grid-cols-1 gap-4 xl:grid-cols-3">
        <div class="space-y-4 xl:col-span-2">
            <section class="card">
                <div class="card-header">
                    <h2 class="text-sm font-semibold text-navy">Informasi Akun</h2>
                </div>

                <form wire:submit="updateProfile" class="card-body space-y-4">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label for="name" class="label">Nama Lengkap</label>
                            <input id="name" type="text" wire:model="name" class="input">
                            @error('name') <p class="error-text">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="email" class="label">Email</label>
                            <input id="email" type="email" wire:model="email" class="input">
                            @error('email') <p class="error-text">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="phone" class="label">Telepon</label>
                            <input id="phone" type="text" wire:model="phone" class="input">
                            @error('phone') <p class="error-text">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="flex justify-end border-t border-line pt-4">
                        <button type="submit" class="btn-primary" wire:loading.attr="disabled" wire:target="updateProfile">
                            <x-icon name="loader-circle" :size="16" class="animate-spin" wire:loading wire:target="updateProfile" />
                            Simpan Profil
                        </button>
                    </div>
                </form>
            </section>

            <section class="card">
                <div class="card-header">
                    <h2 class="text-sm font-semibold text-navy">Ubah Kata Sandi</h2>
                </div>

                <form wire:submit="updatePassword" class="card-body space-y-4">
                    <div>
                        <label for="current_password" class="label">Kata Sandi Saat Ini</label>
                        <input id="current_password" type="password" wire:model="current_password" class="input" autocomplete="current-password">
                        @error('current_password') <p class="error-text">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="password" class="label">Kata Sandi Baru</label>
                            <input id="password" type="password" wire:model="password" class="input" autocomplete="new-password">
                            @error('password') <p class="error-text">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="password_confirmation" class="label">Ulangi Kata Sandi Baru</label>
                            <input id="password_confirmation" type="password" wire:model="password_confirmation" class="input" autocomplete="new-password">
                        </div>
                    </div>

                    <div class="flex justify-end border-t border-line pt-4">
                        <button type="submit" class="btn-primary" wire:loading.attr="disabled" wire:target="updatePassword">
                            <x-icon name="lock" :size="16" />
                            Perbarui Kata Sandi
                        </button>
                    </div>
                </form>
            </section>
        </div>

        <section class="card h-fit">
            <div class="card-body text-center">
                <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-primary-soft text-xl font-semibold text-primary">
                    {{ auth()->user()->initials() }}
                </span>

                <p class="mt-3 font-semibold text-navy">{{ auth()->user()->name }}</p>
                <p class="text-xs text-muted">{{ auth()->user()->email }}</p>

                <div class="mt-3 flex justify-center">
                    <x-badge :tone="auth()->user()->role->tone()">{{ auth()->user()->role->label() }}</x-badge>
                </div>

                <div class="mt-5 space-y-2 border-t border-line pt-4 text-left text-xs">
                    <div class="flex justify-between gap-2">
                        <span class="text-muted">Terdaftar</span>
                        <span class="text-ink">{{ auth()->user()->created_at?->format('d/m/Y') }}</span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-muted">Login terakhir</span>
                        <span class="text-ink">{{ auth()->user()->last_login_at?->diffForHumans() ?? '—' }}</span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-muted">Status</span>
                        <span class="text-ink">{{ auth()->user()->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                    </div>
                </div>
            </div>
        </section>
    </div>
</div>
