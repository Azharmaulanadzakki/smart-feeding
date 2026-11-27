<?php

namespace App\Livewire\Devices;

use App\Enums\DeviceStatus;
use App\Models\Device;
use App\Models\Pond;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Form Perangkat')]
class Form extends Component
{
    public ?Device $device = null;

    public string $pond_id = '';

    public string $technician_id = '';

    public string $name = '';

    public string $device_code = '';

    public string $model = 'ESP32-Sim';

    public string $firmware_version = '';

    public string $status = 'offline';

    public bool $is_simulation = true;

    public function mount(?Device $device = null): void
    {
        if ($device !== null && $device->exists) {
            Gate::authorize('update', $device);

            $this->device = $device;
            $this->name = $device->name;
            $this->device_code = $device->device_code;
            $this->model = $device->model;
            $this->firmware_version = $device->firmware_version ?? '';
            $this->pond_id = (string) $device->pond_id;
            $this->technician_id = (string) ($device->technician_id ?? '');
            $this->status = $device->status->value;
            $this->is_simulation = $device->is_simulation;

            return;
        }

        $pondId = (int) request()->query('pond');
        $pond = $pondId > 0
            ? Pond::query()->visibleTo(auth()->user())->find($pondId)
            : Pond::query()->visibleTo(auth()->user())->orderBy('name')->first();

        if ($pond === null) {
            abort(403, 'Belum ada kolam yang dapat dipasangi perangkat.');
        }

        Gate::authorize('create', [Device::class, $pond]);

        $this->pond_id = (string) $pond->id;
    }

    public function save(ActivityLogger $logger)
    {
        $pond = Pond::query()->visibleTo(auth()->user())->find((int) $this->pond_id);

        abort_if($pond === null, 403, 'Kolam tidak ditemukan atau bukan milik Anda.');

        $this->device?->exists
            ? Gate::authorize('update', $this->device)
            : Gate::authorize('create', [Device::class, $pond]);

        $validated = $this->validate([
            'pond_id' => ['required', 'integer', Rule::in([$pond->id])],
            'technician_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('role', 'teknisi')],
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'device_code' => ['nullable', 'string', 'max:40', Rule::unique('devices', 'device_code')->ignore($this->device?->id)],
            'model' => ['required', 'string', 'max:60'],
            'firmware_version' => ['nullable', 'string', 'max:30'],
            'status' => ['required', Rule::enum(DeviceStatus::class)],
            'is_simulation' => ['boolean'],
        ], [
            'device_code.unique' => 'Kode perangkat sudah terdaftar.',
        ]);

        $isEdit = $this->device !== null;

        $attributes = [
            'pond_id' => (int) $validated['pond_id'],
            'technician_id' => $validated['technician_id'] !== '' ? (int) $validated['technician_id'] : null,
            'name' => $validated['name'],
            'model' => $validated['model'],
            'firmware_version' => $validated['firmware_version'] ?: null,
            'status' => $validated['status'],
            'is_simulation' => (bool) $validated['is_simulation'],
        ];

        if ($validated['device_code'] !== '') {
            $attributes['device_code'] = $validated['device_code'];
        }

        if ($isEdit) {
            $this->device->update($attributes);
            $device = $this->device->refresh();
        } else {
            $device = Device::create($attributes);
        }

        $logger->log(
            $isEdit ? 'device.updated' : 'device.created',
            ($isEdit ? 'Memperbarui' : 'Menambah')." perangkat {$device->device_code}.",
            $device,
            ['status' => $device->status->value]
        );

        session()->flash('status', $isEdit ? 'Perangkat berhasil diperbarui.' : 'Perangkat baru berhasil ditambahkan.');

        return $this->redirect(route('devices.index'), navigate: true);
    }

    public function render()
    {
        $user = auth()->user();

        return view('livewire.devices.form', [
            'ponds' => Pond::query()
                ->visibleTo($user)
                ->with('farm:id,name')
                ->orderBy('name')
                ->get(['id', 'farm_id', 'name']),
            'technicians' => $user->isTeknisi()
                ? collect()
                : User::query()->where('role', 'teknisi')->orderBy('name')->get(['id', 'name']),
            'statuses' => DeviceStatus::cases(),
        ]);
    }
}
