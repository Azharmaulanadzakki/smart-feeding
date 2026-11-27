<?php

namespace App\DataStructures;

/**
 * Node pohon n-ary (boleh lebih dari dua anak).
 * Dipakai memodelkan hierarki: Peternakan -> Area -> Kolam -> Perangkat.
 */
class TreeNode
{
    /** @var array<int, TreeNode> */
    public array $children = [];

    public function __construct(
        public string $id,
        public string $label,
        public mixed $data = null,
    ) {}

    public function addChild(TreeNode $child): void
    {
        $this->children[] = $child;
    }

    public function removeChild(string $id): bool
    {
        foreach ($this->children as $index => $child) {
            if ($child->id === $id) {
                array_splice($this->children, $index, 1);

                return true;
            }
        }

        return false;
    }

    public function isLeaf(): bool
    {
        return $this->children === [];
    }
}
