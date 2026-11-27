<?php

namespace App\Livewire\Ponds;

use App\Enums\PondStatus;
use App\Models\Farm;
use App\Models\Pond;
use App\Services\ActivityLogger;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Kolam')]
class Index extends Component
{
    use WithPagination;

    #[Url(as: 'q', history: true)]
    public string $search = '';

    #[Url(history: true)]
    public string $farm = '';

    #[Url(history: true)]
    public string $status = '';

    #[Url(history: true)]
    public string $sortField = 'name';

    #[Url(history: true)]
    public string $sortDirection = 'asc';

    public int $perPage = 10;

    public bool $showDeleteModal = false;

    public ?int $deletingId = null;

    public string $deletingName = '';

    /** @var array<int, string> */
    private array $sortable = ['name', 'code', 'fish_count', 'created_at'];

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedFarm(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset('search', 'farm', 'status');
        $this->resetPage();
    }

    public function sortBy(string $field): void
    {
        if (! in_array($field, $this->sortable, true)) {
            return;
        }

        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField = $field;
            $this->sortDirection = 'asc';
        }

        $this->resetPage();
    }

    public function confirmDelete(int $pondId): void
    {
        $pond = Pond::query()->visibleTo(auth()->user())->findOrFail($pondId);

        Gate::authorize('delete', $pond);

        $this->deletingId = $pond->id;
        $this->deletingName = $pond->name;
        $this->showDeleteModal = true;
    }

    public function delete(ActivityLogger $logger): void
    {
        if ($this->deletingId === null) {
            return;
        }

        $pond = Pond::query()->visibleTo(auth()->user())->findOrFail($this->deletingId);

        Gate::authorize('delete', $pond);

        $pond->delete();

        $logger->log('pond.deleted', "Kolam {$pond->name} dihapus (soft delete).", $pond);

        $this->showDeleteModal = false;
        $this->deletingId = null;

        $this->dispatch('toast', message: 'Kolam berhasil dihapus.', tone: 'success');
        $this->resetPage();
    }

    public function render()
    {
        $ponds = Pond::query()
            ->visibleTo(auth()->user())
            ->with(['farm:id,name,owner_id', 'area:id,name'])
            ->withCount('devices')
            ->search($this->search)
            ->when($this->farm !== '', fn ($query) => $query->where('farm_id', (int) $this->farm))
            ->when($this->status !== '', fn ($query) => $query->where('status', $this->status))
            ->orderBy($this->sortField, $this->sortDirection)
            ->paginate($this->perPage);

        return view('livewire.ponds.index', [
            'ponds' => $ponds,
            'farms' => Farm::query()->visibleTo(auth()->user())->orderBy('name')->get(['id', 'name']),
            'statuses' => PondStatus::cases(),
            'hasFilter' => $this->search !== '' || $this->farm !== '' || $this->status !== '',
            'canManage' => auth()->user()->canManageOperationalData(),
        ]);
    }
}
