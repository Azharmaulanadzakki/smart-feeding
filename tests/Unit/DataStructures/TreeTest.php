<?php

namespace Tests\Unit\DataStructures;

use App\DataStructures\Tree;
use PHPUnit\Framework\TestCase;

class TreeTest extends TestCase
{
    private function sampleTree(): Tree
    {
        $tree = new Tree;
        $tree->insert(null, 'root', 'Peternakan');
        $tree->insert('root', 'area-1', 'Area A');
        $tree->insert('root', 'area-2', 'Area B');
        $tree->insert('area-1', 'pond-1', 'Kolam A1');
        $tree->insert('area-1', 'pond-2', 'Kolam A2');
        $tree->insert('pond-1', 'device-1', 'ESP32-1');

        return $tree;
    }

    public function test_insert_builds_hierarchy(): void
    {
        $tree = $this->sampleTree();

        $this->assertSame(6, $tree->count());
        $this->assertSame('root', $tree->root()?->id);
        $this->assertCount(2, $tree->root()->children);
    }

    public function test_insert_requires_existing_parent(): void
    {
        $tree = new Tree;
        $tree->insert(null, 'root', 'Root');

        $this->expectException(\InvalidArgumentException::class);
        $tree->insert('tidak-ada', 'x', 'X');
    }

    public function test_insert_rejects_duplicate_id(): void
    {
        $tree = $this->sampleTree();

        $this->expectException(\InvalidArgumentException::class);
        $tree->insert('root', 'area-1', 'Duplikat');
    }

    public function test_search_finds_nested_node(): void
    {
        $tree = $this->sampleTree();

        $this->assertSame('Kolam A1', $tree->search('pond-1')?->label);
        $this->assertNull($tree->search('tidak-ada'));
    }

    public function test_preorder_visits_parent_before_children(): void
    {
        $tree = $this->sampleTree();

        $ids = array_map(fn ($node) => $node->id, $tree->preorder());

        $this->assertSame(['root', 'area-1', 'pond-1', 'device-1', 'pond-2', 'area-2'], $ids);
    }

    public function test_postorder_visits_children_before_parent(): void
    {
        $tree = $this->sampleTree();

        $ids = array_map(fn ($node) => $node->id, $tree->postorder());

        $this->assertSame('root', end($ids));
        $this->assertSame('device-1', $ids[0]);
    }

    public function test_level_order_traversal(): void
    {
        $tree = $this->sampleTree();

        $ids = array_map(fn ($node) => $node->id, $tree->traversal());

        $this->assertSame(['root', 'area-1', 'area-2', 'pond-1', 'pond-2', 'device-1'], $ids);
    }

    public function test_delete_removes_subtree(): void
    {
        $tree = $this->sampleTree();

        $this->assertTrue($tree->delete('area-1'));
        $this->assertNull($tree->search('pond-1'));
        $this->assertNull($tree->search('device-1'));
        $this->assertSame(2, $tree->count());
    }

    public function test_depth_and_to_array(): void
    {
        $tree = $this->sampleTree();

        $this->assertSame(4, $tree->depth());

        $array = $tree->toArray();
        $this->assertSame('root', $array['id']);
        $this->assertCount(2, $array['children']);
    }
}
