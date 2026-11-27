<?php

namespace App\DataStructures;

/**
 * Singly Linked List native PHP.
 *
 * Dipakai untuk mengelola daftar jadwal pakan yang dinamis: penambahan dan
 * penghapusan di tengah daftar tidak perlu menggeser elemen seperti pada array.
 *
 * Kompleksitas: insert di akhir O(n) karena harus menelusuri sampai tail,
 * insert di posisi tertentu O(n), delete O(n), search O(n), traverse O(n).
 */
class LinkedList
{
    private ?LinkedListNode $head = null;

    private int $size = 0;

    /**
     * Menyisipkan nilai. Tanpa posisi -> tambah di akhir.
     * Posisi 0 -> jadi head baru.
     */
    public function insert(mixed $value, ?int $position = null): void
    {
        $node = new LinkedListNode($value);

        if ($position === null || $position >= $this->size) {
            $this->append($node);

            return;
        }

        if ($position <= 0) {
            $node->next = $this->head;
            $this->head = $node;
            $this->size++;

            return;
        }

        $previous = $this->nodeAt($position - 1);
        $node->next = $previous->next;
        $previous->next = $node;
        $this->size++;
    }

    public function delete(mixed $value): bool
    {
        $previous = null;
        $current = $this->head;

        while ($current !== null) {
            if ($current->value === $value) {
                if ($previous === null) {
                    $this->head = $current->next;
                } else {
                    $previous->next = $current->next;
                }

                $this->size--;

                return true;
            }

            $previous = $current;
            $current = $current->next;
        }

        return false;
    }

    public function deleteAt(int $position): bool
    {
        if ($position < 0 || $position >= $this->size) {
            return false;
        }

        if ($position === 0) {
            $this->head = $this->head?->next;
            $this->size--;

            return true;
        }

        $previous = $this->nodeAt($position - 1);
        $previous->next = $previous->next?->next;
        $this->size--;

        return true;
    }

    /**
     * @return int|null Posisi (0-based) atau null jika tidak ditemukan.
     */
    public function search(mixed $value): ?int
    {
        $current = $this->head;
        $index = 0;

        while ($current !== null) {
            if ($current->value === $value) {
                return $index;
            }

            $current = $current->next;
            $index++;
        }

        return null;
    }

    public function get(int $position): mixed
    {
        return $this->nodeAt($position)?->value;
    }

    /**
     * @return array<int, mixed>
     */
    public function traverse(): array
    {
        $result = [];
        $current = $this->head;

        while ($current !== null) {
            $result[] = $current->value;
            $current = $current->next;
        }

        return $result;
    }

    public function isEmpty(): bool
    {
        return $this->head === null;
    }

    public function size(): int
    {
        return $this->size;
    }

    public function clear(): void
    {
        $this->head = null;
        $this->size = 0;
    }

    private function append(LinkedListNode $node): void
    {
        if ($this->head === null) {
            $this->head = $node;
            $this->size++;

            return;
        }

        $last = $this->nodeAt($this->size - 1);
        $last->next = $node;
        $this->size++;
    }

    private function nodeAt(int $position): ?LinkedListNode
    {
        if ($position < 0 || $position >= $this->size) {
            return null;
        }

        $current = $this->head;
        $index = 0;

        while ($current !== null && $index < $position) {
            $current = $current->next;
            $index++;
        }

        return $current;
    }
}
