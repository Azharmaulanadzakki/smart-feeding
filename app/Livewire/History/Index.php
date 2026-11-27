<?php

namespace App\Livewire\History;

use App\Enums\FeedingStatus;
use App\Models\FeedingLog;
use App\Models\Pond;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Riwayat Pakan')]
class Index extends Component
{
    use WithPagination;

    #[Url(as: 'q', history: true)]
    public string $search = '';

    #[Url(history: true)]
    public string $pond = '';

    #[Url(history: true)]
    public string $status = '';

    #[Url(history: true)]
    public string $from = '';

    #[Url(history: true)]
    public string $to = '';

    #[Url(history: true)]
    public string $sortDirection = 'desc';

    public int $perPage = 15;

    public function mount(): void
    {
        $this->pond = (string) request()->query('pond', '');
        $this->from = $this->from !== '' ? $this->from : today()->subDays(29)->toDateString();
        $this->to = $this->to !== '' ? $this->to : today()->toDateString();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedPond(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function updatedFrom(): void
    {
        $this->resetPage();
    }

    public function updatedTo(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset('search', 'pond', 'status');
        $this->from = today()->subDays(29)->toDateString();
        $this->to = today()->toDateString();
        $this->resetPage();
    }

    public function render()
    {
        $query = FeedingLog::query()
            ->visibleTo(auth()->user())
            ->with(['pond:id,name,farm_id', 'pond.farm:id,name', 'device:id,device_code'])
            ->when($this->search !== '', function ($query) {
                $term = trim($this->search);

                $query->where(function ($query) use ($term) {
                    $query->where('notes', 'like', $term.'%')
                        ->orWhereHas('pond', fn ($pondQuery) => $pondQuery->where('name', 'like', $term.'%'))
                        ->orWhereHas('device', fn ($deviceQuery) => $deviceQuery->where('device_code', 'like', $term.'%'));
                });
            })
            ->when($this->pond !== '', fn ($query) => $query->where('pond_id', (int) $this->pond))
            ->when($this->status !== '', fn ($query) => $query->where('status', $this->status))
            ->when($this->from !== '', fn ($query) => $query->whereDate('fed_at', '>=', $this->from))
            ->when($this->to !== '', fn ($query) => $query->whereDate('fed_at', '<=', $this->to));

        $totals = (clone $query)
            ->reorder()
            ->selectRaw('COUNT(*) as feeds, COALESCE(SUM(amount_grams), 0) as grams')
            ->first();

        $logs = $query
            ->orderBy('fed_at', $this->sortDirection)
            ->orderBy('id', $this->sortDirection)
            ->paginate($this->perPage);

        return view('livewire.history.index', [
            'logs' => $logs,
            'totalFeeds' => (int) ($totals->feeds ?? 0),
            'totalGrams' => (float) ($totals->grams ?? 0),
            'ponds' => Pond::query()->visibleTo(auth()->user())->orderBy('name')->get(['id', 'name']),
            'statuses' => FeedingStatus::cases(),
            'hasFilter' => $this->search !== '' || $this->pond !== '' || $this->status !== '',
        ]);
    }
}
