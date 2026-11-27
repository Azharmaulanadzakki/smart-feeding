{{--
    Sidebar navigasi utama.
    Collapsible di desktop (disimpan pada localStorage) dan drawer di mobile.
--}}
<aside
    class="fixed inset-y-0 left-0 z-40 flex w-64 flex-col bg-navy transition-[width,transform] duration-200"
    :class="[
        collapsed ? 'lg:w-20' : 'lg:w-64',
        mobileOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0',
    ]"
    aria-label="Navigasi utama"
>
    {{-- Brand --}}
    <div class="flex h-16 items-center gap-2.5 border-b border-white/5 px-4">
        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-primary text-white">
            <x-icon name="fish" :size="19" />
        </span>

        <span class="min-w-0" x-show="!collapsed" x-cloak>
            <span class="block truncate text-sm font-semibold text-white">Smart Feeding</span>
            <span class="block truncate text-[11px] text-slate-400">Aquaculture Management</span>
        </span>
    </div>

    {{-- Menu --}}
    <nav class="thin-scroll flex-1 space-y-5 overflow-y-auto px-3 py-4">
        @foreach (\App\Support\Navigation::groups(auth()->user()) as $group)
            <div>
                <p class="mb-1.5 px-3 text-[10px] font-semibold uppercase tracking-wider text-slate-500" x-show="!collapsed" x-cloak>
                    {{ $group['label'] }}
                </p>

                <div class="space-y-0.5">
                    @foreach ($group['items'] as $item)
                        @php $active = \App\Support\Navigation::isActive($item['route']); @endphp

                        <a
                            href="{{ route($item['route']) }}"
                            wire:navigate
                            @class(['nav-link', 'nav-link-active' => $active])
                            title="{{ $item['label'] }}"
                            @if ($active) aria-current="page" @endif
                        >
                            <x-icon :name="$item['icon']" :size="18" />
                            <span class="truncate" x-show="!collapsed" x-cloak>{{ $item['label'] }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        @endforeach
    </nav>

    {{-- Status mode --}}
    <div class="border-t border-white/5 p-3">
        <div class="flex items-center gap-2 rounded-lg bg-white/5 px-3 py-2.5" :class="collapsed && 'justify-center'">
            <span class="relative flex h-2 w-2 shrink-0">
                <span class="absolute inline-flex h-full w-full rounded-full bg-sky opacity-60"></span>
                <span class="relative inline-flex h-2 w-2 rounded-full bg-sky"></span>
            </span>

            <span class="min-w-0" x-show="!collapsed" x-cloak>
                <span class="block text-[11px] font-medium text-white">Mode simulasi</span>
                <span class="block truncate text-[10px] text-slate-400">Driver: {{ config('feeding.driver') }}</span>
            </span>
        </div>
    </div>
</aside>

{{-- Overlay mobile --}}
<div
    x-show="mobileOpen"
    x-cloak
    x-transition.opacity
    x-on:click="mobileOpen = false"
    class="fixed inset-0 z-30 bg-navy/50 lg:hidden"
></div>
