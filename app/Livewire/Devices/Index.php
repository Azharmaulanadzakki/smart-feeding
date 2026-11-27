<?php

namespace App\Livewire\Devices;

use App\Enums\DeviceStatus;
use App\Models\Device;
use App\Models\Farm;
use App\Services\ActivityLogger;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Perangkat')]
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
    private array $sortable = ['name', 'device_code', 'last_seen_at', 'created_at'];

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

    public function confirmDelete(int $deviceId): void
    {
        $device = Device::query()->visibleTo(auth()->user())->findOrFail($deviceId);

        Gate::authorize('delete', $device);

        $this->deletingId = $device->id;
        $this->deletingName = $device->device_code;
        $this->showDeleteModal = true;
    }

    public function delete(ActivityLogger $logger): void
    {
        if ($this->deletingId === null) {
            return;
        }

        $device = Device::query()->visibleTo(auth()->user())->findOrFail($this->deletingId);

        Gate::authorize('delete', $device);

        $device->delete();

        $logger->log('device.deleted', "Perangkat {$device->device_code} dihapus.", $device);

        $this->showDeleteModal = false;
        $this->deletingId = null;

        $this->dispatch('toast', message: 'Perangkat berhasil dihapus.', tone: 'success');
        $this->resetPage();
    }

    public function render()
    {
        $devices = Device::query()
            ->visibleTo(auth()->user())
            ->with(['pond:id,name,farm_id', 'pond.farm:id,name', 'technician:id,name'])
            ->search($this->search)
            ->when($this->farm !== '', fn ($query) => $query->whereHas('pond', fn ($q) => $q->where('farm_id', (int) $this->farm)))
            ->when($this->status !== '', fn ($query) => $query->where('status', $this->status))
            ->orderBy($this->sortField, $this->sortDirection)
            ->paginate($this->perPage);

        return view('livewire.devices.index', [
            'devices' => $devices,
            'farms' => Farm::query()->visibleTo(auth()->user())->orderBy('name')->get(['id', 'name']),
            'statuses' => DeviceStatus::cases(),
            'hasFilter' => $this->search !== '' || $this->farm !== '' || $this->status !== '',
            'canManage' => auth()->user()->canManageOperationalData(),
        ]);
    }
}
