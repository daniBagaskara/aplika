<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Asset;
use App\Models\Plan;
use App\Models\School;
use App\Models\User;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryAssetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PlanSeeder::class);
    }

    public function test_basic_and_pro_school_admin_can_crud_assets(): void
    {
        $basicPlan = Plan::where('code', Plan::CODE_BASIC)->firstOrFail();
        $proPlan = Plan::where('code', Plan::CODE_PRO)->firstOrFail();

        $schoolBasic = School::factory()->create(['plan_id' => $basicPlan->id]);
        $adminBasic = User::factory()->forSchool($schoolBasic, UserRole::SchoolAdmin)->create();
        $this->actingAs($adminBasic)->get(route('school.inventory.index'))->assertOk();

        $schoolPro = School::factory()->create(['plan_id' => $proPlan->id]);
        $adminPro = User::factory()->forSchool($schoolPro, UserRole::SchoolAdmin)->create();

        $this->actingAs($adminPro)->post(route('school.inventory.store'), [
            'asset_code' => 'INV-2026-01',
            'name' => 'Laptop Laboratorium',
            'category' => 'Elektronik',
            'location' => 'Lab Komputer',
            'condition' => Asset::CONDITION_GOOD,
            'quantity' => 15,
            'person_in_charge' => 'Operator IT',
        ])->assertRedirect(route('school.inventory.index'));

        $asset = Asset::withoutSchoolScope()->where('school_id', $schoolPro->id)->firstOrFail();
        $this->assertSame('Laptop Laboratorium', $asset->name);

        $this->actingAs($adminPro)->put(route('school.inventory.update', $asset), [
            'asset_code' => 'INV-2026-01',
            'name' => 'Laptop Laboratorium',
            'category' => 'Elektronik',
            'location' => 'Lab Komputer',
            'condition' => Asset::CONDITION_MINOR_DAMAGE,
            'quantity' => 14,
            'person_in_charge' => 'Operator IT',
        ])->assertRedirect(route('school.inventory.index'));

        $this->assertSame(Asset::CONDITION_MINOR_DAMAGE, $asset->fresh()->condition);

        $this->actingAs($adminPro)->delete(route('school.inventory.destroy', $asset))
            ->assertRedirect(route('school.inventory.index'));
        $this->assertDatabaseMissing('assets', ['id' => $asset->id]);
    }

    public function test_assets_are_isolated_across_tenants(): void
    {
        $proPlan = Plan::where('code', Plan::CODE_PRO)->firstOrFail();
        $schoolA = School::factory()->create(['plan_id' => $proPlan->id]);
        $schoolB = School::factory()->create(['plan_id' => $proPlan->id]);

        $adminA = User::factory()->forSchool($schoolA, UserRole::SchoolAdmin)->create();
        $assetB = Asset::factory()->create(['school_id' => $schoolB->id, 'name' => 'Aset Rahasia B']);

        $this->actingAs($adminA)->get(route('school.inventory.index'))->assertOk()->assertDontSee('Aset Rahasia B');
        $this->actingAs($adminA)->get(route('school.inventory.edit', $assetB->id))->assertNotFound();
        $this->actingAs($adminA)->delete(route('school.inventory.destroy', $assetB->id))->assertNotFound();
        $this->assertDatabaseHas('assets', ['id' => $assetB->id]);
    }
}
