<?php

namespace App\Services;

use App\DataStructures\Stack;
use App\Enums\ScheduleAction;
use App\Models\FeedingSchedule;
use App\Models\ScheduleRevision;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Semua perubahan jadwal dicatat sebagai revisi (snapshot sebelum & sesudah).
 * Undo memakai Stack: revisi terakhir dibatalkan lebih dulu (LIFO).
 */
class ScheduleService
{
    public function __construct(private readonly ActivityLogger $activity) {}

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes, User $user): FeedingSchedule
    {
        return DB::transaction(function () use ($attributes, $user) {
            $schedule = FeedingSchedule::create([
                ...$attributes,
                'created_by' => $user->id,
            ]);

            $this->record($schedule, ScheduleAction::Created, null, $this->snapshot($schedule), $user);

            $this->activity->log(
                'schedule.created',
                "Jadwal {$schedule->feed_time} untuk kolam {$schedule->pond->name} dibuat.",
                $schedule
            );

            return $schedule;
        });
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(FeedingSchedule $schedule, array $attributes, User $user): FeedingSchedule
    {
        return DB::transaction(function () use ($schedule, $attributes, $user) {
            $before = $this->snapshot($schedule);

            $schedule->update($attributes);
            $schedule->refresh();

            $this->record($schedule, ScheduleAction::Updated, $before, $this->snapshot($schedule), $user);

            $this->activity->log(
                'schedule.updated',
                "Jadwal kolam {$schedule->pond->name} diperbarui.",
                $schedule,
                ['before' => $before, 'after' => $this->snapshot($schedule)]
            );

            return $schedule;
        });
    }

    public function delete(FeedingSchedule $schedule, User $user): void
    {
        DB::transaction(function () use ($schedule, $user) {
            $before = $this->snapshot($schedule);

            $this->record($schedule, ScheduleAction::Deleted, $before, null, $user);

            $this->activity->log(
                'schedule.deleted',
                "Jadwal kolam {$schedule->pond->name} dihapus.",
                $schedule,
                ['before' => $before]
            );

            $schedule->delete();
        });
    }

    /**
     * Membatalkan perubahan terakhir pada sebuah jadwal.
     */
    public function undoLastChange(FeedingSchedule $schedule, User $user): ?ScheduleRevision
    {
        return DB::transaction(function () use ($schedule, $user) {
            /** @var Stack $stack */
            $stack = new Stack;

            $revisions = $schedule->revisions()
                ->orderBy('created_at')
                ->orderBy('id')
                ->get();

            foreach ($revisions as $revision) {
                $stack->push($revision);
            }

            /** @var ScheduleRevision|null $last */
            $last = $stack->pop();

            if ($last === null) {
                return null;
            }

            $this->restore($schedule, $last, $user);

            $last->delete();

            $this->activity->log(
                'schedule.undo',
                "Perubahan terakhir pada jadwal kolam {$schedule->pond->name} dibatalkan.",
                $schedule,
                ['revision_id' => $last->id, 'action' => $last->action->value]
            );

            return $last;
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(FeedingSchedule $schedule): array
    {
        return [
            'label' => $schedule->label,
            'feed_time' => substr((string) $schedule->feed_time, 0, 8),
            'amount_grams' => (float) $schedule->amount_grams,
            'days' => $schedule->days ?? [],
            'is_active' => (bool) $schedule->is_active,
        ];
    }

    /**
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     */
    private function record(
        FeedingSchedule $schedule,
        ScheduleAction $action,
        ?array $before,
        ?array $after,
        User $user,
    ): ScheduleRevision {
        return ScheduleRevision::create([
            'feeding_schedule_id' => $schedule->id,
            'changed_by' => $user->id,
            'action' => $action,
            'before_state' => $before,
            'after_state' => $after,
        ]);
    }

    private function restore(FeedingSchedule $schedule, ScheduleRevision $revision, User $user): void
    {
        if ($revision->action === ScheduleAction::Created) {
            $schedule->delete();

            return;
        }

        if ($schedule->trashed()) {
            $schedule->restore();
        }

        $state = $revision->before_state ?? [];

        $schedule->forceFill([
            'label' => $state['label'] ?? null,
            'feed_time' => $state['feed_time'] ?? $schedule->feed_time,
            'amount_grams' => $state['amount_grams'] ?? $schedule->amount_grams,
            'days' => $state['days'] ?? $schedule->days,
            'is_active' => $state['is_active'] ?? $schedule->is_active,
        ])->save();

        // Catat sebagai revisi pemulihan agar jejak audit tetap lengkap.
        $this->record($schedule, ScheduleAction::Restored, null, $this->snapshot($schedule), $user);
    }
}
