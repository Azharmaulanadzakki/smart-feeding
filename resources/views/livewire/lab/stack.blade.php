<div>
    <x-page-header title="Stack — LIFO" subtitle="Riwayat perubahan jadwal dan operasi Undo.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Data Structure Lab', 'url' => route('lab.index')],
                ['label' => 'Stack'],
            ]" />
        </x-slot:breadcrumb>
    </x-page-header>

    <div class="grid grid-cols-1 gap-4 xl:grid-cols-3">
        <section class="card">
            <div class="card-header">
                <h2 class="text-sm font-semibold text-navy">Operasi</h2>
                <span class="font-mono text-[11px] text-muted">App\DataStructures\Stack</span>
            </div>

            <div class="card-body space-y-3">
                <form wire:submit="push" class="space-y-2">
                    <label for="stack-value" class="label">Nilai</label>
                    <input id="stack-value" type="text" wire:model="value" class="input" placeholder="Contoh: Jadwal 19:00 — 600 g">
                    @error('value') <p class="error-text">{{ $message }}</p> @enderror

                    <button type="submit" class="btn-primary w-full">
                        <x-icon name="plus" :size="15" />
                        push()
                    </button>
                </form>

                <div class="grid grid-cols-2 gap-2">
                    <button type="button" wire:click="pop" class="btn-secondary">
                        <x-icon name="arrow-left" :size="15" />
                        pop()
                    </button>
                    <button type="button" wire:click="peek" class="btn-secondary">
                        <x-icon name="eye" :size="15" />
                        peek()
                    </button>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <button type="button" wire:click="seedDemo" class="btn-ghost">Muat contoh</button>
                    <button type="button" wire:click="clear" class="btn-ghost text-danger hover:bg-danger/10 hover:text-danger">clear()</button>
                </div>

                <div class="rounded-lg bg-canvas px-3 py-2.5 text-xs">
                    <div class="flex justify-between">
                        <span class="text-muted">isEmpty()</span>
                        <span class="font-medium text-ink">{{ $isEmpty ? 'true' : 'false' }}</span>
                    </div>
                    <div class="mt-1 flex justify-between">
                        <span class="text-muted">peek()</span>
                        <span class="max-w-[10rem] truncate font-medium text-ink">{{ $top ?? 'null' }}</span>
                    </div>
                </div>
            </div>
        </section>

        <section class="card xl:col-span-2">
            <div class="card-header">
                <h2 class="text-sm font-semibold text-navy">Visualisasi Stack</h2>
                <span class="text-xs text-muted">{{ count($items) }} elemen</span>
            </div>

            <div class="card-body">
                @if ($isEmpty)
                    <x-empty-state icon="layers" title="Stack kosong" description="Jalankan push() untuk menambah elemen." />
                @else
                    <div class="flex flex-col items-stretch gap-1.5">
                        @foreach (array_reverse($items) as $item)
                            <div @class([
                                'flex items-center justify-between rounded-lg border px-3 py-2.5 text-sm',
                                'border-primary bg-primary-soft/60 text-navy' => $loop->first,
                                'border-line bg-surface text-ink' => ! $loop->first,
                            ])>
                                <span class="truncate">{{ $item }}</span>

                                @if ($loop->first)
                                    <span class="ml-2 shrink-0 text-[10px] font-semibold uppercase tracking-wide text-primary">top</span>
                                @endif
                            </div>
                        @endforeach

                        <div class="mt-1 border-t-2 border-dashed border-line pt-2 text-center text-[11px] uppercase tracking-wide text-muted">
                            bottom
                        </div>
                    </div>
                @endif

                <div class="mt-5">
                    <p class="stat-label">Log operasi</p>

                    <div class="mt-2 space-y-1.5">
                        @forelse ($log as $entry)
                            <p @class([
                                'rounded-md px-2.5 py-1.5 font-mono text-[11px]',
                                'bg-success/5 text-success' => $entry['tone'] === 'success',
                                'bg-warning/5 text-warning' => $entry['tone'] === 'warning',
                                'bg-primary-soft/50 text-primary' => $entry['tone'] === 'info',
                                'bg-canvas text-muted' => $entry['tone'] === 'neutral',
                            ])>
                                {{ $entry['message'] }}
                            </p>
                        @empty
                            <p class="text-xs text-muted">Belum ada operasi.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </section>
    </div>

    <div class="mt-4 grid grid-cols-1 gap-4 xl:grid-cols-3">
        <section class="card xl:col-span-2">
            <div class="card-header">
                <div>
                    <h2 class="text-sm font-semibold text-navy">Penerapan Nyata: Riwayat Revisi Jadwal</h2>
                    <p class="mt-0.5 text-xs text-muted">Revisi terbaru berada di posisi top stack</p>
                </div>
            </div>

            <div class="card-body">
                @if ($revisions->isEmpty())
                    <p class="py-6 text-center text-xs text-muted">
                        Belum ada revisi jadwal. Ubah jadwal terlebih dahulu untuk melihat stack terisi.
                    </p>
                @else
                    <p class="mb-3 text-xs text-muted">
                        Jadwal: {{ $latestSchedule?->pond?->name }} · {{ substr((string) $latestSchedule?->feed_time, 0, 5) }}
                    </p>

                    <ol class="space-y-1.5">
                        @foreach ($revisions as $revision)
                            <li class="flex items-center justify-between gap-2 rounded-lg border border-line px-3 py-2">
                                <span class="flex items-center gap-2 text-xs">
                                    @if ($loop->first)
                                        <span class="rounded bg-primary-soft px-1.5 py-0.5 text-[10px] font-semibold uppercase text-primary">top</span>
                                    @endif
                                    <span class="text-ink">{{ $revision->action->label() }}</span>
                                    <span class="text-muted">oleh {{ $revision->user?->name ?? 'Sistem' }}</span>
                                </span>

                                <span class="text-[11px] text-muted">{{ $revision->created_at?->format('d/m H:i:s') }}</span>
                            </li>
                        @endforeach
                    </ol>

                    <p class="mt-3 text-xs leading-relaxed text-muted">
                        Tombol Undo pada halaman Jadwal Pakan melakukan <span class="font-mono">pop()</span> pada stack revisi:
                        perubahan paling akhir dibatalkan lebih dulu.
                    </p>
                @endif
            </div>
        </section>

        <section class="card">
            <div class="card-header">
                <h2 class="text-sm font-semibold text-navy">Algoritma</h2>
            </div>

            <div class="card-body space-y-3 text-xs">
                <p class="leading-relaxed text-muted">
                    Stack menyimpan elemen pada array dengan penanda indeks terakhir sebagai <span class="font-medium text-ink">top</span>.
                    Operasi hanya menyentuh ujung stack sehingga tidak perlu menggeser elemen lain.
                </p>

                <table class="w-full text-left">
                    <thead>
                        <tr class="text-[10px] uppercase tracking-wide text-muted">
                            <th class="pb-1">Operasi</th>
                            <th class="pb-1 text-right">Kompleksitas</th>
                        </tr>
                    </thead>
                    <tbody class="text-ink">
                        <tr class="border-t border-line"><td class="py-1.5">push()</td><td class="py-1.5 text-right font-mono">O(1)</td></tr>
                        <tr class="border-t border-line"><td class="py-1.5">pop()</td><td class="py-1.5 text-right font-mono">O(1)</td></tr>
                        <tr class="border-t border-line"><td class="py-1.5">peek()</td><td class="py-1.5 text-right font-mono">O(1)</td></tr>
                        <tr class="border-t border-line"><td class="py-1.5">display()</td><td class="py-1.5 text-right font-mono">O(n)</td></tr>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</div>
