<?php

namespace App\Livewire\Lab;

use App\DataStructures\Tree;
use App\Services\FarmHierarchyService;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Lab — Tree')]
class TreeLab extends Component
{
    public string $newLabel = '';

    public string $parentId = 'root';

    public string $searchId = '';

    /** @var array<int, array{type: string, id?: string, parent?: string, label?: string}> */
    public array $operations = [];

    /** @var array<int, array{message: string, tone: string}> */
    public array $log = [];

    /** @var array<string, mixed>|null */
    public ?array $searchResult = null;

    public function insertNode(FarmHierarchyService $hierarchy): void
    {
        $this->validate([
            'newLabel' => ['required', 'string', 'min:2', 'max:60'],
            'parentId' => ['required', 'string'],
        ]);

        $tree = $this->buildTree($hierarchy);

        if ($tree->search($this->parentId) === null) {
            $this->record('Parent tidak ditemukan pada pohon saat ini.', 'warning');

            return;
        }

        $id = 'lab-'.Str::lower(Str::random(5));

        $this->operations[] = [
            'type' => 'insert',
            'id' => $id,
            'parent' => $this->parentId,
            'label' => $this->newLabel,
        ];

        $this->record("insert(parent: {$this->parentId}, id: {$id}) → node \"{$this->newLabel}\" ditambahkan.", 'success');
        $this->newLabel = '';
    }

    public function deleteNode(string $id, FarmHierarchyService $hierarchy): void
    {
        $this->operations[] = ['type' => 'delete', 'id' => $id];

        $this->record("delete(\"{$id}\") → node beserta subtree-nya dihapus dari pohon.", 'warning');
    }

    public function searchNode(FarmHierarchyService $hierarchy): void
    {
        $this->validate(['searchId' => ['required', 'string']], [
            'searchId.required' => 'Masukkan atau pilih ID node.',
        ]);

        $tree = $this->buildTree($hierarchy);
        $node = $tree->search($this->searchId);

        $this->searchResult = $node === null
            ? null
            : [
                'id' => $node->id,
                'label' => $node->label,
                'children' => count($node->children),
                'is_leaf' => $node->isLeaf(),
            ];

        $this->record(
            $node === null
                ? "search(\"{$this->searchId}\") → node tidak ditemukan."
                : "search(\"{$this->searchId}\") → ditemukan: {$node->label}.",
            $node === null ? 'warning' : 'success'
        );
    }

    public function resetLab(): void
    {
        $this->operations = [];
        $this->searchResult = null;
        $this->log = [];
        $this->record('Pohon dikembalikan ke kondisi data database.', 'neutral');
    }

    public function render(FarmHierarchyService $hierarchy)
    {
        $tree = $this->buildTree($hierarchy);

        return view('livewire.lab.tree', [
            'treeArray' => $tree->toArray(),
            'preorder' => array_map(fn ($node) => $node->label, $tree->preorder()),
            'postorder' => array_map(fn ($node) => $node->label, $tree->postorder()),
            'levelOrder' => array_map(fn ($node) => $node->label, $tree->traversal()),
            'depth' => $tree->depth(),
            'nodeCount' => $tree->count(),
            'options' => collect($tree->preorder())
                ->map(fn ($node) => ['id' => $node->id, 'label' => $node->label, 'depth' => $tree->depth($node)])
                ->values(),
        ]);
    }

    /**
     * Membangun ulang pohon dari database lalu memutar ulang operasi lab
     * sehingga perubahan tetap terlihat tanpa menyentuh data asli.
     */
    private function buildTree(FarmHierarchyService $hierarchy): Tree
    {
        $tree = $hierarchy->forUser(auth()->user());

        foreach ($this->operations as $operation) {
            if ($operation['type'] === 'insert') {
                if ($tree->search($operation['parent']) === null || $tree->search($operation['id']) !== null) {
                    continue;
                }

                $tree->insert($operation['parent'], $operation['id'], $operation['label'], ['type' => 'lab']);
            }

            if ($operation['type'] === 'delete') {
                $tree->delete($operation['id']);
            }
        }

        return $tree;
    }

    private function record(string $message, string $tone): void
    {
        array_unshift($this->log, ['message' => $message, 'tone' => $tone]);
        $this->log = array_slice($this->log, 0, 8);
    }
}
