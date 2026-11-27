<?php

namespace Tests\Feature;

use App\Enums\FeedCommandStatus;
use App\Enums\FeedingStatus;
use App\Livewire\Simulation\Index as SimulationIndex;
use App\Models\Device;
use App\Models\Farm;
use App\Models\FeedCommand;
use App\Models\FeedingLog;
use App\Models\FeedingSchedule;
use App\Models\Pond;
use App\Models\User;
use App\Services\Feeding\FeedingService;
use App\Services\Feeding\ScheduleRunner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class FeedingSimulationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Simulasi selalu sukses kecuali test secara eksplisit mengubahnya.
        config(['feeding.simulator.failure_rate' => 0]);
    }

    /**
     * @return array{0: User, 1: Farm, 2: Pond, 3: Device}
     */
    private function pondContext(): array
    {
        $user = User::factory()->create();
        $farm = Farm::factory()->create(['owner_id' => $user->id]);
        $pond = Pond::factory()->create(['farm_id' => $farm->id]);
        $device = Device::factory()->create(['pond_id' => $pond->id, 'technician_id' => null]);

        return [$user, $farm, $pond, $device];
    }

    public function test_manual_feeding_creates_command_and_log(): void
    {
        [$user, , $pond] = $this->pondContext();

        $this->actingAs($user);

        Livewire::test(SimulationIndex::class)
            ->set('pondId', (string) $pond->id)
            ->set('amount', '500')
            ->call('feed')
            ->assertHasNoErrors();

        $this->assertDatabaseCount('feed_commands', 1);
        $this->assertDatabaseCount('feeding_logs', 1);

        $command = FeedCommand::first();
        $log = FeedingLog::first();

        $this->assertSame(FeedCommandStatus::Success, $command->status);
        $this->assertSame(FeedingStatus::Success, $log->status);
        $this->assertEqualsWithDelta(500.0, (float) $log->amount_grams, 0.01);
        $this->assertSame($command->id, $log->feed_command_id);
    }

    public function test_double_click_does_not_create_duplicate_command(): void
    {
        [$user, , $pond] = $this->pondContext();

        $this->actingAs($user);

        $component = Livewire::test(SimulationIndex::class)
            ->set('pondId', (string) $pond->id)
            ->set('amount', '300');

        $component->call('feed');
        $component->call('feed');

        $this->assertDatabaseCount('feed_commands', 1);
        $this->assertDatabaseCount('feeding_logs', 1);
    }

    public function test_queue_is_processed_in_fifo_order(): void
    {
        [$user, , $pond, $device] = $this->pondContext();

        $first = FeedCommand::create([
            'device_id' => $device->id,
            'pond_id' => $pond->id,
            'requested_by' => $user->id,
            'amount_grams' => 100,
            'status' => FeedCommandStatus::Pending,
            'dedupe_key' => 'fifo-1',
            'queued_at' => now()->subMinutes(3),
        ]);

        $second = FeedCommand::create([
            'device_id' => $device->id,
            'pond_id' => $pond->id,
            'requested_by' => $user->id,
            'amount_grams' => 200,
            'status' => FeedCommandStatus::Pending,
            'dedupe_key' => 'fifo-2',
            'queued_at' => now()->subMinutes(2),
        ]);

        $third = FeedCommand::create([
            'device_id' => $device->id,
            'pond_id' => $pond->id,
            'requested_by' => $user->id,
            'amount_grams' => 300,
            'status' => FeedCommandStatus::Pending,
            'dedupe_key' => 'fifo-3',
            'queued_at' => now()->subMinute(),
        ]);

        $this->actingAs($user);

        Livewire::test(SimulationIndex::class)->call('processQueue');

        $processedOrder = FeedingLog::query()
            ->orderBy('id')
            ->pluck('feed_command_id')
            ->all();

        $this->assertSame([$first->id, $second->id, $third->id], $processedOrder);
        $this->assertSame(0, FeedCommand::query()->pending()->count());
    }

    public function test_schedule_runner_queues_due_schedule_only_once_per_day(): void
    {
        [$user, $farm, $pond] = $this->pondContext();

        FeedingSchedule::factory()->create([
            'pond_id' => $pond->id,
            'created_by' => $user->id,
            'feed_time' => '00:00:05',
            'days' => [now()->isoWeekday()],
            'amount_grams' => 450,
            'is_active' => true,
        ]);

        $runner = app(ScheduleRunner::class);

        $first = $runner->runDue($user);
        $second = $runner->runDue($user);

        $this->assertSame(1, $first['queued']);
        $this->assertSame(0, $second['queued']);
        $this->assertDatabaseCount('feed_commands', 1);

        app(FeedingService::class)->processPending(user: $user);

        $this->assertDatabaseCount('feeding_logs', 1);
    }

    public function test_failed_simulation_creates_notification_for_owner(): void
    {
        config(['feeding.simulator.failure_rate' => 1]);

        [$user, , $pond] = $this->pondContext();

        $this->actingAs($user);

        Livewire::test(SimulationIndex::class)
            ->set('pondId', (string) $pond->id)
            ->set('amount', '250')
            ->call('feed');

        $log = FeedingLog::first();

        $this->assertSame(FeedingStatus::Failed, $log->status);
        $this->assertDatabaseCount('notifications', 1);
        $this->assertSame(1, $user->fresh()->unreadNotifications()->count());
    }

    public function test_pond_without_device_cannot_be_fed(): void
    {
        $user = User::factory()->create();
        $farm = Farm::factory()->create(['owner_id' => $user->id]);
        $pond = Pond::factory()->create(['farm_id' => $farm->id]);

        $this->actingAs($user);

        Livewire::test(SimulationIndex::class)
            ->set('pondId', (string) $pond->id)
            ->set('amount', '200')
            ->call('feed');

        $this->assertDatabaseCount('feed_commands', 0);
    }
}
