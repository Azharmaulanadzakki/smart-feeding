<?php

namespace App\DataStructures;

/**
 * Queue (FIFO) berbasis array dengan pointer head/tail.
 *
 * Dipakai sebagai antrean perintah pemberian pakan: perintah yang masuk
 * lebih dulu harus dieksekusi lebih dulu.
 *
 * Kompleksitas: enqueue O(1), dequeue O(1) amortized, front O(1), display O(n).
 */
class Queue
{
    /** @var array<int, mixed> */
    private array $items = [];

    private int $head = 0;

    private int $tail = 0;

    public function enqueue(mixed $item): void
    {
        $this->items[$this->tail] = $item;
        $this->tail++;
    }

    /**
     * Mengambil elemen paling depan dan mengeluarkannya dari antrean.
     */
    public function dequeue(): mixed
    {
        if ($this->isEmpty()) {
            return null;
        }

        $value = $this->items[$this->head];
        unset($this->items[$this->head]);
        $this->head++;

        if ($this->head === $this->tail) {
            $this->reset();
        }

        return $value;
    }

    /**
     * Melihat elemen paling depan tanpa mengeluarkannya.
     */
    public function front(): mixed
    {
        return $this->isEmpty() ? null : $this->items[$this->head];
    }

    public function isEmpty(): bool
    {
        return $this->head === $this->tail;
    }

    public function size(): int
    {
        return $this->tail - $this->head;
    }

    /**
     * Urutan tampilan: depan -> belakang.
     *
     * @return array<int, mixed>
     */
    public function display(): array
    {
        $result = [];

        for ($index = $this->head; $index < $this->tail; $index++) {
            $result[] = $this->items[$index];
        }

        return $result;
    }

    public function clear(): void
    {
        $this->reset();
    }

    private function reset(): void
    {
        $this->items = [];
        $this->head = 0;
        $this->tail = 0;
    }
}
