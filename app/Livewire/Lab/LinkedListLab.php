<?php

namespace App\Livewire\Lab;

use App\DataStructures\LinkedList;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Lab — Linked List')]
class LinkedListLab extends Component
{
    /** @var array<int, string> */
    public array $nodes = [];

    public string $value = '';

    public string $position = '';

    public string $searchTerm = '';

    public ?int $searchIndex = null;

    public bool $searchPerformed = false;

    /** @var array<int, array{message: string, tone: string}> */
    public array $log = [];

    public function mount(): void
    {
        $this->seedDemo();
    }

    public function insert(): void
    {
        $this->validate([
            'value' => ['required', 'string', 'max:60'],
            'position' => ['nullable', 'integer', 'min:0', 'max:100'],
        ]);

        $list = $this->list();
        $position = $this->position === '' ? null : (int) $this->position;

        $list->insert($this->value, $position);
        $this->nodes = $list->traverse();

        $this->record(
            $position === null
                ? "insert(\"{$this->value}\") → ditambahkan di akhir, size: {$list->size()}"
                : "insert(\"{$this->value}\", {$position}) → size: {$list->size()}",
            'success'
        );

        $this->value = '';
        $this->position = '';
    }

    public function deleteNode(): void
    {
        $this->validate(['value' => ['required', 'string', 'max:60']]);

        $list = $this->list();
        $deleted = $list->delete($this->value);

        $this->nodes = $list->traverse();

        $deleted
            ? $this->record("delete(\"{$this->value}\") → node dihapus, pointer diperbarui.", 'success')
            : $this->record("delete(\"{$this->value}\") → node tidak ditemukan.", 'warning');

        $this->value = '';
    }

    public function search(): void
    {
        $this->validate(['searchTerm' => ['required', 'string', 'max:60']]);

        $list = $this->list();

        $this->searchIndex = $list->search($this->searchTerm);
        $this->searchPerformed = true;

        $this->record(
            $this->searchIndex === null
                ? "search(\"{$this->searchTerm}\") → tidak ditemukan (null)."
                : "search(\"{$this->searchTerm}\") → ditemukan pada indeks {$this->searchIndex}.",
            $this->searchIndex === null ? 'warning' : 'success'
        );
    }

    public function clear(): void
    {
        $this->nodes = [];
        $this->searchIndex = null;
        $this->searchPerformed = false;
        $this->record('clear() → head di-set null, list kosong.', 'neutral');
    }

    public function seedDemo(): void
    {
        $this->nodes = [
            'Jadwal 07:00',
            'Jadwal 12:00',
            'Jadwal 17:00',
            'Jadwal 21:00',
        ];

        $this->record('Data contoh dimuat (4 node).', 'info');
    }

    public function render()
    {
        return view('livewire.lab.linked-list', [
            'isEmpty' => $this->nodes === [],
            'size' => count($this->nodes),
        ]);
    }

    private function list(): LinkedList
    {
        $list = new LinkedList;

        foreach ($this->nodes as $node) {
            $list->insert($node);
        }

        return $list;
    }

    private function record(string $message, string $tone): void
    {
        array_unshift($this->log, ['message' => $message, 'tone' => $tone]);
        $this->log = array_slice($this->log, 0, 8);
    }
}
