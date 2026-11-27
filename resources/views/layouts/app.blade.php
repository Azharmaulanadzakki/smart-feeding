<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ isset($title) ? $title.' — ' : '' }}Smart Feeding</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-full">
    <div
        x-data="{
            collapsed: localStorage.getItem('sf_sidebar') === '1',
            mobileOpen: false,
            toggleSidebar() {
                this.collapsed = !this.collapsed;
                localStorage.setItem('sf_sidebar', this.collapsed ? '1' : '0');
            },
        }"
    >
        @include('layouts.partials.sidebar')

        <div class="flex min-h-screen flex-col transition-[padding] duration-200" :class="collapsed ? 'lg:pl-20' : 'lg:pl-64'">
            @include('layouts.partials.topbar')

            <main class="mx-auto w-full max-w-[1440px] flex-1 px-4 py-6 sm:px-6 lg:px-8">
                @if (session('status'))
                    <div class="mb-5 flex items-start gap-2.5 rounded-lg border border-success/20 bg-success/5 px-4 py-3 text-sm text-success">
                        <x-icon name="circle-check" :size="16" class="mt-0.5" />
                        <span>{{ session('status') }}</span>
                    </div>
                @endif

                @if (session('error'))
                    <div class="mb-5 flex items-start gap-2.5 rounded-lg border border-danger/20 bg-danger/5 px-4 py-3 text-sm text-danger">
                        <x-icon name="triangle-alert" :size="16" class="mt-0.5" />
                        <span>{{ session('error') }}</span>
                    </div>
                @endif

                {{ $slot }}
            </main>

            <footer class="border-t border-line px-4 py-4 text-xs text-muted sm:px-6 lg:px-8">
                Smart Feeding — Intelligent Aquaculture Management System · Mode simulasi (perangkat fisik belum terpasang)
            </footer>
        </div>

        {{-- Toast stack untuk notifikasi aksi Livewire --}}
        <div
            x-data="{
                toasts: [],
                push(detail) {
                    const id = Date.now() + Math.random();
                    this.toasts.push({ id, message: detail.message, tone: detail.tone ?? 'info' });
                    setTimeout(() => { this.toasts = this.toasts.filter((t) => t.id !== id); }, 4200);
                },
            }"
            x-on:toast.window="push($event.detail)"
            class="pointer-events-none fixed bottom-5 right-5 z-[60] flex w-[min(20rem,calc(100vw-2.5rem))] flex-col gap-2"
            aria-live="polite"
        >
            <template x-for="toast in toasts" :key="toast.id">
                <div
                    x-transition
                    class="pointer-events-auto flex items-start gap-2.5 rounded-lg border px-4 py-3 text-sm shadow-lg"
                    :class="{
                        'border-success/20 bg-white text-success': toast.tone === 'success',
                        'border-danger/20 bg-white text-danger': toast.tone === 'danger',
                        'border-warning/20 bg-white text-warning': toast.tone === 'warning',
                        'border-line bg-white text-ink': toast.tone === 'info',
                    }"
                >
                    <span x-text="toast.message" class="leading-snug"></span>
                </div>
            </template>
        </div>
    </div>

    @livewireScripts
</body>
</html>
