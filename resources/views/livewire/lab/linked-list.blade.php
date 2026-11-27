<div>
    <x-page-header title="Linked List" subtitle="Pengelolaan daftar jadwal pakan yang dinamis.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Data Structure Lab', 'url' => route('lab.index')],
                ['label' => 'Linked List'],
            ]" />
        </x-slot:breadcrumb>
    </x-page-header>

    <div class="grid grid-cols-1 gap-4 xl:grid-cols-3">
        <section class="card">
            <div class="card-header">
                <h2 class="text-sm font-semibold text-navy">Operasi</h2>
                <span class="font-mono text-[11px] text-muted">App\DataStructures\LinkedList</span>
            </div>

            <div class="card-body space-y-3">
                <form wire:submit="insert" class="space-y-2">
                    <div>
                        <label for="ll-value" class="label">Nilai Node</label>
                        <input id="ll-value" type="text" wire:model="value" class="input" placeholder="Contoh: Jadwal 22:00">
                        @error('value') <p class="error-text">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="ll-position" class="label">Posisi <span class="normal-case text-muted/70">(opsional)</span></label>
                        <input id="ll-position" type="number" min="0" wire:model="position" class="input" placeholder="Kosongkan untuk menambah di akhir">
                        @error('position') <p class="error-text">{{ $message }}</p> @enderror
                    </div>

                    <button type="submit" class="btn-primary w-full">
                        <x-icon name="plus" :size="15" />
                        insert()
                    </button>
                </form>

                <form wire:submit="deleteNode" class="border-t border-line pt-3">
                    <button type="submit" class="btn-secondary w-full">
                        <x-icon name="trash-2" :size="15" />
                        delete(nilai di atas)
                    </button>
                </form>

                <form wire:submit="search" class="space-y-2 border-t border-line pt-3">
                    <label for="ll-search" class="label">Cari Node</label>
                    <input id="ll-search" type="text" wire:model="searchTerm" class="input" placeholder="Nilai yang dicari">
                    @error('searchTerm') <p class="error-text">{{ $message }}</p> @enderror

                    <button type="submit" class="btn-secondary w-full">
                        <x-icon name="search" :size="15" />
                        search()
                    </button>
                </form>

                <div class="grid grid-cols-2 gap-2 border-t border-line pt-3">
                    <button type="button" wire:click="seedDemo" class="btn-ghost">Muat contoh</button>
                    <button type="button" wire:click="clear" class="btn-ghost text-danger hover:bg-danger/10 hover:text-danger">clear()</button>
                </div>

                <div class="rounded-lg bg-canvas px-3 py-2.5 text-xs">
                    <div class="flex justify-between">
                        <span class="text-muted">isEmpty()</span>
                        <span class="font-medium text-ink">{{ $isEmpty ? 'true' : 'false' }}</span>
                    </div>
                    <div class="mt-1 flex justify-between">
                        <span class="text-muted">size()</span>
                        <span class="font-medium text-ink">{{ $size }}</span>
                    </div>
                </div>
            </div>
        </section>

        <section class="card xl:col-span-2">
            <div class="card-header">
                <h2 class="text-sm font-semibold text-navy">Visualisasi Node & Pointer</h2>
                <span class="text-xs text-muted">{{ $size }} node</span>
            </div>

            <div class="card-body">
                @if ($isEmpty)
                    <x-empty-state icon="git-branch" title="Linked list kosong" description="Head bernilai null. Tambahkan node pertama." />
                @else
                    <div class="flex flex-wrap items-center gap-1.5">
                        <span class="rounded bg-canvas px-2 py-1 font-mono text-[10px] uppercase tracking-wide text-muted">head</span>
                        <x-icon name="arrow-right" :size="13" class="text-muted" />

                        @foreach ($nodes as $node)
                            <div class="flex items-center gap-1.5">
                                <div @class([
                                    'rounded-lg border px-3 py-2',
                                    'border-primary bg-primary-soft/60' => $searchPerformed && $searchIndex === $loop->index,
                                    'border-line bg-surface' => ! ($searchPerformed && $searchIndex === $loop->index),
                                ])>
                                    <p class="text-xs text-ink">{{ $node }}</p>
                                    <p class="mt-0.5 text-[10px] text-muted">index {{ $loop->index }}</p>
                                </div>

                                @if (! $loop->last)
                                    <x-icon name="arrow-right" :size="13" class="text-muted" />
                                @else
                                    <span class="font-mono text-[10px] uppercase tracking-wide text-muted">null</span>
                                @endif
                            </div>
                        @endforeach
                    </div>

                    @if ($searchPerformed)
                        <p @class([
                            'mt-4 rounded-lg px-3 py-2 text-xs',
                            'bg-success/5 text-success' => $searchIndex !== null,
                            'bg-warning/5 text-warning' => $searchIndex === null,
                        ])>
                            {{ $searchIndex !== null
                                ? "Nilai \"{$searchTerm}\" ditemukan pada indeks {$searchIndex} setelah menelusuri ".($searchIndex + 1).' node.'
                                : "Nilai \"{$searchTerm}\" tidak ditemukan — penelusuran berakhir di null." }}
                        </p>
                    @endif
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

    <section class="card mt-4">
        <div class="card-header">
            <h2 class="text-sm font-semibold text-navy">Algoritma & Kompleksitas</h2>
            <span class="font-mono text-[11px] text-muted">Singly Linked List</span>
        </div>

        <div class="card-body grid grid-cols-1 gap-5 lg:grid-cols-3">
            <p class="text-xs leading-relaxed text-muted lg:col-span-2">
                Setiap <span class="font-mono text-ink">LinkedListNode</span> menyimpan nilai dan referensi
                <span class="font-mono text-ink">next</span>. Tidak seperti array, penambahan atau penghapusan
                node di tengah daftar tidak memerlukan penggeseran elemen — cukup mengubah pointer
                <span class="font-mono text-ink">next</span> node sebelumnya. Konsekuensinya, akses acak
                (index) memerlukan penelusuran dari head.
            </p>

            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="text-[10px] uppercase tracking-wide text-muted">
                        <th class="pb-1">Operasi</th>
                        <th class="pb-1 text-right">Kompleksitas</th>
                    </tr>
                </thead>
                <tbody class="text-ink">
                    <tr class="border-t border-line"><td class="py-1.5">insert() akhir</td><td class="py-1.5 text-right font-mono">O(n)</td></tr>
                    <tr class="border-t border-line"><td class="py-1.5">insert() posisi</td><td class="py-1.5 text-right font-mono">O(n)</td></tr>
                    <tr class="border-t border-line"><td class="py-1.5">delete()</td><td class="py-1.5 text-right font-mono">O(n)</td></tr>
                    <tr class="border-t border-line"><td class="py-1.5">search()</td><td class="py-1.5 text-right font-mono">O(n)</td></tr>
                    <tr class="border-t border-line"><td class="py-1.5">traverse()</td><td class="py-1.5 text-right font-mono">O(n)</td></tr>
                </tbody>
            </table>
        </div>
    </section>
</div>
