<?php

namespace App\Livewire\Simulation;

use App\DataStructures\LinkedList;
use App\Exceptions\FeedingException;
use App\Models\FeedCommand;
use App\Models\FeedingLog;
use App\Models\FeedingSchedule;
use App\Models\Pond;
use App\Services\Feeding\FeedingService;
use App\Services\Feeding\ScheduleRunner;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Simulasi Pakan')]
class Index extends Component
{
    public string $pondId = '';

    public string $amount = '500';

    public string $lastStatus = '';

    public bool $lastFailed = false;

    public function mount(): void
    {
        $pondId = (int) request()->query('pond');

        $pond = $pondId > 0
            ? Pond::query()->visibleTo(auth()->user())->find($pondId)
            : Pond::query()->visibleTo(auth()->user())->orderBy('name')->first();

        $this->pondId = $pond !== null ? (string) $pond->id : '';
    }

    public function feed(FeedingService $service): void
    {
        $validated = $this->validate([
            'pondId' => ['required', 'integer'],
            'amount' => ['required', 'numeric', 'min:1', 'max:100000'],
        ], [
            'pondId.required' => 'Pilih kolam terlebih dahulu.',
        ]);

        $pond = Pond::query()->visibleTo(auth()->user())->find((int) $validated['pondId']);

        abort_if($pond === null, 403, 'Kolam tidak ditemukan atau bukan milik Anda.');

        Gate::authorize('create', [FeedCommand::class, $pond]);

        try {
            $command = $service->queueManual($pond, (float) $validated['amount'], auth()->user());
            $log = $service->process($command);

            $this->lastFailed = $log->status->value === 'failed';
            $this->lastStatus = $log->notes ?? 'Perintah diproses.';

            $this->dispatch(
                'toast',
                message: $this->lastFailed ? 'Simulasi pemberian pakan gagal.' : 'Simulasi pemberian pakan berhasil.',
                tone: $this->lastFailed ? 'danger' : 'success'
            );
        } catch (FeedingException $exception) {
            $this->lastFailed = true;
            $this->lastStatus = $exception->getMessage();

            $this->dispatch('toast', message: $exception->getMessage(), tone: 'danger');
        }
    }

    public function processQueue(FeedingService $service): void
    {
        $stats = $service->processPending(user: auth()->user());

        $this->dispatch(
            'toast',
            message: $stats['processed'] === 0
                ? 'Tidak ada perintah dalam antrean.'
                : "{$stats['processed']} perintah diproses ({$stats['success']} berhasil, {$stats['failed']} gagal).",
            tone: $stats['failed'] > 0 ? 'warning' : 'success'
        );
    }

    public function runAutomatic(ScheduleRunner $runner, FeedingService $service): void
    {
        $result = $runner->runDue(auth()->user());

        if ($result['queued'] === 0) {
            $this->dispatch('toast', message: 'Tidak ada jadwal yang jatuh tempo saat ini.', tone: 'info');

            return;
        }

        $stats = $service->processPending(user: auth()->user());

        $this->dispatch(
            'toast',
            message: "{$result['queued']} jadwal masuk antrean, {$stats['processed']} diproses.",
            tone: 'success'
        );
    }

    public function render(ScheduleRunner $runner)
    {
        $user = auth()->user();

        $ponds = Pond::query()
            ->visibleTo($user)
            ->with(['devices' => fn ($query) => $query->select('id', 'pond_id', 'device_code', 'status')])
            ->orderBy('name')
            ->get(['id', 'name', 'status']);

        $pending = FeedCommand::query()
            ->visibleTo($user)
            ->pending()
            ->with(['pond:id,name', 'device:id,device_code'])
            ->orderBy('queued_at')
            ->orderBy('id')
            ->limit(8)
            ->get();

        $recent = FeedCommand::query()
            ->visibleTo($user)
            ->with(['pond:id,name', 'device:id,device_code'])
            ->latest('id')
            ->limit(8)
            ->get();

        $schedules = FeedingSchedule::query()
            ->active()
            ->forDay(now()->isoWeekday())
            ->visibleTo($user)
            ->with('pond:id,name')
            ->orderBy('feed_time')
            ->get(['id', 'pond_id', 'label', 'feed_time', 'amount_grams', 'days']);

        // Struktur Linked List dipakai untuk menyusun daftar jadwal hari ini.
        $list = new LinkedList;

        foreach ($schedules as $schedule) {
            $list->insert($schedule);
        }

        $loggedScheduleIds = FeedingLog::query()
            ->whereDate('fed_at', today())
            ->whereNotNull('feeding_schedule_id')
            ->pluck('feeding_schedule_id')
            ->flip();

        $todaySchedules = collect($list->traverse())->map(fn (FeedingSchedule $schedule) => [
            'schedule' => $schedule,
            'time' => substr((string) $schedule->feed_time, 0, 5),
            'done' => $loggedScheduleIds->has($schedule->id),
            'due' => substr((string) $schedule->feed_time, 0, 8) <= now()->format('H:i:s'),
        ]);

        return view('livewire.simulation.index', [
            'ponds' => $ponds,
            'pending' => $pending,
            'recent' => $recent,
            'todaySchedules' => $todaySchedules,
            'queueSummary' => $runner->queueSummary($user),
            'linkedListSize' => $list->size(),
        ]);
    }
}
