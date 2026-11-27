<div>
    <x-page-header title="Manajemen Pengguna" subtitle="Kelola akun administrator, peternak, dan teknisi.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[['label' => 'Pengguna']]" />
        </x-slot:breadcrumb>

        <x-slot:actions>
            <button type="button" wire:click="create" class="btn-primary">
                <x-icon name="plus" :size="16" />
                Tambah Pengguna
            </button>
        </x-slot:actions>
    </x-page-header>

    <section class="card">
        <div class="card-header flex-wrap gap-3">
            <div class="relative w-full max-w-xs">
                <x-icon name="search" :size="16" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-muted" />
                <input type="search" wire:model.live.debounce.400ms="search" class="input pl-9" placeholder="Cari nama atau email…" aria-label="Cari pengguna">
            </div>

            <select wire:model.live="role" class="select w-auto min-w-[9rem]" aria-label="Filter role">
                <option value="">Semua role</option>
                @foreach ($roles as $roleOption)
                    <option value="{{ $roleOption->value }}">{{ $roleOption->label() }}</option>
                @endforeach
            </select>
        </div>

        @if ($users->isEmpty())
            <x-empty-state icon="users" title="Tidak ada pengguna" description="Sesuaikan pencarian atau tambahkan pengguna baru." />
        @else
            <div class="table-wrap thin-scroll">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Pengguna</th>
                            <th>Role</th>
                            <th class="text-center">Peternakan</th>
                            <th class="text-center">Perangkat</th>
                            <th>Status</th>
                            <th>Login Terakhir</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($users as $user)
                            <tr wire:key="user-{{ $user->id }}">
                                <td>
                                    <div class="flex items-center gap-2.5">
                                        <span class="flex h-8 w-8 items-center justify-center rounded-full bg-primary-soft text-xs font-semibold text-primary">
                                            {{ $user->initials() }}
                                        </span>
                                        <div class="min-w-0">
                                            <p class="truncate font-medium text-navy">{{ $user->name }}</p>
                                            <p class="truncate text-xs text-muted">{{ $user->email }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td><x-badge :tone="$user->role->tone()">{{ $user->role->label() }}</x-badge></td>
                                <td class="text-center">{{ $user->farms_count }}</td>
                                <td class="text-center">{{ $user->assigned_devices_count }}</td>
                                <td>
                                    <x-badge :tone="$user->is_active ? 'success' : 'neutral'">
                                        {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </x-badge>
                                </td>
                                <td class="whitespace-nowrap text-xs text-muted">
                                    {{ $user->last_login_at?->diffForHumans() ?? 'Belum pernah' }}
                                </td>
                                <td>
                                    <div class="flex items-center justify-end gap-1">
                                        <button type="button" wire:click="edit({{ $user->id }})" class="btn-ghost btn-sm" title="Ubah">
                                            <x-icon name="pencil" :size="15" />
                                        </button>

                                        <button
                                            type="button"
                                            wire:click="toggleActive({{ $user->id }})"
                                            class="btn-ghost btn-sm"
                                            title="{{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}"
                                            @disabled($user->id === auth()->id())
                                        >
                                            <x-icon :name="$user->is_active ? 'wifi-off' : 'wifi'" :size="15" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="border-t border-line px-4 py-3">
                {{ $users->links() }}
            </div>
        @endif
    </section>

    <x-modal name="showFormModal" :title="$editingId ? 'Ubah Pengguna' : 'Tambah Pengguna'" maxWidth="max-w-xl">
        <form wire:submit="save" class="space-y-4">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="user-name" class="label">Nama Lengkap</label>
                    <input id="user-name" type="text" wire:model="name" class="input">
                    @error('name') <p class="error-text">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="user-email" class="label">Email</label>
                    <input id="user-email" type="email" wire:model="email" class="input">
                    @error('email') <p class="error-text">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="user-phone" class="label">Telepon</label>
                    <input id="user-phone" type="text" wire:model="phone" class="input">
                    @error('phone') <p class="error-text">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="user-role" class="label">Role</label>
                    <select id="user-role" wire:model="userRole" class="select">
                        @foreach ($roles as $roleOption)
                            <option value="{{ $roleOption->value }}">{{ $roleOption->label() }}</option>
                        @endforeach
                    </select>
                    @error('userRole') <p class="error-text">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="user-password" class="label">
                        Kata Sandi {{ $editingId ? '(opsional)' : '' }}
                    </label>
                    <input id="user-password" type="password" wire:model="password" class="input" autocomplete="new-password">
                    @error('password') <p class="error-text">{{ $message }}</p> @enderror
                </div>

                <label class="flex items-center gap-2 text-sm sm:col-span-2">
                    <input type="checkbox" wire:model="is_active" class="h-4 w-4 rounded border-line text-primary focus:ring-primary/20">
                    <span class="text-ink">Akun aktif dan dapat masuk</span>
                </label>
            </div>

            <div class="flex items-center justify-end gap-2 border-t border-line pt-4">
                <button type="button" class="btn-secondary btn-sm" x-on:click="$wire.set('showFormModal', false)">Batal</button>
                <button type="submit" class="btn-primary btn-sm" wire:loading.attr="disabled" wire:target="save">
                    <x-icon name="loader-circle" :size="14" class="animate-spin" wire:loading wire:target="save" />
                    Simpan
                </button>
            </div>
        </form>
    </x-modal>
</div>
