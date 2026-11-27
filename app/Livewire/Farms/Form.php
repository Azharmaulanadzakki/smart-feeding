<?php

namespace App\Livewire\Farms;

use App\Models\Farm;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Form Peternakan')]
class Form extends Component
{
    public ?Farm $farm = null;

    public string $name = '';

    public string $owner_id = '';

    public string $address = '';

    public string $village = '';

    public string $district = '';

    public string $city = '';

    public string $province = '';

    public string $latitude = '';

    public string $longitude = '';

    public string $description = '';

    public function mount(?Farm $farm = null): void
    {
        if ($farm !== null && $farm->exists) {
            Gate::authorize('update', $farm);

            $this->farm = $farm;
            $this->name = $farm->name;
            $this->address = $farm->address ?? '';
            $this->village = $farm->village ?? '';
            $this->district = $farm->district ?? '';
            $this->city = $farm->city ?? '';
            $this->province = $farm->province ?? '';
            $this->latitude = $farm->latitude !== null ? (string) $farm->latitude : '';
            $this->longitude = $farm->longitude !== null ? (string) $farm->longitude : '';
            $this->description = $farm->description ?? '';
            $this->owner_id = (string) $farm->owner_id;
        } else {
            Gate::authorize('create', Farm::class);
            $this->owner_id = (string) auth()->id();
        }
    }

    public function save(ActivityLogger $logger)
    {
        $user = auth()->user();
        $isEdit = $this->farm !== null;

        $rules = [
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'address' => ['nullable', 'string', 'max:255'],
            'village' => ['nullable', 'string', 'max:80'],
            'district' => ['nullable', 'string', 'max:80'],
            'city' => ['nullable', 'string', 'max:80'],
            'province' => ['nullable', 'string', 'max:80'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'description' => ['nullable', 'string', 'max:1000'],
            'owner_id' => ['required', 'integer', Rule::exists('users', 'id')->where('role', 'peternak')],
        ];

        if ($user->isPeternak()) {
            // Peternak tidak boleh memindahkan kepemilikan peternakan.
            $rules['owner_id'] = ['required', 'integer', Rule::in([$user->id])];
        }

        $validated = $this->validate($rules);

        $farm = DB::transaction(function () use ($validated, $isEdit, $logger) {
            $attributes = [
                'name' => $validated['name'],
                'address' => $validated['address'] ?: null,
                'village' => $validated['village'] ?: null,
                'district' => $validated['district'] ?: null,
                'city' => $validated['city'] ?: null,
                'province' => $validated['province'] ?: null,
                'latitude' => $validated['latitude'] !== '' ? $validated['latitude'] : null,
                'longitude' => $validated['longitude'] !== '' ? $validated['longitude'] : null,
                'description' => $validated['description'] ?: null,
            ];

            if ($isEdit) {
                $this->farm->update($attributes);
                $farm = $this->farm->refresh();
            } else {
                $farm = Farm::create([
                    ...$attributes,
                    'owner_id' => (int) $validated['owner_id'],
                ]);
            }

            $logger->log(
                $isEdit ? 'farm.updated' : 'farm.created',
                ($isEdit ? 'Memperbarui' : 'Menambah')." peternakan {$farm->name}.",
                $farm
            );

            return $farm;
        });

        session()->flash('status', $isEdit
            ? 'Perubahan peternakan berhasil disimpan.'
            : 'Peternakan baru berhasil ditambahkan.');

        return $this->redirect(route('farms.show', $farm), navigate: true);
    }

    public function render()
    {
        return view('livewire.farms.form', [
            'owners' => auth()->user()->isAdmin()
                ? User::query()->where('role', 'peternak')->orderBy('name')->get(['id', 'name'])
                : collect(),
        ]);
    }
}
