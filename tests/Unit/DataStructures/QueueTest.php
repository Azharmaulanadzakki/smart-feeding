<?php

namespace Tests\Unit\DataStructures;

use App\DataStructures\Queue;
use PHPUnit\Framework\TestCase;

class QueueTest extends TestCase
{
    public function test_queue_is_empty_when_created(): void
    {
        $queue = new Queue;

        $this->assertTrue($queue->isEmpty());
        $this->assertSame(0, $queue->size());
        $this->assertNull($queue->front());
        $this->assertNull($queue->dequeue());
    }

    public function test_dequeue_follows_fifo_order(): void
    {
        $queue = new Queue;
        $queue->enqueue('perintah-1');
        $queue->enqueue('perintah-2');
        $queue->enqueue('perintah-3');

        $this->assertSame('perintah-1', $queue->dequeue());
        $this->assertSame('perintah-2', $queue->dequeue());
        $this->assertSame('perintah-3', $queue->dequeue());
        $this->assertTrue($queue->isEmpty());
    }

    public function test_front_returns_first_element_without_removing(): void
    {
        $queue = new Queue;
        $queue->enqueue('a');
        $queue->enqueue('b');

        $this->assertSame('a', $queue->front());
        $this->assertSame(2, $queue->size());
    }

    public function test_size_stays_correct_after_interleaved_operations(): void
    {
        $queue = new Queue;

        for ($i = 1; $i <= 5; $i++) {
            $queue->enqueue($i);
        }

        $queue->dequeue();
        $queue->dequeue();
        $queue->enqueue(6);

        $this->assertSame(4, $queue->size());
        $this->assertSame([3, 4, 5, 6], $queue->display());
    }

    public function test_queue_can_be_reused_after_becoming_empty(): void
    {
        $queue = new Queue;
        $queue->enqueue('a');
        $queue->dequeue();

        $queue->enqueue('b');

        $this->assertSame('b', $queue->front());
        $this->assertSame(1, $queue->size());
    }

    public function test_clear_empties_the_queue(): void
    {
        $queue = new Queue;
        $queue->enqueue('a');
        $queue->enqueue('b');
        $queue->clear();

        $this->assertTrue($queue->isEmpty());
        $this->assertSame([], $queue->display());
    }
}
