<?php

namespace App\Livewire\Farms;

use App\Models\Farm;
use App\Services\ActivityLogger;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Peternakan')]
class Index extends Component
{
    use WithPagination;

    #[Url(as: 'q', history: true)]
    public string $search = '';

    #[Url(history: true)]
    public string $sortField = 'name';

    #[Url(history: true)]
    public string $sortDirection = 'asc';

    public int $perPage = 10;

    public bool $showDeleteModal = false;

    public ?int $deletingId = null;

    public string $deletingName = '';

    /** @var array<int, string> */
    private array $sortable = ['name', 'code', 'city', 'created_at'];

    public function updatedSearch(): void
    {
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

    public function confirmDelete(int $farmId): void
    {
        $farm = Farm::query()->visibleTo(auth()->user())->findOrFail($farmId);

        Gate::authorize('delete', $farm);

        $this->deletingId = $farm->id;
        $this->deletingName = $farm->name;
        $this->showDeleteModal = true;
    }

    public function delete(ActivityLogger $logger): void
    {
        if ($this->deletingId === null) {
            return;
        }

        $farm = Farm::query()->visibleTo(auth()->user())->findOrFail($this->deletingId);

        Gate::authorize('delete', $farm);

        $farm->delete();

        $logger->log('farm.deleted', "Peternakan {$farm->name} dihapus (soft delete).", $farm);

        $this->showDeleteModal = false;
        $this->deletingId = null;

        $this->dispatch('toast', message: 'Peternakan berhasil dihapus.', tone: 'success');
        $this->resetPage();
    }

    public function render()
    {
        $farms = Farm::query()
            ->visibleTo(auth()->user())
            ->with('owner:id,name')
            ->withCount(['ponds', 'devices'])
            ->search($this->search)
            ->orderBy($this->sortField, $this->sortDirection)
            ->paginate($this->perPage);

        return view('livewire.farms.index', [
            'farms' => $farms,
            'canManage' => auth()->user()->canManageOperationalData(),
        ]);
    }
}
