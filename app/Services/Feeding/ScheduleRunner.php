<?php

namespace App\Services\Feeding;

use App\DataStructures\LinkedList;
use App\Enums\FeedCommandStatus;
use App\Models\FeedCommand;
use App\Models\FeedingSchedule;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Support\Collection;

/**
 * Menjalankan jadwal yang sudah jatuh tempo hari ini.
 *
 * Daftar jadwal dimuat ke struktur Linked List agar penambahan/penghapusan
 * jadwal tetap murah, lalu dieksekusi berurutan sesuai jam.
 */
class ScheduleRunner
{
    public function __construct(
        private readonly FeedingService $feeding,
        private readonly ActivityLogger $activity,
    ) {}

    /**
     * @return array{queued: int, schedules: array<int, string>}
     */
    public function runDue(?User $user = null): array
    {
        $now = now();

        /** @var Collection<int, FeedingSchedule> $dueSchedules */
        $dueSchedules = FeedingSchedule::query()
            ->active()
            ->forDay($now->isoWeekday())
            ->whereTime('feed_time', '<=', $now->format('H:i:s'))
            ->whereHas('pond', fn ($query) => $query->where('status', 'active'))
            ->when($user && ! $user->isAdmin(), function ($query) use ($user) {
                $query->visibleTo($user);
            })
            ->with(['pond.devices'])
            ->orderBy('feed_time')
            ->get();

        $list = new LinkedList;

        foreach ($dueSchedules as $schedule) {
            $list->insert($schedule);
        }

        $queued = 0;
        $labels = [];

        foreach ($list->traverse() as $schedule) {
            /** @var FeedingSchedule $schedule */
            $command = $this->feeding->queueFromSchedule($schedule, $user);

            if ($command === null) {
                continue;
            }

            $queued++;
            $labels[] = sprintf(
                '%s - %s (%s g)',
                $schedule->feed_time,
                $schedule->pond->name,
                rtrim(rtrim((string) $schedule->amount_grams, '0'), '.')
            );
        }

        if ($queued > 0) {
            $this->activity->log(
                'schedule.run',
                "{$queued} jadwal otomatis masuk antrean.",
                null,
                ['queued' => $queued]
            );
        }

        return ['queued' => $queued, 'schedules' => $labels];
    }

    /**
     * Ringkasan antrean untuk panel simulasi.
     *
     * @return array{pending: int, processing: int, success: int, failed: int}
     */
    public function queueSummary(User $user): array
    {
        $counts = FeedCommand::query()
            ->visibleTo($user)
            ->where('created_at', '>=', now()->subDay())
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return [
            'pending' => (int) ($counts[FeedCommandStatus::Pending->value] ?? 0),
            'processing' => (int) ($counts[FeedCommandStatus::Processing->value] ?? 0),
            'success' => (int) ($counts[FeedCommandStatus::Success->value] ?? 0),
            'failed' => (int) ($counts[FeedCommandStatus::Failed->value] ?? 0),
        ];
    }
}
