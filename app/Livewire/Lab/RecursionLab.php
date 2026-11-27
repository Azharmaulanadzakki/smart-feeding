<?php

namespace App\Livewire\Lab;

use App\DataStructures\RecursiveTraversal;
use App\Services\FarmHierarchyService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Lab — Rekursif')]
class RecursionLab extends Component
{
    public string $targetId = '';

    /** @var array<string, mixed>|null */
    public ?array $result = null;

    public function countNodes(FarmHierarchyService $hierarchy, RecursiveTraversal $recursive): void
    {
        $tree = $hierarchy->forUser(auth()->user());
        $count = $recursive->countNodes($tree->root());

        $this->result = [
            'title' => 'countNodes()',
            'value' => $count.' node',
            'detail' => 'Base case: node null → 0. Recursive case: 1 + jumlah node seluruh anak.',
        ];
    }

    public function maxDepth(FarmHierarchyService $hierarchy, RecursiveTraversal $recursive): void
    {
        $tree = $hierarchy->forUser(auth()->user());

        $this->result = [
            'title' => 'maxDepth()',
            'value' => $recursive->maxDepth($tree->root()).' level',
            'detail' => 'Base case: daun → 1. Recursive case: 1 + kedalaman maksimum anak.',
        ];
    }

    public function sumFish(FarmHierarchyService $hierarchy, RecursiveTraversal $recursive): void
    {
        $tree = $hierarchy->forUser(auth()->user());

        $total = $recursive->sum($tree->root(), fn ($node) => $node->data['fish'] ?? 0);

        $this->result = [
            'title' => 'sum(total ikan)',
            'value' => number_format($total, 0, ',', '.').' ekor',
            'detail' => 'Nilai setiap node dijumlahkan secara rekursif dari akar sampai daun.',
        ];
    }

    public function findPath(FarmHierarchyService $hierarchy, RecursiveTraversal $recursive): void
    {
        $this->validate(['targetId' => ['required', 'string']], [
            'targetId.required' => 'Pilih node tujuan terlebih dahulu.',
        ]);

        $tree = $hierarchy->forUser(auth()->user());
        $path = $recursive->findPath($tree->root(), $this->targetId);

        $labels = [];

        if ($path !== null) {
            foreach ($path as $id) {
                $labels[] = $tree->search($id)?->label ?? $id;
            }
        }

        $this->result = [
            'title' => 'findPath("'.$this->targetId.'")',
            'value' => $path === null ? 'Jalur tidak ditemukan' : implode(' → ', $labels),
            'detail' => 'Base case: node cocok → kembalikan jalur. Recursive case: telusuri anak sambil membawa jalur.',
        ];
    }

    public function render(FarmHierarchyService $hierarchy, RecursiveTraversal $recursive)
    {
        $tree = $hierarchy->forUser(auth()->user());

        return view('livewire.lab.recursion', [
            'treeArray' => $tree->toArray(),
            'flatNodes' => $recursive->traverseWithDepth($tree->root()),
            'nodeCount' => $recursive->countNodes($tree->root()),
            'depth' => $recursive->maxDepth($tree->root()),
            'options' => collect($tree->preorder())
                ->reject(fn ($node) => $node->id === 'root')
                ->map(fn ($node) => ['id' => $node->id, 'label' => $node->label])
                ->values(),
        ]);
    }
}
