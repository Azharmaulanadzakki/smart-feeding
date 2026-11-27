<?php

namespace App\Livewire\Ponds;

use App\Enums\PondStatus;
use App\Models\Farm;
use App\Models\FarmArea;
use App\Models\Pond;
use App\Services\ActivityLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Form Kolam')]
class Form extends Component
{
    public ?Pond $pond = null;

    public string $farm_id = '';

    public string $farm_area_id = '';

    public string $name = '';

    public string $code = '';

    public string $fish_count = '0';

    public string $capacity = '0';

    public string $location_note = '';

    public string $status = 'active';

    public string $newAreaName = '';

    public function mount(?Pond $pond = null): void
    {
        if ($pond !== null && $pond->exists) {
            Gate::authorize('update', $pond);

            $this->pond = $pond;
            $this->name = $pond->name;
            $this->code = $pond->code;
            $this->fish_count = (string) $pond->fish_count;
            $this->capacity = (string) $pond->capacity;
            $this->location_note = $pond->location_note ?? '';
            $this->farm_id = (string) $pond->farm_id;
            $this->farm_area_id = (string) ($pond->farm_area_id ?? '');
            $this->status = $pond->status->value;

            return;
        }

        $farmId = (int) request()->query('farm');
        $farm = $farmId > 0
            ? Farm::query()->visibleTo(auth()->user())->find($farmId)
            : Farm::query()->visibleTo(auth()->user())->orderBy('name')->first();

        if ($farm === null) {
            abort(403, 'Anda belum memiliki peternakan. Tambahkan peternakan terlebih dahulu.');
        }

        Gate::authorize('create', [Pond::class, $farm]);

        $this->farm_id = (string) $farm->id;
    }

    public function updatedFarmId(): void
    {
        $this->farm_area_id = '';
    }

    public function addArea(): void
    {
        $this->validate(['newAreaName' => ['required', 'string', 'min:2', 'max:100']]);

        $farm = $this->selectedFarm();

        Gate::authorize('update', $farm);

        $area = FarmArea::firstOrCreate([
            'farm_id' => $farm->id,
            'name' => $this->newAreaName,
        ]);

        $this->farm_area_id = (string) $area->id;
        $this->newAreaName = '';

        $this->dispatch('toast', message: "Area {$area->name} siap digunakan.", tone: 'success');
    }

    public function save(ActivityLogger $logger)
    {
        $farm = $this->selectedFarm();

        $this->pond?->exists
            ? Gate::authorize('update', $this->pond)
            : Gate::authorize('create', [Pond::class, $farm]);

        $validated = $this->validate([
            'farm_id' => ['required', 'integer', Rule::in([$farm->id])],
            'farm_area_id' => ['nullable', 'integer', Rule::exists('farm_areas', 'id')->where('farm_id', $farm->id)],
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'code' => ['nullable', 'string', 'max:30', Rule::unique('ponds', 'code')->where('farm_id', $farm->id)->ignore($this->pond?->id)],
            'fish_count' => ['required', 'integer', 'min:0', 'max:1000000'],
            'capacity' => ['required', 'integer', 'min:0', 'max:1000000'],
            'location_note' => ['nullable', 'string', 'max:150'],
            'status' => ['required', Rule::enum(PondStatus::class)],
        ], [
            'code.unique' => 'Kode kolam sudah dipakai pada peternakan ini.',
        ]);

        $isEdit = $this->pond !== null;

        $pond = DB::transaction(function () use ($validated, $isEdit, $logger) {
            $attributes = [
                'farm_id' => (int) $validated['farm_id'],
                'farm_area_id' => $validated['farm_area_id'] !== '' ? (int) $validated['farm_area_id'] : null,
                'name' => $validated['name'],
                'fish_count' => (int) $validated['fish_count'],
                'capacity' => (int) $validated['capacity'],
                'location_note' => $validated['location_note'] ?: null,
                'status' => $validated['status'],
            ];

            if ($validated['code'] !== '') {
                $attributes['code'] = $validated['code'];
            }

            if ($isEdit) {
                $this->pond->update($attributes);
                $pond = $this->pond->refresh();
            } else {
                $pond = Pond::create($attributes);
            }

            $logger->log(
                $isEdit ? 'pond.updated' : 'pond.created',
                ($isEdit ? 'Memperbarui' : 'Menambah')." kolam {$pond->name}.",
                $pond
            );

            return $pond;
        });

        session()->flash('status', $isEdit ? 'Perubahan kolam disimpan.' : 'Kolam baru berhasil ditambahkan.');

        return $this->redirect(route('ponds.show', $pond), navigate: true);
    }

    public function render()
    {
        $farm = Farm::query()->visibleTo(auth()->user())->find((int) $this->farm_id);

        return view('livewire.ponds.form', [
            'farms' => Farm::query()->visibleTo(auth()->user())->orderBy('name')->get(['id', 'name']),
            'areas' => $farm?->areas()->orderBy('name')->get(['id', 'name']) ?? collect(),
            'statuses' => PondStatus::cases(),
        ]);
    }

    private function selectedFarm(): Farm
    {
        $farm = Farm::query()->visibleTo(auth()->user())->find((int) $this->farm_id);

        abort_if($farm === null, 403, 'Peternakan tidak ditemukan atau bukan milik Anda.');

        return $farm;
    }
}
