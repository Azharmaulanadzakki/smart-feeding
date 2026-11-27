<div>
    <x-page-header title="Tree — Hierarki n-ary" subtitle="Peternakan → area → kolam → perangkat.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Data Structure Lab', 'url' => route('lab.index')],
                ['label' => 'Tree'],
            ]" />
        </x-slot:breadcrumb>

        <x-slot:actions>
            <button type="button" wire:click="resetLab" class="btn-secondary">
                <x-icon name="refresh-cw" :size="16" />
                Reset Lab
            </button>
        </x-slot:actions>
    </x-page-header>

    <div class="grid grid-cols-1 gap-4 xl:grid-cols-3">
        <div class="space-y-4">
            <section class="card">
                <div class="card-header">
                    <h2 class="text-sm font-semibold text-navy">insert()</h2>
                    <span class="font-mono text-[11px] text-muted">Tree</span>
                </div>

                <form wire:submit="insertNode" class="card-body space-y-3">
                    <div>
                        <label for="newLabel" class="label">Label Node</label>
                        <input id="newLabel" type="text" wire:model="newLabel" class="input" placeholder="Contoh: Kolam Lab-1">
                        @error('newLabel') <p class="error-text">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="parentId" class="label">Parent</label>
                        <select id="parentId" wire:model="parentId" class="select">
                            @foreach ($options as $option)
                                <option value="{{ $option['id'] }}">{{ $option['label'] }}</option>
                            @endforeach
                        </select>
                        @error('parentId') <p class="error-text">{{ $message }}</p> @enderror
                    </div>

                    <button type="submit" class="btn-primary w-full">
                        <x-icon name="plus" :size="15" />
                        Simpan ke pohon lab
                    </button>

                    <p class="text-[11px] leading-relaxed text-muted">
                        Node baru hanya hidup di memori lab (tidak menulis ke database).
                    </p>
                </form>
            </section>

            <section class="card">
                <div class="card-header">
                    <h2 class="text-sm font-semibold text-navy">search()</h2>
                </div>

                <form wire:submit="searchNode" class="card-body space-y-3">
                    <div>
                        <label for="searchId" class="label">ID Node</label>
                        <input id="searchId" type="text" wire:model="searchId" class="input font-mono" placeholder="pond-1">
                        @error('searchId') <p class="error-text">{{ $message }}</p> @enderror
                    </div>

                    <button type="submit" class="btn-secondary w-full">
                        <x-icon name="search" :size="15" />
                        Cari node
                    </button>

                    @if ($searchResult)
                        <div class="rounded-lg bg-success/5 px-3 py-2 text-xs text-success">
                            <p class="font-medium">{{ $searchResult['label'] }}</p>
                            <p class="mt-0.5">
                                {{ $searchResult['children'] }} anak ·
                                {{ $searchResult['is_leaf'] ? 'leaf' : 'internal node' }}
                            </p>
                        </div>
                    @endif
                </form>
            </section>
        </div>

        <section class="card xl:col-span-2">
            <div class="card-header">
                <div>
                    <h2 class="text-sm font-semibold text-navy">Struktur Pohon</h2>
                    <p class="mt-0.5 text-xs text-muted">{{ $nodeCount }} node · kedalaman {{ $depth }}</p>
                </div>

                <span class="text-xs text-muted">{{ count($operations) }} operasi lab</span>
            </div>

            <div class="card-body">
                @if ($treeArray === null)
                    <x-empty-state icon="network" title="Pohon kosong" />
                @else
                    <ul class="text-sm">
                        <x-tree-node :node="$treeArray" />
                    </ul>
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
                            <p class="text-xs text-muted">Belum ada operasi lab.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </section>
    </div>

    <div class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-3">
        <section class="card">
            <div class="card-header"><h2 class="text-sm font-semibold text-navy">preorder()</h2></div>
            <div class="card-body">
                <p class="text-xs leading-relaxed text-muted">
                    {{ implode(' → ', array_slice($preorder, 0, 14)) }}{{ count($preorder) > 14 ? ' …' : '' }}
                </p>
            </div>
        </section>

        <section class="card">
            <div class="card-header"><h2 class="text-sm font-semibold text-navy">postorder()</h2></div>
            <div class="card-body">
                <p class="text-xs leading-relaxed text-muted">
                    {{ implode(' → ', array_slice($postorder, 0, 14)) }}{{ count($postorder) > 14 ? ' …' : '' }}
                </p>
            </div>
        </section>

        <section class="card">
            <div class="card-header"><h2 class="text-sm font-semibold text-navy">traversal() — level order</h2></div>
            <div class="card-body">
                <p class="text-xs leading-relaxed text-muted">
                    {{ implode(' → ', array_slice($levelOrder, 0, 14)) }}{{ count($levelOrder) > 14 ? ' …' : '' }}
                </p>
            </div>
        </section>
    </div>

    <section class="card mt-4">
        <div class="card-header">
            <h2 class="text-sm font-semibold text-navy">Algoritma & Kompleksitas</h2>
        </div>

        <div class="card-body grid grid-cols-1 gap-5 lg:grid-cols-3">
            <p class="text-xs leading-relaxed text-muted lg:col-span-2">
                Tree diimplementasikan sebagai node n-ary dengan daftar anak (<span class="font-mono text-ink">children[]</span>),
                bukan sekadar kolom <span class="font-mono text-ink">parent_id</span> di database. Struktur ini dibangun
                dari data relasional oleh <span class="font-mono text-ink">FarmHierarchyService</span>, lalu ditelusuri
                dengan preorder, postorder, dan level-order.
            </p>

            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="text-[10px] uppercase tracking-wide text-muted">
                        <th class="pb-1">Operasi</th>
                        <th class="pb-1 text-right">Kompleksitas</th>
                    </tr>
                </thead>
                <tbody class="text-ink">
                    <tr class="border-t border-line"><td class="py-1.5">insert()</td><td class="py-1.5 text-right font-mono">O(1)</td></tr>
                    <tr class="border-t border-line"><td class="py-1.5">search()</td><td class="py-1.5 text-right font-mono">O(n)</td></tr>
                    <tr class="border-t border-line"><td class="py-1.5">delete()</td><td class="py-1.5 text-right font-mono">O(n)</td></tr>
                    <tr class="border-t border-line"><td class="py-1.5">traversal()</td><td class="py-1.5 text-right font-mono">O(n)</td></tr>
                </tbody>
            </table>
        </div>
    </section>
</div>
