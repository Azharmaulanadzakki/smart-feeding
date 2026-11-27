<div>
    <x-page-header title="Data Structure Laboratory" subtitle="Tujuh struktur data dan algoritma yang dipakai langsung oleh aplikasi.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[['label' => 'Data Structure Lab']]" />
        </x-slot:breadcrumb>
    </x-page-header>

    <div class="mb-4 flex items-start gap-2.5 rounded-lg border border-line bg-surface px-4 py-3 text-xs leading-relaxed text-muted">
        <x-icon name="code" :size="16" class="mt-0.5 text-primary" />
        <p>
            Setiap struktur diimplementasikan dengan <span class="font-medium text-ink">PHP native OOP</span>
            pada namespace <span class="font-mono text-ink">App\DataStructures</span>, bukan Collection Laravel.
            Seluruh operasi dapat dijalankan langsung dari halaman demo dan diverifikasi melalui unit test.
        </p>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @foreach ($structures as $structure)
            <a href="{{ route($structure['route']) }}" wire:navigate class="card group p-5 transition-colors hover:border-primary/40">
                <div class="flex items-start justify-between gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-primary-soft text-primary">
                        <x-icon :name="$structure['icon']" :size="19" />
                    </span>

                    <x-badge tone="neutral">{{ $structure['principle'] }}</x-badge>
                </div>

                <h2 class="mt-3.5 text-sm font-semibold text-navy group-hover:text-primary">{{ $structure['title'] }}</h2>
                <p class="mt-1 text-xs leading-relaxed text-muted">{{ $structure['description'] }}</p>

                <div class="mt-3 flex items-center justify-between border-t border-line pt-3">
                    <span class="font-mono text-[11px] text-muted">{{ $structure['complexity'] }}</span>
                    <x-icon name="arrow-right" :size="14" class="text-muted transition-transform group-hover:translate-x-0.5 group-hover:text-primary" />
                </div>
            </a>
        @endforeach
    </div>

    <section class="card mt-4">
        <div class="card-header">
            <h2 class="text-sm font-semibold text-navy">Cakupan Pengujian</h2>
            <span class="text-xs text-muted">tests/Unit</span>
        </div>

        <div class="card-body grid grid-cols-1 gap-3 text-xs text-muted sm:grid-cols-2">
            <p class="flex items-start gap-2">
                <x-icon name="circle-check" :size="14" class="mt-0.5 text-success" />
                Setiap struktur memiliki unit test operasi dasar dan edge case (kosong, duplikat, batas).
            </p>
            <p class="flex items-start gap-2">
                <x-icon name="circle-check" :size="14" class="mt-0.5 text-success" />
                Antrean perintah diuji mempertahankan urutan FIFO pada simulasi pemberian pakan.
            </p>
            <p class="flex items-start gap-2">
                <x-icon name="circle-check" :size="14" class="mt-0.5 text-success" />
                Undo jadwal diuji mengembalikan state sebelum perubahan terakhir (LIFO).
            </p>
            <p class="flex items-start gap-2">
                <x-icon name="circle-check" :size="14" class="mt-0.5 text-success" />
                Graph diuji untuk jalur terpendek, vertex terisolasi, dan graph tanpa jalur.
            </p>
        </div>
    </section>
</div>
