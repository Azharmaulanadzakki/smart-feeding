<?php

namespace App\Livewire\Lab;

use App\DataStructures\Stack;
use App\Models\FeedingSchedule;
use App\Models\ScheduleRevision;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Lab — Stack')]
class StackLab extends Component
{
    /** @var array<int, mixed> */
    public array $items = [];

    public string $value = '';

    /** @var array<int, array{message: string, tone: string}> */
    public array $log = [];

    public ?string $peeked = null;

    public function mount(): void
    {
        $this->seedDemo();
    }

    public function push(): void
    {
        $this->validate(['value' => ['required', 'string', 'max:60']]);

        $stack = $this->stack();
        $stack->push($this->value);

        $this->items = $stack->toArray();
        $this->record("push(\"{$this->value}\") → ukuran stack: {$stack->size()}", 'success');
        $this->value = '';
    }

    public function pop(): void
    {
        $stack = $this->stack();
        $popped = $stack->pop();

        $this->items = $stack->toArray();

        $popped === null
            ? $this->record('pop() → stack kosong, tidak ada yang dihapus.', 'warning')
            : $this->record("pop() → \"{$popped}\" dikeluarkan dari top.", 'success');
    }

    public function peek(): void
    {
        $stack = $this->stack();
        $this->peeked = $stack->peek();

        $this->record(
            $this->peeked === null ? 'peek() → stack kosong.' : "peek() → top saat ini: \"{$this->peeked}\".",
            $this->peeked === null ? 'warning' : 'info'
        );
    }

    public function clear(): void
    {
        $this->items = [];
        $this->peeked = null;
        $this->record('clear() → seluruh elemen dihapus.', 'neutral');
    }

    public function seedDemo(): void
    {
        $this->items = [
            'Jadwal 07:00 — 500 g',
            'Jadwal 12:00 — 500 g',
            'Jadwal 17:00 — 750 g',
        ];

        $this->record('Data contoh dimuat (3 elemen).', 'info');
    }

    public function render()
    {
        // Ambil jadwal yang benar-benar memiliki revisi agar penerapan Stack terlihat.
        $visibleScheduleIds = FeedingSchedule::query()
            ->visibleTo(auth()->user())
            ->pluck('id');

        $latestRevision = ScheduleRevision::query()
            ->whereIn('feeding_schedule_id', $visibleScheduleIds)
            ->latest('id')
            ->first();

        $latestSchedule = $latestRevision?->schedule()->with('pond:id,name')->first();

        $revisions = $latestSchedule?->revisions()
            ->with('user:id,name')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get() ?? collect();

        return view('livewire.lab.stack', [
            'isEmpty' => $this->items === [],
            'top' => $this->items === [] ? null : $this->items[array_key_last($this->items)],
            'latestSchedule' => $latestSchedule,
            'revisions' => $revisions,
        ]);
    }

    private function stack(): Stack
    {
        $stack = new Stack;

        foreach ($this->items as $item) {
            $stack->push($item);
        }

        return $stack;
    }

    private function record(string $message, string $tone): void
    {
        array_unshift($this->log, ['message' => $message, 'tone' => $tone]);
        $this->log = array_slice($this->log, 0, 8);
    }
}
