<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ isset($title) ? $title.' — ' : '' }}Smart Feeding</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-full bg-canvas">
    <div class="grid min-h-screen lg:grid-cols-2">
        {{-- Panel brand --}}
        <div class="relative hidden flex-col justify-between bg-navy p-10 lg:flex">
            <div
                class="pointer-events-none absolute inset-0 opacity-[0.06]"
                style="background-image: linear-gradient(#fff 1px, transparent 1px), linear-gradient(90deg, #fff 1px, transparent 1px); background-size: 44px 44px;"
            ></div>

            <div class="relative">
                <div class="flex items-center gap-2.5">
                    <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-primary text-white">
                        <x-icon name="fish" :size="19" />
                    </span>
                    <div>
                        <p class="text-sm font-semibold text-white">Smart Feeding</p>
                        <p class="text-[11px] text-slate-400">Intelligent Aquaculture Management</p>
                    </div>
                </div>
            </div>

            <div class="relative max-w-md">
                <h2 class="text-2xl font-semibold leading-snug text-white">
                    Kelola pakan ikan lele secara presisi, terukur, dan terdokumentasi.
                </h2>

                <p class="mt-4 text-sm leading-relaxed text-slate-400">
                    Platform monitoring pemberian pakan berbasis IoT dengan simulasi perangkat,
                    antrean perintah, dan riwayat yang dapat diaudit.
                </p>

                <ul class="mt-8 space-y-3 text-sm text-slate-300">
                    <li class="flex items-start gap-2.5">
                        <x-icon name="circle-check" :size="16" class="mt-0.5 text-sky" />
                        Jadwal dan takaran pakan per kolam
                    </li>
                    <li class="flex items-start gap-2.5">
                        <x-icon name="circle-check" :size="16" class="mt-0.5 text-sky" />
                        Simulasi perintah dengan status yang jelas
                    </li>
                    <li class="flex items-start gap-2.5">
                        <x-icon name="circle-check" :size="16" class="mt-0.5 text-sky" />
                        Isolasi data antar peternak
                    </li>
                </ul>
            </div>

            <p class="relative text-xs text-slate-500">
                Mendukung SDG 2, SDG 9, dan SDG 12
            </p>
        </div>

        {{-- Panel form --}}
        <div class="flex items-center justify-center px-5 py-10 sm:px-8">
            <div class="w-full max-w-sm">
                <div class="mb-8 flex items-center gap-2.5 lg:hidden">
                    <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-primary text-white">
                        <x-icon name="fish" :size="19" />
                    </span>
                    <div>
                        <p class="text-sm font-semibold text-navy">Smart Feeding</p>
                        <p class="text-[11px] text-muted">Aquaculture Management</p>
                    </div>
                </div>

                {{ $slot }}
            </div>
        </div>
    </div>

    @livewireScripts
</body>
</html>
