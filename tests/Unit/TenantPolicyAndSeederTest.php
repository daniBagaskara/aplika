<?php

namespace Tests\Unit;

use App\Enums\UserRole;
use App\Models\Plan;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use App\Policies\TenantModelPolicy;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantPolicyAndSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_is_idempotent_when_executed_multiple_times(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(3, Plan::query()->count());
        $this->assertSame(
            1,
            User::withoutSchoolScope()->where('role', UserRole::SuperAdmin->value)->count()
        );
    }

    public function test_tenant_model_policy_strictly_blocks_cross_school_access(): void
    {
        $this->seed(PlanSeeder::class);
        $plan = Plan::where('code', Plan::CODE_BASIC)->firstOrFail();

        $schoolA = School::factory()->create(['plan_id' => $plan->id]);
        $schoolB = School::factory()->create(['plan_id' => $plan->id]);

        $adminA = User::factory()->forSchool($schoolA, UserRole::SchoolAdmin)->create();
        $superAdmin = User::factory()->superAdmin()->create();

        $studentA = Student::factory()->create(['school_id' => $schoolA->id]);
        $studentB = Student::factory()->create(['school_id' => $schoolB->id]);

        $policy = new TenantModelPolicy();

        $this->assertTrue($policy->view($adminA, $studentA));
        $this->assertFalse($policy->view($adminA, $studentB));
        $this->assertFalse($policy->update($adminA, $studentB));
        $this->assertFalse($policy->delete($adminA, $studentB));

        $this->assertTrue($policy->view($superAdmin, $studentA));
        $this->assertTrue($policy->view($superAdmin, $studentB));
    }
}
