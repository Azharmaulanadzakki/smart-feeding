<?php

namespace App\Livewire\Activity;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Log Aktivitas')]
class Index extends Component
{
    use WithPagination;

    #[Url(as: 'q', history: true)]
    public string $search = '';

    #[Url(history: true)]
    public string $action = '';

    public int $perPage = 20;

    public function mount(): void
    {
        Gate::authorize('viewAny', User::class);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedAction(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $logs = ActivityLog::query()
            ->with('user:id,name,role')
            ->when($this->search !== '', function ($query) {
                $term = trim($this->search);

                $query->where(function ($query) use ($term) {
                    $query->where('description', 'like', $term.'%')
                        ->orWhereHas('user', fn ($userQuery) => $userQuery->where('name', 'like', $term.'%'));
                });
            })
            ->when($this->action !== '', fn ($query) => $query->where('action', $this->action))
            ->latest('created_at')
            ->latest('id')
            ->paginate($this->perPage);

        return view('livewire.activity.index', [
            'logs' => $logs,
            'actions' => ActivityLog::query()->select('action')->distinct()->orderBy('action')->pluck('action'),
        ]);
    }
}
