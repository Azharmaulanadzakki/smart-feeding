<div>
    <x-page-header title="Rekursif" subtitle="Penelusuran dan penghitungan hierarki peternakan.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Data Structure Lab', 'url' => route('lab.index')],
                ['label' => 'Rekursif'],
            ]" />
        </x-slot:breadcrumb>
    </x-page-header>

    <div class="grid grid-cols-1 gap-4 xl:grid-cols-3">
        <div class="space-y-4">
            <section class="card">
                <div class="card-header">
                    <h2 class="text-sm font-semibold text-navy">Operasi Rekursif</h2>
                    <span class="font-mono text-[11px] text-muted">RecursiveTraversal</span>
                </div>

                <div class="card-body space-y-2">
                    <button type="button" wire:click="countNodes" class="btn-secondary w-full justify-start">
                        <x-icon name="layers" :size="15" />
                        countNodes(root)
                    </button>

                    <button type="button" wire:click="maxDepth" class="btn-secondary w-full justify-start">
                        <x-icon name="git-branch" :size="15" />
                        maxDepth(root)
                    </button>

                    <button type="button" wire:click="sumFish" class="btn-secondary w-full justify-start">
                        <x-icon name="fish" :size="15" />
                        sum(total ikan)
                    </button>

                    <div class="border-t border-line pt-3">
                        <label for="target" class="label">Cari jalur ke node</label>
                        <select id="target" wire:model="targetId" class="select">
                            <option value="">Pilih node</option>
                            @foreach ($options as $option)
                                <option value="{{ $option['id'] }}">{{ $option['label'] }} ({{ $option['id'] }})</option>
                            @endforeach
                        </select>
                        @error('targetId') <p class="error-text">{{ $message }}</p> @enderror

                        <button type="button" wire:click="findPath" class="btn-secondary mt-2 w-full">
                            <x-icon name="search" :size="15" />
                            findPath(root, target)
                        </button>
                    </div>
                </div>
            </section>

            @if ($result)
                <section class="card border-primary/30 bg-primary-soft/20">
                    <div class="card-body">
                        <p class="font-mono text-[11px] text-primary">{{ $result['title'] }}</p>
                        <p class="mt-1 text-sm font-semibold leading-snug text-navy">{{ $result['value'] }}</p>
                        <p class="mt-2 text-xs leading-relaxed text-muted">{{ $result['detail'] }}</p>
                    </div>
                </section>
            @endif
        </div>

        <section class="card xl:col-span-2">
            <div class="card-header">
                <div>
                    <h2 class="text-sm font-semibold text-navy">Hierarki Aktual</h2>
                    <p class="mt-0.5 text-xs text-muted">{{ $nodeCount }} node · kedalaman {{ $depth }} level</p>
                </div>
            </div>

            <div class="card-body">
                @if ($treeArray === null)
                    <x-empty-state icon="network" title="Belum ada data hierarki" description="Tambahkan peternakan dan kolam terlebih dahulu." />
                @else
                    <ul class="text-sm">
                        <x-tree-node :node="$treeArray" />
                    </ul>
                @endif
            </div>
        </section>
    </div>

    <div class="mt-4 grid grid-cols-1 gap-4 xl:grid-cols-3">
        <section class="card xl:col-span-2">
            <div class="card-header">
                <div>
                    <h2 class="text-sm font-semibold text-navy">Hasil Penelusuran Rekursif</h2>
                    <p class="mt-0.5 text-xs text-muted">Preorder dengan kedalaman node</p>
                </div>
            </div>

            <div class="table-wrap thin-scroll">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Kedalaman</th>
                            <th>Node</th>
                            <th>ID</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($flatNodes as $item)
                            <tr wire:key="node-{{ $item['node']->id }}">
                                <td class="font-mono text-xs text-muted">{{ $item['depth'] }}</td>
                                <td>
                                    <span style="padding-left: {{ $item['depth'] * 14 }}px" class="text-ink">
                                        {{ $item['node']->label }}
                                    </span>
                                </td>
                                <td class="font-mono text-[11px] text-muted">{{ $item['node']->id }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <section class="card">
            <div class="card-header">
                <h2 class="text-sm font-semibold text-navy">Base & Recursive Case</h2>
            </div>

            <div class="card-body space-y-3 text-xs">
                <div class="rounded-lg bg-canvas px-3 py-2.5">
                    <p class="font-mono text-[11px] text-primary">base case</p>
                    <p class="mt-1 leading-relaxed text-ink">
                        Jika node <span class="font-mono">null</span> → kembalikan 0. Jika node adalah daun →
                        kembalikan 1 (untuk kedalaman).
                    </p>
                </div>

                <div class="rounded-lg bg-canvas px-3 py-2.5">
                    <p class="font-mono text-[11px] text-primary">recursive case</p>
                    <p class="mt-1 leading-relaxed text-ink">
                        Hitung nilai node saat ini, lalu panggil fungsi yang sama untuk setiap anak dan
                        jumlahkan hasilnya.
                    </p>
                </div>

                <p class="leading-relaxed text-muted">
                    Kedalaman rekursi sebanding dengan tinggi pohon (h). Untuk hierarki peternakan
                    yang dangkal, pendekatan ini aman dan mudah dibaca.
                </p>

                <table class="w-full text-left">
                    <tbody class="text-ink">
                        <tr class="border-t border-line"><td class="py-1.5">Waktu</td><td class="py-1.5 text-right font-mono">O(n)</td></tr>
                        <tr class="border-t border-line"><td class="py-1.5">Ruang (stack)</td><td class="py-1.5 text-right font-mono">O(h)</td></tr>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</div>
