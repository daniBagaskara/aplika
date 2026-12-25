<?php

namespace Tests\Feature;

use App\Enums\SchoolStatus;
use App\Enums\UserRole;
use App\Models\Plan;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MultiTenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PlanSeeder::class);
    }

    public function test_school_admin_cannot_view_edit_or_delete_students_from_another_school(): void
    {
        $plan = Plan::where('code', Plan::CODE_BASIC)->firstOrFail();
        $schoolA = School::factory()->create(['name' => 'SD Harapan A', 'plan_id' => $plan->id]);
        $schoolB = School::factory()->create(['name' => 'SD Cendekia B', 'plan_id' => $plan->id]);

        $adminA = User::factory()->forSchool($schoolA, UserRole::SchoolAdmin)->create();

        $studentA = Student::factory()->create([
            'school_id' => $schoolA->id,
            'full_name' => 'Budi Siswa Sekolah A',
            'nis' => '1001',
        ]);
        $studentB = Student::factory()->create([
            'school_id' => $schoolB->id,
            'full_name' => 'Siti Siswa Sekolah B',
            'nis' => '1001', // Same NIS allowed in different school!
        ]);

        // 1. Listing only shows School A's student, never School B's student
        $indexResponse = $this->actingAs($adminA)->get(route('school.students.index'));
        $indexResponse->assertOk();
        $indexResponse->assertSee('Budi Siswa Sekolah A');
        $indexResponse->assertDontSee('Siti Siswa Sekolah B');

        // 2. Direct URL access to School B's student returns 404
        $this->actingAs($adminA)
            ->get(route('school.students.show', $studentB->id))
            ->assertNotFound();

        // 3. Direct PUT update to School B's student returns 404 and does not mutate DB
        $this->actingAs($adminA)
            ->put(route('school.students.update', $studentB->id), [
                'nis' => '9999',
                'full_name' => 'Hacked Name',
                'gender' => 'P',
                'status' => 'active',
            ])
            ->assertNotFound();

        $this->assertDatabaseHas('students', [
            'id' => $studentB->id,
            'full_name' => 'Siti Siswa Sekolah B',
        ]);

        // 4. Direct DELETE to School B's student returns 404 and does not delete DB row
        $this->actingAs($adminA)
            ->delete(route('school.students.destroy', $studentB->id))
            ->assertNotFound();

        $this->assertDatabaseHas('students', ['id' => $studentB->id]);
        $this->assertDatabaseHas('students', ['id' => $studentA->id]);
    }

    public function test_creating_student_always_enforces_authenticated_school_id(): void
    {
        $plan = Plan::where('code', Plan::CODE_BASIC)->firstOrFail();
        $schoolA = School::factory()->create(['plan_id' => $plan->id]);
        $schoolB = School::factory()->create(['plan_id' => $plan->id]);

        $adminA = User::factory()->forSchool($schoolA, UserRole::SchoolAdmin)->create();

        $this->actingAs($adminA)->post(route('school.students.store'), [
            'school_id' => $schoolB->id, // Forged cross-tenant payload
            'nis' => '202699',
            'full_name' => 'Andi Pratama',
            'gender' => 'L',
        ])->assertRedirect(route('school.students.index'));

        $this->assertDatabaseHas('students', [
            'nis' => '202699',
            'full_name' => 'Andi Pratama',
            'school_id' => $schoolA->id,
        ]);
    }

    public function test_school_admin_cannot_manage_users_of_another_school(): void
    {
        $plan = Plan::where('code', Plan::CODE_PRO)->firstOrFail();
        $schoolA = School::factory()->create(['plan_id' => $plan->id]);
        $schoolB = School::factory()->create(['plan_id' => $plan->id]);

        $adminA = User::factory()->forSchool($schoolA, UserRole::SchoolAdmin)->create();
        $userB = User::factory()->forSchool($schoolB, UserRole::Teacher)->create([
            'name' => 'Guru Sekolah B',
        ]);

        $this->actingAs($adminA)
            ->get(route('school.users.index'))
            ->assertOk()
            ->assertDontSee('Guru Sekolah B');

        $this->actingAs($adminA)
            ->get(route('school.users.edit', $userB->id))
            ->assertNotFound();

        $this->actingAs($adminA)
            ->delete(route('school.users.destroy', $userB->id))
            ->assertNotFound();

        $this->assertDatabaseHas('users', ['id' => $userB->id]);
    }

    public function test_super_admin_can_monitor_all_schools_and_onboard_new_tenant(): void
    {
        $planPro = Plan::where('code', Plan::CODE_PRO)->firstOrFail();
        $schoolA = School::factory()->create(['name' => 'TK Tunas Bangsa', 'plan_id' => $planPro->id]);
        $schoolB = School::factory()->create(['name' => 'SMP Pelita Nusantara', 'plan_id' => $planPro->id]);

        $superAdmin = User::factory()->superAdmin()->create();

        // Super Admin sees all schools without single-tenant restriction
        $this->actingAs($superAdmin)
            ->get(route('super-admin.schools.index'))
            ->assertOk()
            ->assertSee($schoolA->name)
            ->assertSee($schoolB->name);

        // Super Admin creates a new school + initial school_admin
        $createResponse = $this->actingAs($superAdmin)->post(route('super-admin.schools.store'), [
            'name' => 'SDIT Al-Hikmah',
            'npsn_or_code' => '20998877',
            'email' => 'info@alhikmah.sch.id',
            'phone' => '08123456789',
            'address' => 'Jl. Merdeka No. 45',
            'active_academic_year' => '2026/2027',
            'plan_id' => $planPro->id,
            'status' => SchoolStatus::Trial->value,
            'trial_ends_at' => now()->addDays(14)->format('Y-m-d'),
            'admin_name' => 'Operator Al-Hikmah',
            'admin_email' => 'operator@alhikmah.sch.id',
            'admin_password' => 'password123',
            'admin_password_confirmation' => 'password123',
        ]);

        $newSchool = School::where('npsn_or_code', '20998877')->firstOrFail();
        $createResponse->assertRedirect(route('super-admin.schools.show', $newSchool));

        $this->assertDatabaseHas('users', [
            'school_id' => $newSchool->id,
            'email' => 'operator@alhikmah.sch.id',
            'role' => UserRole::SchoolAdmin->value,
        ]);
    }
}
