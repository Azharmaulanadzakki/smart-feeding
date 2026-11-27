<?php

namespace Tests\Unit\DataStructures;

use App\DataStructures\Stack;
use PHPUnit\Framework\TestCase;

class StackTest extends TestCase
{
    public function test_stack_is_empty_when_created(): void
    {
        $stack = new Stack;

        $this->assertTrue($stack->isEmpty());
        $this->assertSame(0, $stack->size());
        $this->assertNull($stack->peek());
        $this->assertNull($stack->pop());
    }

    public function test_push_and_pop_follow_lifo_order(): void
    {
        $stack = new Stack;
        $stack->push('pertama');
        $stack->push('kedua');
        $stack->push('ketiga');

        $this->assertSame(3, $stack->size());
        $this->assertSame('ketiga', $stack->pop());
        $this->assertSame('kedua', $stack->pop());
        $this->assertSame('pertama', $stack->pop());
        $this->assertTrue($stack->isEmpty());
    }

    public function test_peek_does_not_remove_element(): void
    {
        $stack = new Stack;
        $stack->push('jadwal-07');

        $this->assertSame('jadwal-07', $stack->peek());
        $this->assertSame(1, $stack->size());
    }

    public function test_display_returns_top_first(): void
    {
        $stack = new Stack;
        $stack->push('a');
        $stack->push('b');

        $this->assertSame(['b', 'a'], $stack->display());
        $this->assertSame(['a', 'b'], $stack->toArray());
    }

    public function test_clear_removes_all_elements(): void
    {
        $stack = new Stack;
        $stack->push(1);
        $stack->push(2);
        $stack->clear();

        $this->assertTrue($stack->isEmpty());
    }
}
