<?php

namespace Tests\Feature;

use App\Livewire\Ponds\Index as PondIndex;
use App\Models\Farm;
use App\Models\Pond;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class SearchAndPaginationTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_filters_ponds_server_side(): void
    {
        $user = User::factory()->create();
        $farm = Farm::factory()->create(['owner_id' => $user->id]);

        Pond::factory()->create(['farm_id' => $farm->id, 'name' => 'Kolam Alpha']);
        Pond::factory()->create(['farm_id' => $farm->id, 'name' => 'Kolam Beta']);

        $this->actingAs($user);

        Livewire::test(PondIndex::class)
            ->set('search', 'Alpha')
            ->assertSee('Kolam Alpha')
            ->assertDontSee('Kolam Beta');
    }

    public function test_pagination_limits_records_per_page(): void
    {
        $user = User::factory()->create();
        $farm = Farm::factory()->create(['owner_id' => $user->id]);

        Pond::factory()->count(25)->create(['farm_id' => $farm->id]);

        $this->actingAs($user);

        Livewire::test(PondIndex::class)
            ->assertViewHas('ponds', fn ($ponds) => $ponds->count() === 10 && $ponds->total() === 25)
            ->call('gotoPage', 3)
            ->assertViewHas('ponds', fn ($ponds) => $ponds->count() === 5);
    }

    public function test_sorting_by_name_toggles_direction(): void
    {
        $user = User::factory()->create();
        $farm = Farm::factory()->create(['owner_id' => $user->id]);

        Pond::factory()->create(['farm_id' => $farm->id, 'name' => 'Zeta']);
        Pond::factory()->create(['farm_id' => $farm->id, 'name' => 'Astra']);

        $this->actingAs($user);

        Livewire::test(PondIndex::class)
            ->call('sortBy', 'name')
            ->assertSet('sortDirection', 'desc');
    }

    public function test_status_filter_is_applied(): void
    {
        $user = User::factory()->create();
        $farm = Farm::factory()->create(['owner_id' => $user->id]);

        Pond::factory()->create(['farm_id' => $farm->id, 'name' => 'Kolam Aktif']);
        Pond::factory()->inactive()->create(['farm_id' => $farm->id, 'name' => 'Kolam Nonaktif']);

        $this->actingAs($user);

        Livewire::test(PondIndex::class)
            ->set('status', 'inactive')
            ->assertSee('Kolam Nonaktif')
            ->assertDontSee('Kolam Aktif');
    }

    public function test_pond_listing_does_not_produce_n_plus_one_queries(): void
    {
        $user = User::factory()->create();
        $farm = Farm::factory()->create(['owner_id' => $user->id]);

        Pond::factory()->count(3)->create(['farm_id' => $farm->id]);

        $this->actingAs($user);

        DB::flushQueryLog();
        DB::enableQueryLog();

        $ponds = Pond::query()
            ->with(['farm:id,name', 'area:id,name'])
            ->withCount('devices')
            ->paginate(15);

        foreach ($ponds as $pond) {
            $pond->farm?->name;
            $pond->area?->name;
            $pond->devices_count;
        }

        $queriesForThreeRows = count(DB::getQueryLog());

        Pond::factory()->count(12)->create(['farm_id' => $farm->id]);

        DB::flushQueryLog();

        $ponds = Pond::query()
            ->with(['farm:id,name', 'area:id,name'])
            ->withCount('devices')
            ->paginate(15);

        foreach ($ponds as $pond) {
            $pond->farm?->name;
            $pond->area?->name;
            $pond->devices_count;
        }

        $queriesForFifteenRows = count(DB::getQueryLog());

        // Jumlah query tidak boleh tumbuh mengikuti jumlah baris (N+1).
        $this->assertSame($queriesForThreeRows, $queriesForFifteenRows);
        $this->assertLessThanOrEqual(4, $queriesForFifteenRows);

        DB::disableQueryLog();
    }
}
