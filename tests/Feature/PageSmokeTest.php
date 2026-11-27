<?php

namespace Tests\Feature;

use App\Models\Device;
use App\Models\Farm;
use App\Models\FeedCommand;
use App\Models\FeedingLog;
use App\Models\FeedingSchedule;
use App\Models\Pond;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Smoke test seluruh halaman utama untuk memastikan tidak ada error render.
 */
class PageSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_pages_render_for_peternak(): void
    {
        $user = User::factory()->create();
        $farm = Farm::factory()->create(['owner_id' => $user->id]);
        $pond = Pond::factory()->create(['farm_id' => $farm->id]);
        $device = Device::factory()->create(['pond_id' => $pond->id]);
        $schedule = FeedingSchedule::factory()->create(['pond_id' => $pond->id, 'created_by' => $user->id]);

        $log = FeedingLog::factory()->create([
            'pond_id' => $pond->id,
            'device_id' => $device->id,
            'feeding_schedule_id' => $schedule->id,
        ]);

        $this->actingAs($user);

        $routes = [
            route('dashboard'),
            route('farms.index'),
            route('farms.create'),
            route('farms.show', $farm),
            route('farms.edit', $farm),
            route('ponds.index'),
            route('ponds.create'),
            route('ponds.show', $pond),
            route('ponds.edit', $pond),
            route('devices.index'),
            route('devices.create'),
            route('devices.edit', $device),
            route('schedules.index'),
            route('schedules.create'),
            route('schedules.edit', $schedule),
            route('simulation.index'),
            route('history.index'),
            route('history.show', $log),
            route('reports.index'),
            route('profile.edit'),
            route('lab.index'),
            route('lab.stack'),
            route('lab.queue'),
            route('lab.linked-list'),
            route('lab.recursion'),
            route('lab.tree'),
            route('lab.graph'),
            route('lab.database'),
        ];

        foreach ($routes as $url) {
            $this->assertPageRenders($url);
        }
    }

    private function assertPageRenders(string $url): void
    {
        $response = $this->get($url);

        $this->assertSame(
            200,
            $response->getStatusCode(),
            "Halaman gagal dirender: {$url} — ".($response->exception?->getMessage() ?? 'tanpa exception')
        );
    }

    public function test_admin_pages_render(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin);

        $this->assertPageRenders(route('users.index'));
        $this->assertPageRenders(route('activity.index'));
        $this->assertPageRenders(route('farms.index'));
        $this->assertPageRenders(route('reports.index'));
    }

    public function test_teknisi_pages_render(): void
    {
        $teknisi = User::factory()->teknisi()->create();
        $pond = Pond::factory()->create();
        Device::factory()->create(['pond_id' => $pond->id, 'technician_id' => $teknisi->id]);

        $this->actingAs($teknisi);

        $this->assertPageRenders(route('dashboard'));
        $this->assertPageRenders(route('devices.index'));
        $this->assertPageRenders(route('history.index'));
        $this->assertPageRenders(route('reports.index'));
        $this->assertPageRenders(route('simulation.index'));
        $this->assertPageRenders(route('lab.graph'));
        $this->assertPageRenders(route('lab.database'));
    }

    public function test_csv_export_streams_content(): void
    {
        $user = User::factory()->create();
        $farm = Farm::factory()->create(['owner_id' => $user->id]);
        $pond = Pond::factory()->create(['farm_id' => $farm->id]);

        FeedingLog::factory()->create(['pond_id' => $pond->id]);

        $this->actingAs($user);

        $response = $this->get(route('reports.export', [
            'from' => today()->subDays(7)->toDateString(),
            'to' => today()->toDateString(),
        ]));

        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }

    public function test_feed_command_artisan_command_runs(): void
    {
        $user = User::factory()->create();
        $farm = Farm::factory()->create(['owner_id' => $user->id]);
        $pond = Pond::factory()->create(['farm_id' => $farm->id]);
        Device::factory()->create(['pond_id' => $pond->id]);

        FeedingSchedule::factory()->create([
            'pond_id' => $pond->id,
            'feed_time' => '00:00:01',
            'days' => [now()->isoWeekday()],
        ]);

        $this->artisan('feeding:run-due')
            ->assertSuccessful();

        $this->assertSame(1, FeedCommand::count());
    }
}
