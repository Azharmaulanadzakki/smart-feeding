@php
    $labelOf = fn (string $key): string => $labels[$key] ?? $key;
@endphp

<div>
    <x-page-header title="Graph — Adjacency List" subtitle="Pemetaan lokasi peternakan dan jalur distribusi pakan.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Data Structure Lab', 'url' => route('lab.index')],
                ['label' => 'Graph'],
            ]" />
        </x-slot:breadcrumb>

        <x-slot:actions>
            <button type="button" wire:click="loadFromDatabase" class="btn-secondary">
                <x-icon name="refresh-cw" :size="16" />
                Muat Ulang dari Database
            </button>
        </x-slot:actions>
    </x-page-header>

    <div class="grid grid-cols-1 gap-4 xl:grid-cols-3">
        <div class="space-y-4">
            <section class="card">
                <div class="card-header">
                    <h2 class="text-sm font-semibold text-navy">addVertex / addEdge</h2>
                    <span class="font-mono text-[11px] text-muted">Graph</span>
                </div>

                <div class="card-body space-y-4">
                    <form wire:submit="addVertex" class="space-y-2">
                        <label for="vertex" class="label">Vertex Baru</label>
                        <div class="flex gap-2">
                            <input id="vertex" type="text" wire:model="vertex" class="input" placeholder="Gudang B">
                            <button type="submit" class="btn-secondary shrink-0">
                                <x-icon name="plus" :size="15" />
                            </button>
                        </div>
                        @error('vertex') <p class="error-text">{{ $message }}</p> @enderror
                    </form>

                    <form wire:submit="addEdge" class="space-y-2 border-t border-line pt-3">
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label for="from" class="label">Dari</label>
                                <select id="from" wire:model="from" class="select">
                                    <option value="">Pilih</option>
                                    @foreach ($vertices as $vertexKey)
                                        <option value="{{ $vertexKey }}">{{ $labelOf($vertexKey) }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label for="to" class="label">Ke</label>
                                <select id="to" wire:model="to" class="select">
                                    <option value="">Pilih</option>
                                    @foreach ($vertices as $vertexKey)
                                        <option value="{{ $vertexKey }}">{{ $labelOf($vertexKey) }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div>
                            <label for="weight" class="label">Jarak (km)</label>
                            <input id="weight" type="number" step="0.1" min="0.1" wire:model="weight" class="input">
                            @error('weight') <p class="error-text">{{ $message }}</p> @enderror
                        </div>

                        @error('from') <p class="error-text">{{ $message }}</p> @enderror
                        @error('to') <p class="error-text">{{ $message }}</p> @enderror

                        <button type="submit" class="btn-primary w-full">
                            <x-icon name="link" :size="15" />
                            addEdge()
                        </button>
                    </form>
                </div>
            </section>

            <section class="card">
                <div class="card-header">
                    <h2 class="text-sm font-semibold text-navy">Algoritma</h2>
                </div>

                <div class="card-body space-y-2">
                    <div>
                        <label for="start" class="label">Titik Awal</label>
                        <select id="start" wire:model="start" class="select">
                            <option value="">Pilih</option>
                            @foreach ($vertices as $vertexKey)
                                <option value="{{ $vertexKey }}">{{ $labelOf($vertexKey) }}</option>
                            @endforeach
                        </select>
                        @error('start') <p class="error-text">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="end" class="label">Titik Tujuan (Dijkstra)</label>
                        <select id="end" wire:model="end" class="select">
                            <option value="">Pilih</option>
                            @foreach ($vertices as $vertexKey)
                                <option value="{{ $vertexKey }}">{{ $labelOf($vertexKey) }}</option>
                            @endforeach
                        </select>
                        @error('end') <p class="error-text">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid grid-cols-3 gap-1.5 pt-1">
                        <button type="button" wire:click="runBfs" class="btn-secondary btn-sm">BFS</button>
                        <button type="button" wire:click="runDfs" class="btn-secondary btn-sm">DFS</button>
                        <button type="button" wire:click="runDijkstra" class="btn-primary btn-sm">Dijkstra</button>
                    </div>
                </div>
            </section>
        </div>

        <div class="space-y-4 xl:col-span-2">
            <section class="card">
                <div class="card-header">
                    <div>
                        <h2 class="text-sm font-semibold text-navy">Adjacency List</h2>
                        <p class="mt-0.5 text-xs text-muted">{{ $vertexCount }} vertex · {{ $edgeCount }} edge</p>
                    </div>
                </div>

                @if ($vertexCount === 0)
                    <x-empty-state icon="boxes" title="Graf kosong" description="Tambahkan vertex pertama atau muat ulang dari database." />
                @else
                    <div class="table-wrap thin-scroll">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Vertex</th>
                                    <th>Tetangga (bobot km)</th>
                                    <th class="text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($adjacency as $vertexKey => $neighbors)
                                    <tr wire:key="vertex-{{ $vertexKey }}">
                                        <td class="font-medium text-navy">{{ $labelOf($vertexKey) }}</td>
                                        <td>
                                            @if ($neighbors === [])
                                                <span class="text-xs text-muted">tidak ada edge</span>
                                            @else
                                                <div class="flex flex-wrap gap-1.5">
                                                    @foreach ($neighbors as $neighborKey => $weight)
                                                        <button
                                                            type="button"
                                                            wire:click="removeEdge('{{ $vertexKey }}', '{{ $neighborKey }}')"
                                                            wire:confirm="Hapus edge ini?"
                                                            class="inline-flex items-center gap-1 rounded-md border border-line px-2 py-0.5 text-xs text-ink transition-colors hover:border-danger/40 hover:text-danger"
                                                            title="Klik untuk menghapus edge"
                                                        >
                                                            {{ $labelOf($neighborKey) }}
                                                            <span class="font-mono text-[10px] text-muted">{{ $weight }}</span>
                                                        </button>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </td>
                                        <td class="text-right">
                                            <button
                                                type="button"
                                                wire:click="removeVertex('{{ $vertexKey }}')"
                                                wire:confirm="Hapus vertex beserta seluruh edge-nya?"
                                                class="btn-ghost btn-sm text-danger hover:bg-danger/10 hover:text-danger"
                                                title="Hapus vertex"
                                            >
                                                <x-icon name="trash-2" :size="14" />
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            @if ($resultTitle !== '')
                <section class="card border-primary/30">
                    <div class="card-header">
                        <h2 class="text-sm font-semibold text-navy">{{ $resultTitle }}</h2>
                        @if ($shortest)
                            <x-badge tone="info">
                                {{ $shortest['cost'] === null ? 'tidak ada jalur' : number_format($shortest['cost'], 2, ',', '.').' km' }}
                            </x-badge>
                        @endif
                    </div>

                    <div class="card-body">
                        @if ($traversal === [])
                            <p class="text-sm text-muted">Tidak ada vertex yang dapat dikunjungi.</p>
                        @else
                            <div class="flex flex-wrap items-center gap-1.5">
                                @foreach ($traversal as $vertexKey)
                                    <div class="flex items-center gap-1.5">
                                        <span class="rounded-md bg-primary-soft px-2.5 py-1 text-xs font-medium text-primary">
                                            {{ $labelOf($vertexKey) }}
                                        </span>

                                        @if (! $loop->last)
                                            <x-icon name="arrow-right" :size="13" class="text-muted" />
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </section>
            @endif

            <section class="card">
                <div class="card-header">
                    <h2 class="text-sm font-semibold text-navy">Log Operasi</h2>
                </div>

                <div class="card-body space-y-1.5">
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
            </section>
        </div>
    </div>

    <section class="card mt-4">
        <div class="card-header">
            <h2 class="text-sm font-semibold text-navy">Algoritma & Kompleksitas</h2>
            <span class="font-mono text-[11px] text-muted">Adjacency list + Priority Queue</span>
        </div>

        <div class="card-body grid grid-cols-1 gap-5 lg:grid-cols-3">
            <div class="space-y-2 text-xs leading-relaxed text-muted lg:col-span-2">
                <p>
                    Graph disimpan sebagai <span class="font-medium text-ink">adjacency list</span>:
                    setiap vertex memiliki daftar tetangga beserta bobot jaraknya. Representasi ini hemat memori
                    untuk graph jarang (sparse), seperti jaringan kolam dan gudang pakan.
                </p>

                <p>
                    <span class="font-medium text-ink">BFS</span> menelusuri level per level memakai Queue,
                    <span class="font-medium text-ink">DFS</span> menelusuri sedalam mungkin memakai Stack,
                    sedangkan <span class="font-medium text-ink">Dijkstra</span> memakai priority queue untuk
                    menemukan jalur dengan total jarak terkecil.
                </p>
            </div>

            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="text-[10px] uppercase tracking-wide text-muted">
                        <th class="pb-1">Algoritma</th>
                        <th class="pb-1 text-right">Kompleksitas</th>
                    </tr>
                </thead>
                <tbody class="text-ink">
                    <tr class="border-t border-line"><td class="py-1.5">addVertex</td><td class="py-1.5 text-right font-mono">O(1)</td></tr>
                    <tr class="border-t border-line"><td class="py-1.5">addEdge</td><td class="py-1.5 text-right font-mono">O(1)</td></tr>
                    <tr class="border-t border-line"><td class="py-1.5">BFS / DFS</td><td class="py-1.5 text-right font-mono">O(V+E)</td></tr>
                    <tr class="border-t border-line"><td class="py-1.5">Dijkstra</td><td class="py-1.5 text-right font-mono">O((V+E) log V)</td></tr>
                </tbody>
            </table>
        </div>
    </section>
</div>
