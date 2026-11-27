<div>
    <h1 class="text-xl font-semibold text-navy">Buat akun peternak</h1>
    <p class="mt-1 text-sm text-muted">Kelola kolam, jadwal, dan riwayat pakan peternakan Anda.</p>

    <form wire:submit="register" class="mt-7 space-y-4">
        <div>
            <label for="name" class="label">Nama Lengkap</label>
            <input id="name" type="text" wire:model="name" class="input" autocomplete="name" placeholder="Nama Anda">
            @error('name')
                <p class="error-text">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="email" class="label">Email</label>
            <input id="email" type="email" wire:model="email" class="input" autocomplete="username" placeholder="nama@peternakan.id">
            @error('email')
                <p class="error-text">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="phone" class="label">Nomor Telepon <span class="normal-case text-muted/70">(opsional)</span></label>
            <input id="phone" type="text" wire:model="phone" class="input" autocomplete="tel" placeholder="08xxxxxxxxxx">
            @error('phone')
                <p class="error-text">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password" class="label">Kata Sandi</label>
            <input id="password" type="password" wire:model="password" class="input" autocomplete="new-password" placeholder="Minimal 8 karakter">
            @error('password')
                <p class="error-text">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password_confirmation" class="label">Ulangi Kata Sandi</label>
            <input id="password_confirmation" type="password" wire:model="password_confirmation" class="input" autocomplete="new-password" placeholder="Ulangi kata sandi">
        </div>

        <button type="submit" class="btn-primary w-full" wire:loading.attr="disabled" wire:target="register">
            <x-icon name="loader-circle" :size="16" class="animate-spin" wire:loading wire:target="register" />
            <span wire:loading.remove wire:target="register">Daftar</span>
            <span wire:loading wire:target="register">Mendaftarkan…</span>
        </button>
    </form>

    <p class="mt-6 text-center text-sm text-muted">
        Sudah punya akun?
        <a href="{{ route('login') }}" wire:navigate class="link">Masuk</a>
    </p>
</div>
