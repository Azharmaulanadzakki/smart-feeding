<?php

namespace App\DataStructures;

/**
 * Kumpulan algoritma rekursif untuk menelusuri hierarki peternakan.
 *
 * Setiap fungsi memiliki base case (node kosong / daun) dan recursive case
 * (memanggil dirinya untuk setiap anak node).
 *
 * Kompleksitas: O(n) untuk seluruh operasi, dengan O(h) stack call (h = kedalaman).
 */
class RecursiveTraversal
{
    /**
     * Base case: node null -> 0.
     * Recursive case: 1 + jumlah node pada seluruh anak.
     */
    public function countNodes(?TreeNode $node): int
    {
        if ($node === null) {
            return 0;
        }

        $total = 1;

        foreach ($node->children as $child) {
            $total += $this->countNodes($child);
        }

        return $total;
    }

    /**
     * Base case: node null -> 0.
     * Recursive case: nilai node + total nilai anak-anaknya.
     */
    public function sum(?TreeNode $node, callable $valueResolver): float
    {
        if ($node === null) {
            return 0.0;
        }

        $total = (float) $valueResolver($node);

        foreach ($node->children as $child) {
            $total += $this->sum($child, $valueResolver);
        }

        return $total;
    }

    /**
     * Base case: node null -> 0, daun -> 1.
     * Recursive case: 1 + kedalaman maksimum anak.
     */
    public function maxDepth(?TreeNode $node): int
    {
        if ($node === null) {
            return 0;
        }

        if ($node->isLeaf()) {
            return 1;
        }

        $max = 0;

        foreach ($node->children as $child) {
            $max = max($max, $this->maxDepth($child));
        }

        return $max + 1;
    }

    /**
     * Base case: node null -> null, node cocok -> jalur saat ini.
     * Recursive case: telusuri setiap anak sambil membawa jalur.
     *
     * @param  array<int, string>  $path
     * @return array<int, string>|null
     */
    public function findPath(?TreeNode $node, string $targetId, array $path = []): ?array
    {
        if ($node === null) {
            return null;
        }

        $path[] = $node->id;

        if ($node->id === $targetId) {
            return $path;
        }

        foreach ($node->children as $child) {
            $found = $this->findPath($child, $targetId, $path);

            if ($found !== null) {
                return $found;
            }
        }

        return null;
    }

    /**
     * Preorder rekursif dengan kedalaman tiap node (untuk indentasi UI).
     *
     * @return array<int, array{node: TreeNode, depth: int}>
     */
    public function traverseWithDepth(?TreeNode $node, int $depth = 0): array
    {
        if ($node === null) {
            return [];
        }

        $result = [['node' => $node, 'depth' => $depth]];

        foreach ($node->children as $child) {
            $result = array_merge($result, $this->traverseWithDepth($child, $depth + 1));
        }

        return $result;
    }
}
