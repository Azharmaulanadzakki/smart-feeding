@props(['name', 'title' => null, 'maxWidth' => 'max-w-lg'])

{{--
    Modal reusable yang dikendalikan properti publik Livewire.
    Pemakaian: <x-modal name="showDeleteModal" title="Hapus data">...</x-modal>
--}}

<div
    x-cloak
    x-show="$wire.{{ $name }}"
    x-on:keydown.escape.window="$wire.set('{{ $name }}', false)"
    class="fixed inset-0 z-50 flex items-end justify-center p-4 sm:items-center"
    role="dialog"
    aria-modal="true"
>
    <div
        x-show="$wire.{{ $name }}"
        x-transition.opacity.duration.150ms
        class="absolute inset-0 bg-navy/40"
        x-on:click="$wire.set('{{ $name }}', false)"
    ></div>

    <div
        x-show="$wire.{{ $name }}"
        x-transition.duration.150ms
        class="relative w-full {{ $maxWidth }} rounded-card border border-line bg-surface shadow-xl"
    >
        @if ($title)
            <div class="flex items-center justify-between gap-3 border-b border-line px-5 py-3.5">
                <h2 class="text-base font-semibold text-navy">{{ $title }}</h2>

                <button type="button" class="btn-ghost btn-sm" x-on:click="$wire.set('{{ $name }}', false)" aria-label="Tutup">
                    <x-icon name="x" :size="16" />
                </button>
            </div>
        @endif

        <div class="px-5 py-4">
            {{ $slot }}
        </div>

        @isset($footer)
            <div class="flex items-center justify-end gap-2 border-t border-line px-5 py-3.5">
                {{ $footer }}
            </div>
        @endisset
    </div>
</div>
