@php
    $inputClass = 'input';
@endphp

<div>
    <h1 class="text-xl font-semibold text-navy">Masuk ke akun Anda</h1>
    <p class="mt-1 text-sm text-muted">Gunakan email dan kata sandi yang terdaftar.</p>

    <form wire:submit="login" class="mt-7 space-y-4">
        <div>
            <label for="email" class="label">Email</label>
            <input id="email" type="email" wire:model="email" class="{{ $inputClass }}" autocomplete="username" autofocus placeholder="nama@peternakan.id">
            @error('email')
                <p class="error-text">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password" class="label">Kata Sandi</label>
            <input id="password" type="password" wire:model="password" class="{{ $inputClass }}" autocomplete="current-password" placeholder="••••••••">
            @error('password')
                <p class="error-text">{{ $message }}</p>
            @enderror
        </div>

        <label class="flex items-center gap-2 text-sm text-muted">
            <input type="checkbox" wire:model="remember" class="h-4 w-4 rounded border-line text-primary focus:ring-primary/20">
            Ingat saya
        </label>

        <button type="submit" class="btn-primary w-full" wire:loading.attr="disabled" wire:target="login">
            <x-icon name="loader-circle" :size="16" class="animate-spin" wire:loading wire:target="login" />
            <span wire:loading.remove wire:target="login">Masuk</span>
            <span wire:loading wire:target="login">Memproses…</span>
        </button>
    </form>

    <p class="mt-6 text-center text-sm text-muted">
        Belum punya akun?
        <a href="{{ route('register') }}" wire:navigate class="link">Daftar sebagai peternak</a>
    </p>
</div>
