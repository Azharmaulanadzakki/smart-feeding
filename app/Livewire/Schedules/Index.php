<?php

namespace App\Livewire\Schedules;

use App\Models\FeedingSchedule;
use App\Models\Pond;
use App\Services\ScheduleService;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Jadwal Pakan')]
class Index extends Component
{
    use WithPagination;

    #[Url(as: 'q', history: true)]
    public string $search = '';

    #[Url(history: true)]
    public string $pond = '';

    #[Url(history: true)]
    public string $active = '';

    public int $perPage = 10;

    public bool $showHistoryModal = false;

    public bool $showDeleteModal = false;

    public ?int $selectedId = null;

    public string $selectedPondName = '';

    /** @var array<int, array<string, mixed>> */
    public array $revisions = [];

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedPond(): void
    {
        $this->resetPage();
    }

    public function updatedActive(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset('search', 'pond', 'active');
        $this->resetPage();
    }

    public function toggleActive(int $scheduleId, ScheduleService $service): void
    {
        $schedule = $this->findSchedule($scheduleId);

        Gate::authorize('update', $schedule);

        $service->update($schedule, ['is_active' => ! $schedule->is_active], auth()->user());

        $this->dispatch(
            'toast',
            message: $schedule->is_active ? 'Jadwal dinonaktifkan.' : 'Jadwal diaktifkan.',
            tone: 'success'
        );
    }

    public function showHistory(int $scheduleId): void
    {
        $schedule = $this->findSchedule($scheduleId);

        Gate::authorize('view', $schedule);

        $this->selectedId = $schedule->id;
        $this->selectedPondName = $schedule->pond?->name ?? '-';

        $this->revisions = $schedule->revisions()
            ->with('user:id,name')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(20)
            ->get()
            ->map(fn ($revision) => [
                'id' => $revision->id,
                'action' => $revision->action->label(),
                'tone' => $revision->action->tone(),
                'user' => $revision->user?->name ?? 'Sistem',
                'at' => $revision->created_at?->format('d/m/Y H:i:s') ?? '-',
                'before' => $revision->before_state,
                'after' => $revision->after_state,
            ])
            ->all();

        $this->showHistoryModal = true;
    }

    public function undo(int $scheduleId, ScheduleService $service): void
    {
        $schedule = $this->findSchedule($scheduleId);

        Gate::authorize('undo', $schedule);

        $revision = $service->undoLastChange($schedule, auth()->user());

        if ($revision === null) {
            $this->dispatch('toast', message: 'Tidak ada perubahan yang dapat dibatalkan.', tone: 'warning');

            return;
        }

        $this->showHistoryModal = false;

        $this->dispatch('toast', message: 'Perubahan terakhir berhasil dibatalkan (LIFO).', tone: 'success');
    }

    public function confirmDelete(int $scheduleId): void
    {
        $schedule = $this->findSchedule($scheduleId);

        Gate::authorize('delete', $schedule);

        $this->selectedId = $schedule->id;
        $this->selectedPondName = $schedule->pond?->name ?? '-';
        $this->showDeleteModal = true;
    }

    public function delete(ScheduleService $service): void
    {
        if ($this->selectedId === null) {
            return;
        }

        $schedule = $this->findSchedule($this->selectedId);

        Gate::authorize('delete', $schedule);

        $service->delete($schedule, auth()->user());

        $this->showDeleteModal = false;
        $this->selectedId = null;

        $this->dispatch('toast', message: 'Jadwal dihapus. Perubahan dapat dikembalikan melalui Undo.', tone: 'success');
        $this->resetPage();
    }

    public function render()
    {
        $term = trim($this->search);

        $schedules = FeedingSchedule::query()
            ->visibleTo(auth()->user())
            ->with(['pond:id,name,farm_id', 'pond.farm:id,name,owner_id', 'creator:id,name'])
            ->withCount('revisions')
            ->when($term !== '', function ($query) use ($term) {
                $query->where(function ($query) use ($term) {
                    $query->where('label', 'like', $term.'%')
                        ->orWhereHas('pond', fn ($pondQuery) => $pondQuery->where('name', 'like', $term.'%'));
                });
            })
            ->when($this->pond !== '', fn ($query) => $query->where('pond_id', (int) $this->pond))
            ->when($this->active !== '', fn ($query) => $query->where('is_active', $this->active === '1'))
            ->orderBy('feed_time')
            ->paginate($this->perPage);

        return view('livewire.schedules.index', [
            'schedules' => $schedules,
            'ponds' => Pond::query()->visibleTo(auth()->user())->orderBy('name')->get(['id', 'name']),
            'hasFilter' => $term !== '' || $this->pond !== '' || $this->active !== '',
            'canManage' => auth()->user()->canManageOperationalData(),
        ]);
    }

    private function findSchedule(int $id): FeedingSchedule
    {
        return FeedingSchedule::query()
            ->visibleTo(auth()->user())
            ->with(['pond:id,name', 'pond.farm:id,name,owner_id'])
            ->findOrFail($id);
    }
}
