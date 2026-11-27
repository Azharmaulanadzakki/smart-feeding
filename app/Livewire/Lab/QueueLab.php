<?php

namespace App\Livewire\Lab;

use App\DataStructures\Queue;
use App\Models\FeedCommand;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Lab — Queue')]
class QueueLab extends Component
{
    /** @var array<int, mixed> */
    public array $items = [];

    public string $value = '';

    /** @var array<int, array{message: string, tone: string}> */
    public array $log = [];

    public function mount(): void
    {
        $this->seedDemo();
    }

    public function enqueue(): void
    {
        $this->validate(['value' => ['required', 'string', 'max:60']]);

        $queue = $this->queue();
        $queue->enqueue($this->value);

        $this->items = $queue->display();
        $this->record("enqueue(\"{$this->value}\") → ukuran antrean: {$queue->size()}", 'success');
        $this->value = '';
    }

    public function dequeue(): void
    {
        $queue = $this->queue();
        $served = $queue->dequeue();

        $this->items = $queue->display();

        $served === null
            ? $this->record('dequeue() → antrean kosong.', 'warning')
            : $this->record("dequeue() → \"{$served}\" diproses lebih dulu (FIFO).", 'success');
    }

    public function clear(): void
    {
        $this->items = [];
        $this->record('clear() → antrean dikosongkan.', 'neutral');
    }

    public function seedDemo(): void
    {
        $this->items = [
            'Perintah #1 — Kolam A1 (500 g)',
            'Perintah #2 — Kolam A2 (750 g)',
            'Perintah #3 — Kolam B1 (250 g)',
        ];

        $this->record('Data contoh dimuat (3 elemen).', 'info');
    }

    /**
     * Memuat antrean nyata (perintah pending) ke dalam struktur Queue.
     */
    public function loadRealQueue(): void
    {
        $commands = FeedCommand::query()
            ->visibleTo(auth()->user())
            ->pending()
            ->with('pond:id,name')
            ->orderBy('queued_at')
            ->orderBy('id')
            ->limit(6)
            ->get();

        if ($commands->isEmpty()) {
            $this->record('Tidak ada perintah pending pada database.', 'warning');

            return;
        }

        $queue = new Queue;

        foreach ($commands as $command) {
            $queue->enqueue(sprintf(
                '#%d — %s (%s g)',
                $command->id,
                $command->pond?->name ?? 'Kolam',
                rtrim(rtrim((string) $command->amount_grams, '0'), '.')
            ));
        }

        $this->items = $queue->display();
        $this->record("{$commands->count()} perintah pending dimuat ke Queue sesuai urutan queued_at (FIFO).", 'info');
    }

    public function render()
    {
        $pendingCount = FeedCommand::query()
            ->visibleTo(auth()->user())
            ->pending()
            ->count();

        return view('livewire.lab.queue', [
            'isEmpty' => $this->items === [],
            'front' => $this->items[0] ?? null,
            'pendingCount' => $pendingCount,
        ]);
    }

    private function queue(): Queue
    {
        $queue = new Queue;

        foreach ($this->items as $item) {
            $queue->enqueue($item);
        }

        return $queue;
    }

    private function record(string $message, string $tone): void
    {
        array_unshift($this->log, ['message' => $message, 'tone' => $tone]);
        $this->log = array_slice($this->log, 0, 8);
    }
}
