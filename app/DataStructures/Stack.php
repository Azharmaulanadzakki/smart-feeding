<?php

namespace App\DataStructures;

/**
 * Stack (LIFO) berbasis array native PHP.
 *
 * Dipakai untuk riwayat perubahan jadwal & fitur Undo: perubahan terakhir
 * harus dibatalkan lebih dulu sebelum perubahan sebelumnya.
 *
 * Kompleksitas: push O(1) amortized, pop O(1), peek O(1), display O(n).
 */
class Stack
{
    /** @var array<int, mixed> */
    private array $items = [];

    public function push(mixed $item): void
    {
        $this->items[] = $item;
    }

    /**
     * Mengambil elemen teratas dan menghapusnya dari stack.
     */
    public function pop(): mixed
    {
        if ($this->isEmpty()) {
            return null;
        }

        return array_pop($this->items);
    }

    /**
     * Melihat elemen teratas tanpa menghapusnya.
     */
    public function peek(): mixed
    {
        if ($this->isEmpty()) {
            return null;
        }

        return $this->items[array_key_last($this->items)];
    }

    public function isEmpty(): bool
    {
        return $this->items === [];
    }

    public function size(): int
    {
        return count($this->items);
    }

    /**
     * Urutan tampilan: elemen teratas lebih dulu (top -> bottom).
     *
     * @return array<int, mixed>
     */
    public function display(): array
    {
        return array_reverse($this->items);
    }

    /**
     * Urutan penyimpanan asli (bottom -> top).
     *
     * @return array<int, mixed>
     */
    public function toArray(): array
    {
        return $this->items;
    }

    public function clear(): void
    {
        $this->items = [];
    }
}
