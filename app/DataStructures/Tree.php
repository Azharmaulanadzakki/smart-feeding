<?php

namespace App\DataStructures;

/**
 * Tree n-ary native PHP (bukan sekadar kolom parent_id di database).
 *
 * Dipakai memodelkan hierarki peternakan -> area -> kolam -> perangkat.
 *
 * Kompleksitas: insert O(1) dengan index bantu, search O(n) rekursif,
 * preorder/postorder O(n), traversal level-order O(n).
 */
class Tree
{
    private ?TreeNode $root = null;

    /** @var array<string, TreeNode> */
    private array $index = [];

    public function __construct(?TreeNode $root = null)
    {
        if ($root !== null) {
            $this->root = $root;
            $this->index[$root->id] = $root;
        }
    }

    public function root(): ?TreeNode
    {
        return $this->root;
    }

    /**
     * Menambahkan node sebagai anak dari $parentId.
     * Jika pohon kosong, node pertama otomatis menjadi root.
     */
    public function insert(?string $parentId, string $id, string $label, mixed $data = null): TreeNode
    {
        $node = new TreeNode($id, $label, $data);

        if ($this->root === null) {
            $this->root = $node;
            $this->index[$id] = $node;

            return $node;
        }

        $parent = $parentId !== null ? ($this->index[$parentId] ?? null) : null;

        if ($parent === null) {
            throw new \InvalidArgumentException("Parent node [{$parentId}] tidak ditemukan.");
        }

        if (isset($this->index[$id])) {
            throw new \InvalidArgumentException("Node [{$id}] sudah ada di dalam pohon.");
        }

        $parent->addChild($node);
        $this->index[$id] = $node;

        return $node;
    }

    /**
     * Menghapus node beserta seluruh subtree-nya.
     */
    public function delete(string $id): bool
    {
        if ($this->root === null) {
            return false;
        }

        if ($this->root->id === $id) {
            $this->root = null;
            $this->index = [];

            return true;
        }

        $parent = $this->findParent($this->root, $id);

        if ($parent === null) {
            return false;
        }

        $removed = $parent->removeChild($id);

        if ($removed) {
            $this->forgetSubtree($id);
        }

        return $removed;
    }

    /**
     * Pencarian rekursif berdasarkan id.
     */
    public function search(string $id, ?TreeNode $node = null): ?TreeNode
    {
        $node ??= $this->root;

        if ($node === null) {
            return null;
        }

        if ($node->id === $id) {
            return $node;
        }

        foreach ($node->children as $child) {
            $found = $this->search($id, $child);

            if ($found !== null) {
                return $found;
            }
        }

        return null;
    }

    /**
     * @return array<int, TreeNode>
     */
    public function preorder(?TreeNode $node = null): array
    {
        $node ??= $this->root;

        if ($node === null) {
            return [];
        }

        $result = [$node];

        foreach ($node->children as $child) {
            $result = array_merge($result, $this->preorder($child));
        }

        return $result;
    }

    /**
     * @return array<int, TreeNode>
     */
    public function postorder(?TreeNode $node = null): array
    {
        $node ??= $this->root;

        if ($node === null) {
            return [];
        }

        $result = [];

        foreach ($node->children as $child) {
            $result = array_merge($result, $this->postorder($child));
        }

        $result[] = $node;

        return $result;
    }

    /**
     * Traversal level-order (BFS) memakai queue sederhana.
     *
     * @return array<int, TreeNode>
     */
    public function traversal(): array
    {
        if ($this->root === null) {
            return [];
        }

        $result = [];
        $queue = new Queue;
        $queue->enqueue($this->root);

        while (! $queue->isEmpty()) {
            /** @var TreeNode $node */
            $node = $queue->dequeue();
            $result[] = $node;

            foreach ($node->children as $child) {
                $queue->enqueue($child);
            }
        }

        return $result;
    }

    public function depth(?TreeNode $node = null): int
    {
        $node ??= $this->root;

        if ($node === null) {
            return 0;
        }

        $max = 0;

        foreach ($node->children as $child) {
            $max = max($max, $this->depth($child));
        }

        return $max + 1;
    }

    public function count(): int
    {
        return count($this->index);
    }

    /**
     * Representasi bersarang untuk visualisasi di UI.
     *
     * @return array<string, mixed>|null
     */
    public function toArray(?TreeNode $node = null): ?array
    {
        $node ??= $this->root;

        if ($node === null) {
            return null;
        }

        return [
            'id' => $node->id,
            'label' => $node->label,
            'data' => $node->data,
            'children' => array_map(fn (TreeNode $child) => $this->toArray($child), $node->children),
        ];
    }

    private function findParent(TreeNode $node, string $id): ?TreeNode
    {
        foreach ($node->children as $child) {
            if ($child->id === $id) {
                return $node;
            }

            $found = $this->findParent($child, $id);

            if ($found !== null) {
                return $found;
            }
        }

        return null;
    }

    private function forgetSubtree(string $id): void
    {
        $node = $this->index[$id] ?? null;

        if ($node === null) {
            return;
        }

        foreach ($node->children as $child) {
            $this->forgetSubtree($child->id);
        }

        unset($this->index[$id]);
    }
}
