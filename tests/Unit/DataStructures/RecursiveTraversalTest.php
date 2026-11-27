<?php

namespace Tests\Unit\DataStructures;

use App\DataStructures\RecursiveTraversal;
use App\DataStructures\Tree;
use PHPUnit\Framework\TestCase;

class RecursiveTraversalTest extends TestCase
{
    private function tree(): Tree
    {
        $tree = new Tree;
        $tree->insert(null, 'farm', 'Peternakan', ['fish' => 0]);
        $tree->insert('farm', 'pond-1', 'Kolam 1', ['fish' => 1000]);
        $tree->insert('farm', 'pond-2', 'Kolam 2', ['fish' => 1500]);
        $tree->insert('pond-1', 'device-1', 'ESP32-1', ['fish' => 0]);

        return $tree;
    }

    public function test_count_nodes_includes_all_levels(): void
    {
        $recursive = new RecursiveTraversal;
        $tree = $this->tree();

        $this->assertSame(4, $recursive->countNodes($tree->root()));
        $this->assertSame(0, $recursive->countNodes(null));
    }

    public function test_max_depth(): void
    {
        $recursive = new RecursiveTraversal;
        $tree = $this->tree();

        $this->assertSame(3, $recursive->maxDepth($tree->root()));
        $this->assertSame(0, $recursive->maxDepth(null));
    }

    public function test_sum_with_value_resolver(): void
    {
        $recursive = new RecursiveTraversal;
        $tree = $this->tree();

        $total = $recursive->sum($tree->root(), fn ($node) => $node->data['fish'] ?? 0);

        $this->assertEqualsWithDelta(2500.0, $total, 0.001);
    }

    public function test_find_path_returns_route_from_root(): void
    {
        $recursive = new RecursiveTraversal;
        $tree = $this->tree();

        $this->assertSame(['farm', 'pond-1', 'device-1'], $recursive->findPath($tree->root(), 'device-1'));
        $this->assertNull($recursive->findPath($tree->root(), 'tidak-ada'));
    }

    public function test_traverse_with_depth(): void
    {
        $recursive = new RecursiveTraversal;
        $tree = $this->tree();

        $result = $recursive->traverseWithDepth($tree->root());

        $this->assertCount(4, $result);
        $this->assertSame(0, $result[0]['depth']);
        // Preorder: root(0), pond-1(1), device-1(2), pond-2(1).
        $this->assertSame(2, $result[2]['depth']);
    }
}
