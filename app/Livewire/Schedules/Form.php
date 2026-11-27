<?php

namespace App\Livewire\Schedules;

use App\Models\FeedingSchedule;
use App\Models\Pond;
use App\Services\ScheduleService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Form Jadwal Pakan')]
class Form extends Component
{
    public ?FeedingSchedule $schedule = null;

    public string $pond_id = '';

    public string $label = '';

    public string $feed_time = '07:00';

    public string $amount_grams = '500';

    /** @var array<int, int> */
    public array $days = [1, 2, 3, 4, 5, 6, 7];

    public bool $is_active = true;

    public function mount(?FeedingSchedule $schedule = null): void
    {
        if ($schedule !== null && $schedule->exists) {
            Gate::authorize('update', $schedule);

            $this->schedule = $schedule;
            $this->fill([
                'label' => $schedule->label ?? '',
                'feed_time' => substr((string) $schedule->feed_time, 0, 5),
                'amount_grams' => (string) $schedule->amount_grams,
                'is_active' => $schedule->is_active,
            ]);
            $this->pond_id = (string) $schedule->pond_id;
            $this->days = array_map('intval', $schedule->days ?? []);

            return;
        }

        $pondId = (int) request()->query('pond');
        $pond = $pondId > 0
            ? Pond::query()->visibleTo(auth()->user())->find($pondId)
            : Pond::query()->visibleTo(auth()->user())->orderBy('name')->first();

        if ($pond === null) {
            abort(403, 'Belum ada kolam yang dapat dijadwalkan.');
        }

        Gate::authorize('create', [FeedingSchedule::class, $pond]);

        $this->pond_id = (string) $pond->id;
    }

    public function save(ScheduleService $service)
    {
        $pond = Pond::query()->visibleTo(auth()->user())->find((int) $this->pond_id);

        abort_if($pond === null, 403, 'Kolam tidak ditemukan atau bukan milik Anda.');

        $this->schedule?->exists
            ? Gate::authorize('update', $this->schedule)
            : Gate::authorize('create', [FeedingSchedule::class, $pond]);

        $validated = $this->validate([
            'pond_id' => ['required', 'integer', Rule::in([$pond->id])],
            'label' => ['nullable', 'string', 'max:60'],
            'feed_time' => ['required', 'date_format:H:i'],
            'amount_grams' => ['required', 'numeric', 'min:1', 'max:100000'],
            'days' => ['required', 'array', 'min:1'],
            'days.*' => ['integer', 'between:1,7'],
            'is_active' => ['boolean'],
        ], [
            'days.required' => 'Pilih minimal satu hari pelaksanaan.',
            'days.min' => 'Pilih minimal satu hari pelaksanaan.',
        ]);

        $feedTime = $validated['feed_time'].':00';

        $duplicate = FeedingSchedule::query()
            ->where('pond_id', $pond->id)
            ->where('feed_time', $feedTime)
            ->when($this->schedule?->id, fn ($query) => $query->whereKeyNot($this->schedule->id))
            ->exists();

        if ($duplicate) {
            throw ValidationException::withMessages([
                'feed_time' => 'Kolam ini sudah memiliki jadwal pada jam tersebut. Ubah jam atau edit jadwal yang sudah ada.',
            ]);
        }

        $attributes = [
            'pond_id' => $pond->id,
            'label' => $validated['label'] ?: null,
            'feed_time' => $feedTime,
            'amount_grams' => (float) $validated['amount_grams'],
            'days' => array_values(array_unique(array_map('intval', $validated['days']))),
            'is_active' => (bool) $validated['is_active'],
        ];

        if ($this->schedule !== null) {
            $service->update($this->schedule, $attributes, auth()->user());
            $message = 'Jadwal berhasil diperbarui.';
        } else {
            $service->create($attributes, auth()->user());
            $message = 'Jadwal baru berhasil dibuat.';
        }

        session()->flash('status', $message);

        return $this->redirect(route('schedules.index'), navigate: true);
    }

    public function render()
    {
        return view('livewire.schedules.form', [
            'ponds' => Pond::query()
                ->visibleTo(auth()->user())
                ->with('farm:id,name')
                ->orderBy('name')
                ->get(['id', 'farm_id', 'name']),
            'dayLabels' => FeedingSchedule::DAY_LABELS,
        ]);
    }
}
