<div x-data="{ open: false }" class="relative">
    <button
        type="button"
        x-on:click="open = !open"
        class="relative flex h-9 w-9 items-center justify-center rounded-lg text-muted transition-colors hover:bg-canvas hover:text-ink"
        aria-label="Notifikasi"
        :aria-expanded="open"
    >
        <x-icon name="bell" :size="18" />

        @if ($unreadCount > 0)
            <span class="absolute right-1 top-1 flex h-4 min-w-4 items-center justify-center rounded-full bg-danger px-1 text-[10px] font-semibold text-white">
                {{ $unreadCount > 9 ? '9+' : $unreadCount }}
            </span>
        @endif
    </button>

    <div
        x-show="open"
        x-cloak
        x-on:click.outside="open = false"
        x-transition.origin.top.right
        class="absolute right-0 mt-2 w-80 overflow-hidden rounded-lg border border-line bg-surface shadow-lg"
    >
        <div class="flex items-center justify-between border-b border-line px-4 py-2.5">
            <p class="text-sm font-semibold text-navy">Notifikasi</p>

            @if ($unreadCount > 0)
                <button type="button" wire:click="markAllAsRead" class="text-xs font-medium text-primary hover:underline">
                    Tandai dibaca
                </button>
            @endif
        </div>

        <div class="max-h-80 overflow-y-auto">
            @forelse ($items as $item)
                <a
                    href="{{ $item->data['url'] ?? '#' }}"
                    class="block border-b border-line/60 px-4 py-3 transition-colors last:border-b-0 hover:bg-canvas"
                >
                    <div class="flex items-start gap-2">
                        <span @class([
                            'mt-1 h-1.5 w-1.5 shrink-0 rounded-full',
                            'bg-primary' => $item->read_at === null,
                            'bg-line' => $item->read_at !== null,
                        ])></span>

                        <div class="min-w-0">
                            <p class="text-xs font-semibold text-navy">{{ $item->data['title'] ?? 'Notifikasi' }}</p>
                            <p class="mt-0.5 text-xs leading-snug text-muted">{{ $item->data['message'] ?? '' }}</p>
                            <p class="mt-1 text-[11px] text-muted/80">{{ $item->created_at->diffForHumans() }}</p>
                        </div>
                    </div>
                </a>
            @empty
                <p class="px-4 py-8 text-center text-xs text-muted">Belum ada notifikasi.</p>
            @endforelse
        </div>
    </div>
</div>
