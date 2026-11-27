<?php

namespace Tests\Feature;

use App\Livewire\Devices\Index as DeviceIndex;
use App\Livewire\Farms\Index as FarmIndex;
use App\Models\Device;
use App\Models\Farm;
use App\Models\Pond;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_peternak_cannot_view_another_peternak_farm(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $farm = Farm::factory()->create(['owner_id' => $owner->id]);

        $this->actingAs($other)
            ->get(route('farms.show', $farm))
            ->assertForbidden();
    }

    public function test_peternak_cannot_edit_another_peternak_pond(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $farm = Farm::factory()->create(['owner_id' => $owner->id]);
        $pond = Pond::factory()->create(['farm_id' => $farm->id]);

        $this->actingAs($other)
            ->get(route('ponds.edit', $pond))
            ->assertForbidden();
    }

    public function test_admin_can_view_all_farms(): void
    {
        $admin = User::factory()->admin()->create();
        $farmA = Farm::factory()->create();
        $farmB = Farm::factory()->create();

        $this->actingAs($admin);

        Livewire::test(FarmIndex::class)
            ->assertSee($farmA->name)
            ->assertSee($farmB->name);
    }

    public function test_peternak_only_sees_own_farms_in_index(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $ownFarm = Farm::factory()->create(['owner_id' => $owner->id]);
        $otherFarm = Farm::factory()->create(['owner_id' => $other->id]);

        $this->actingAs($owner);

        Livewire::test(FarmIndex::class)
            ->assertSee($ownFarm->name)
            ->assertDontSee($otherFarm->name);
    }

    public function test_teknisi_only_sees_assigned_devices(): void
    {
        $teknisi = User::factory()->teknisi()->create();
        $otherTeknisi = User::factory()->teknisi()->create();

        $pond = Pond::factory()->create();

        $assigned = Device::factory()->create([
            'pond_id' => $pond->id,
            'technician_id' => $teknisi->id,
            'name' => 'Perangkat Saya',
        ]);

        $notAssigned = Device::factory()->create([
            'pond_id' => $pond->id,
            'technician_id' => $otherTeknisi->id,
            'name' => 'Perangkat Lain',
        ]);

        $this->actingAs($teknisi);

        Livewire::test(DeviceIndex::class)
            ->assertSee($assigned->device_code)
            ->assertDontSee($notAssigned->device_code);
    }

    public function test_teknisi_cannot_create_farm(): void
    {
        $teknisi = User::factory()->teknisi()->create();

        $this->actingAs($teknisi)
            ->get(route('farms.create'))
            ->assertForbidden();
    }

    public function test_non_admin_cannot_access_user_management(): void
    {
        $peternak = User::factory()->create();

        $this->actingAs($peternak)
            ->get(route('users.index'))
            ->assertForbidden();
    }

    public function test_admin_can_access_user_management(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('users.index'))
            ->assertOk();
    }
}
