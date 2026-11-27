<?php

namespace Tests\Unit\DataStructures;

use App\DataStructures\LinkedList;
use PHPUnit\Framework\TestCase;

class LinkedListTest extends TestCase
{
    public function test_list_is_empty_when_created(): void
    {
        $list = new LinkedList;

        $this->assertTrue($list->isEmpty());
        $this->assertSame(0, $list->size());
        $this->assertSame([], $list->traverse());
        $this->assertNull($list->search('apa pun'));
    }

    public function test_insert_appends_nodes_in_order(): void
    {
        $list = new LinkedList;
        $list->insert('a');
        $list->insert('b');
        $list->insert('c');

        $this->assertSame(['a', 'b', 'c'], $list->traverse());
        $this->assertSame(3, $list->size());
    }

    public function test_insert_at_position_and_head(): void
    {
        $list = new LinkedList;
        $list->insert('b');
        $list->insert('c');
        $list->insert('a', 0);
        $list->insert('x', 2);

        $this->assertSame(['a', 'b', 'x', 'c'], $list->traverse());
    }

    public function test_delete_removes_node_and_updates_pointer(): void
    {
        $list = new LinkedList;
        $list->insert('a');
        $list->insert('b');
        $list->insert('c');

        $this->assertTrue($list->delete('b'));
        $this->assertSame(['a', 'c'], $list->traverse());
        $this->assertSame(2, $list->size());
        $this->assertFalse($list->delete('tidak-ada'));
    }

    public function test_delete_head(): void
    {
        $list = new LinkedList;
        $list->insert('a');
        $list->insert('b');

        $this->assertTrue($list->delete('a'));
        $this->assertSame(['b'], $list->traverse());
    }

    public function test_search_returns_index(): void
    {
        $list = new LinkedList;
        $list->insert('a');
        $list->insert('b');
        $list->insert('c');

        $this->assertSame(0, $list->search('a'));
        $this->assertSame(2, $list->search('c'));
        $this->assertNull($list->search('z'));
    }

    public function test_get_by_position(): void
    {
        $list = new LinkedList;
        $list->insert('a');
        $list->insert('b');

        $this->assertSame('a', $list->get(0));
        $this->assertSame('b', $list->get(1));
        $this->assertNull($list->get(5));
    }

    public function test_delete_at_position(): void
    {
        $list = new LinkedList;
        $list->insert('a');
        $list->insert('b');
        $list->insert('c');

        $this->assertTrue($list->deleteAt(1));
        $this->assertSame(['a', 'c'], $list->traverse());
        $this->assertFalse($list->deleteAt(9));
    }
}
