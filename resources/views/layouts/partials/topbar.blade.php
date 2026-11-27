<header class="sticky top-0 z-30 flex h-16 items-center gap-2 border-b border-line bg-surface/95 px-4 backdrop-blur sm:px-6 lg:px-8">
    <button
        type="button"
        class="btn-ghost btn-sm lg:hidden"
        x-on:click="mobileOpen = true"
        aria-label="Buka menu"
    >
        <x-icon name="menu" :size="18" />
    </button>

    <button
        type="button"
        class="btn-ghost btn-sm hidden lg:inline-flex"
        x-on:click="toggleSidebar()"
        :aria-label="collapsed ? 'Perluas sidebar' : 'Ciutkan sidebar'"
    >
        <span x-show="!collapsed">
            <x-icon name="panel-left-close" :size="18" />
        </span>

        <span x-show="collapsed" x-cloak>
            <x-icon name="panel-left-open" :size="18" />
        </span>
    </button>

    <p class="hidden text-xs text-muted sm:block">
        {{ now()->translatedFormat('l, d F Y') }}
    </p>

    <div class="ml-auto flex items-center gap-1.5">
        <livewire:notifications.bell />

        <div x-data="{ open: false }" class="relative">
            <button
                type="button"
                x-on:click="open = !open"
                class="flex items-center gap-2 rounded-lg px-2 py-1.5 transition-colors hover:bg-canvas"
                :aria-expanded="open"
            >
                <span class="flex h-8 w-8 items-center justify-center rounded-full bg-primary-soft text-xs font-semibold text-primary">
                    {{ auth()->user()->initials() }}
                </span>

                <span class="hidden text-left sm:block">
                    <span class="block max-w-[10rem] truncate text-xs font-semibold text-navy">{{ auth()->user()->name }}</span>
                    <span class="block text-[11px] text-muted">{{ auth()->user()->role->label() }}</span>
                </span>

                <x-icon name="chevron-down" :size="14" class="text-muted" />
            </button>

            <div
                x-show="open"
                x-cloak
                x-on:click.outside="open = false"
                x-transition.origin.top.right
                class="absolute right-0 mt-2 w-56 overflow-hidden rounded-lg border border-line bg-surface shadow-lg"
            >
                <div class="border-b border-line px-3.5 py-2.5">
                    <p class="truncate text-sm font-medium text-navy">{{ auth()->user()->name }}</p>
                    <p class="truncate text-xs text-muted">{{ auth()->user()->email }}</p>
                </div>

                <a href="{{ route('profile.edit') }}" wire:navigate class="flex items-center gap-2 px-3.5 py-2.5 text-sm text-ink hover:bg-canvas">
                    <x-icon name="user" :size="15" class="text-muted" />
                    Profil Saya
                </a>

                <form method="POST" action="{{ route('logout') }}" class="border-t border-line">
                    @csrf
                    <button type="submit" class="flex w-full items-center gap-2 px-3.5 py-2.5 text-left text-sm text-danger hover:bg-danger/5">
                        <x-icon name="log-out" :size="15" />
                        Keluar
                    </button>
                </form>
            </div>
        </div>
    </div>
</header>
