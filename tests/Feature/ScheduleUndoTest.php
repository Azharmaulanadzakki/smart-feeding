<?php

namespace Tests\Feature;

use App\Enums\ScheduleAction;
use App\Livewire\Schedules\Form as ScheduleForm;
use App\Models\Farm;
use App\Models\FeedingSchedule;
use App\Models\Pond;
use App\Models\ScheduleRevision;
use App\Models\User;
use App\Services\ScheduleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ScheduleUndoTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{0: User, 1: FeedingSchedule}
     */
    private function scheduleContext(): array
    {
        $user = User::factory()->create();
        $farm = Farm::factory()->create(['owner_id' => $user->id]);
        $pond = Pond::factory()->create(['farm_id' => $farm->id]);

        $schedule = FeedingSchedule::factory()->create([
            'pond_id' => $pond->id,
            'created_by' => $user->id,
            'feed_time' => '07:00:00',
            'amount_grams' => 500,
            'days' => [1, 2, 3, 4, 5, 6, 7],
        ]);

        return [$user, $schedule];
    }

    public function test_update_then_undo_restores_previous_state(): void
    {
        [$user, $schedule] = $this->scheduleContext();
        $service = app(ScheduleService::class);

        $service->update($schedule, ['amount_grams' => 900], $user);

        $this->assertEqualsWithDelta(900.0, (float) $schedule->fresh()->amount_grams, 0.01);
        $this->assertSame(1, ScheduleRevision::where('feeding_schedule_id', $schedule->id)->count());

        $service->undoLastChange($schedule, $user);

        $this->assertEqualsWithDelta(500.0, (float) $schedule->fresh()->amount_grams, 0.01);
        $this->assertSame(0, ScheduleRevision::where('feeding_schedule_id', $schedule->id)
            ->where('action', ScheduleAction::Updated->value)
            ->count());
    }

    public function test_delete_then_undo_restores_schedule(): void
    {
        [$user, $schedule] = $this->scheduleContext();
        $service = app(ScheduleService::class);

        $service->delete($schedule, $user);

        $this->assertSoftDeleted('feeding_schedules', ['id' => $schedule->id]);

        $service->undoLastChange($schedule, $user);

        $this->assertNotSoftDeleted('feeding_schedules', ['id' => $schedule->id]);
        $this->assertSame('07:00:00', (string) $schedule->fresh()->feed_time);
    }

    public function test_undo_without_revision_returns_null(): void
    {
        [$user, $schedule] = $this->scheduleContext();

        $result = app(ScheduleService::class)->undoLastChange($schedule, $user);

        $this->assertNull($result);
    }

    public function test_duplicate_schedule_time_is_rejected(): void
    {
        [$user, $schedule] = $this->scheduleContext();
        $pond = $schedule->pond;

        $this->actingAs($user);

        Livewire::test(ScheduleForm::class)
            ->set('pond_id', (string) $pond->id)
            ->set('feed_time', '07:00')
            ->set('amount_grams', '400')
            ->set('days', [1, 2])
            ->call('save')
            ->assertHasErrors('feed_time');

        $this->assertSame(1, FeedingSchedule::where('pond_id', $pond->id)->count());
    }

    public function test_schedule_requires_at_least_one_day(): void
    {
        [$user, $schedule] = $this->scheduleContext();

        $this->actingAs($user);

        Livewire::test(ScheduleForm::class)
            ->set('pond_id', (string) $schedule->pond_id)
            ->set('feed_time', '09:00')
            ->set('amount_grams', '300')
            ->set('days', [])
            ->call('save')
            ->assertHasErrors('days');
    }
}
