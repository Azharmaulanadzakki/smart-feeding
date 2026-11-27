<?php

namespace App\DataStructures;

/**
 * Node untuk singly linked list.
 *
 * Setiap node menyimpan nilai dan satu referensi ke node berikutnya.
 */
class LinkedListNode
{
    public ?LinkedListNode $next = null;

    public function __construct(public mixed $value) {}
}
