<?php

namespace Tests\Feature;

use App\Livewire\Farms\Form as FarmForm;
use App\Livewire\Farms\Index as FarmIndex;
use App\Models\Farm;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class FarmManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_peternak_can_create_farm_owned_by_self(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        Livewire::test(FarmForm::class)
            ->set('name', 'Peternakan Baru Sejahtera')
            ->set('city', 'Sidoarjo')
            ->set('province', 'Jawa Timur')
            ->call('save')
            ->assertHasNoErrors();

        $farm = Farm::where('name', 'Peternakan Baru Sejahtera')->first();

        $this->assertNotNull($farm);
        $this->assertSame($user->id, $farm->owner_id);
        $this->assertNotEmpty($farm->code);
    }

    public function test_farm_name_is_required(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        Livewire::test(FarmForm::class)
            ->set('name', '')
            ->call('save')
            ->assertHasErrors(['name' => 'required']);
    }

    public function test_peternak_can_update_own_farm(): void
    {
        $user = User::factory()->create();
        $farm = Farm::factory()->create(['owner_id' => $user->id]);

        $this->actingAs($user);

        Livewire::test(FarmForm::class, ['farm' => $farm])
            ->set('name', 'Nama Diperbarui')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('Nama Diperbarui', $farm->fresh()->name);
    }

    public function test_farm_delete_uses_soft_delete(): void
    {
        $user = User::factory()->create();
        $farm = Farm::factory()->create(['owner_id' => $user->id]);

        $this->actingAs($user);

        Livewire::test(FarmIndex::class)
            ->call('confirmDelete', $farm->id)
            ->call('delete');

        $this->assertSoftDeleted('farms', ['id' => $farm->id]);
    }

    public function test_peternak_cannot_delete_another_users_farm(): void
    {
        $user = User::factory()->create();
        $otherFarm = Farm::factory()->create();

        $this->actingAs($user);

        // Data milik peternak lain tidak ditemukan pada scope pengguna (anti-IDOR).
        $this->expectException(ModelNotFoundException::class);

        Livewire::test(FarmIndex::class)
            ->call('confirmDelete', $otherFarm->id);

        $this->assertNotSoftDeleted('farms', ['id' => $otherFarm->id]);
    }
}
