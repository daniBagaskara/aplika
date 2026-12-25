<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Plan;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlanFeatureAndQuotaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PlanSeeder::class);
    }

    public function test_basic_plan_has_full_access_to_all_administrative_modules(): void
    {
        $basicPlan = Plan::where('code', Plan::CODE_BASIC)->firstOrFail();
        $school = School::factory()->create(['plan_id' => $basicPlan->id]);
        $admin = User::factory()->forSchool($school, UserRole::SchoolAdmin)->create();

        // All administrative modules are fully accessible on Basic
        $this->actingAs($admin)->get(route('school.ppdb.index'))->assertOk();
        $this->actingAs($admin)->get(route('school.ppdb.waves.index'))->assertOk();
        $this->actingAs($admin)->get(route('school.students.index'))->assertOk();
        $this->actingAs($admin)->get(route('school.classes.index'))->assertOk();
        $this->actingAs($admin)->get(route('school.class-categories.index'))->assertOk();
        $this->actingAs($admin)->get(route('school.terms.index'))->assertOk();
        $this->actingAs($admin)->get(route('school.subjects.index'))->assertOk();
        $this->actingAs($admin)->get(route('school.schedules.index'))->assertOk();
        $this->actingAs($admin)->get(route('school.grades.index'))->assertOk();
        $this->actingAs($admin)->get(route('school.report-templates.index'))->assertOk();
        $this->actingAs($admin)->get(route('school.reports.index'))->assertOk();
        $this->actingAs($admin)->get(route('school.exams.index'))->assertOk();
        $this->actingAs($admin)->get(route('school.opportunities.index'))->assertOk();
        $this->actingAs($admin)->get(route('school.letters.index'))->assertOk();
        $this->actingAs($admin)->get(route('school.letter-templates.index'))->assertOk();
        $this->actingAs($admin)->get(route('school.attendance.index'))->assertOk();
        $this->actingAs($admin)->get(route('school.attendance.analytics'))->assertOk();
        $this->actingAs($admin)->get(route('school.finance.index'))->assertOk();
        $this->actingAs($admin)->get(route('school.finance.report'))->assertOk();
        $this->actingAs($admin)->get(route('school.inventory.index'))->assertOk();
        $this->actingAs($admin)->get(route('school.units.index'))->assertOk();

        // Only Student Portal / Student Account generation is locked on Basic
        $this->actingAs($admin)
            ->get(route('school.student-accounts.index'))
            ->assertForbidden()
            ->assertSee('PRO');
    }

    public function test_plan_student_account_quotas_are_0_1000_5000(): void
    {
        $basic = Plan::where('code', Plan::CODE_BASIC)->firstOrFail();
        $pro = Plan::where('code', Plan::CODE_PRO)->firstOrFail();
        $premium = Plan::where('code', Plan::CODE_PREMIUM)->firstOrFail();

        $this->assertSame(0, $basic->max_student_accounts);
        $this->assertFalse($basic->allowsStudentPortal());

        $this->assertSame(1000, $pro->max_student_accounts);
        $this->assertTrue($pro->allowsStudentPortal());

        $this->assertSame(5000, $premium->max_student_accounts);
        $this->assertTrue($premium->allowsStudentPortal());

        // Data induk & staf are unlimited for archiving alumni and smooth administration
        $this->assertNull($basic->max_students);
        $this->assertNull($basic->max_users);
    }

    public function test_pro_plan_rejects_student_account_beyond_quota_and_frees_slot_on_graduation(): void
    {
        $pro = Plan::where('code', Plan::CODE_PRO)->firstOrFail();
        // Temporarily tighten quota to 2 for a fast realistic boundary test
        $pro->update(['max_student_accounts' => 2]);

        $school = School::factory()->create(['plan_id' => $pro->id]);
        $admin = User::factory()->forSchool($school, UserRole::SchoolAdmin)->create();

        $s1 = Student::factory()->create(['school_id' => $school->id, 'status' => 'active']);
        $s2 = Student::factory()->create(['school_id' => $school->id, 'status' => 'active']);
        $s3 = Student::factory()->create(['school_id' => $school->id, 'status' => 'active']);

        // Generating first 2 student portal accounts succeeds (does NOT consume staff quota)
        $this->actingAs($admin)->post(route('school.student-accounts.generate'), [
            'scope' => 'selected',
            'student_ids' => [$s1->id, $s2->id],
        ])->assertRedirect(route('school.student-accounts.index'));

        $this->assertNotNull($s1->fresh()->user_id);
        $this->assertNotNull($s2->fresh()->user_id);

        // 3rd student account rejected because active portal quota 2/2 is full
        $this->actingAs($admin)
            ->from(route('school.student-accounts.index'))
            ->post(route('school.student-accounts.generate'), [
                'scope' => 'selected',
                'student_ids' => [$s3->id],
            ])
            ->assertRedirect(route('school.student-accounts.index'))
            ->assertSessionHasErrors('quota');

        $this->assertNull($s3->fresh()->user_id);

        // Graduating s1 automatically deactivates its portal account and frees up 1 slot
        $this->actingAs($admin)->post(route('school.students.promotion.process'), [
            'action' => 'graduate',
            'student_ids' => [$s1->id],
        ])->assertRedirect(route('school.students.promotion.form'));

        $this->assertSame('graduated', $s1->fresh()->status);
        $this->assertFalse(User::withoutSchoolScope()->find($s1->fresh()->user_id)->is_active);

        // Now s3 can receive an account using the freed slot!
        $this->actingAs($admin)->post(route('school.student-accounts.generate'), [
            'scope' => 'selected',
            'student_ids' => [$s3->id],
        ])->assertRedirect(route('school.student-accounts.index'));

        $this->assertNotNull($s3->fresh()->user_id);
    }

    public function test_custom_plan_limits_still_enforce_max_students_and_max_users(): void
    {
        $customPlan = Plan::factory()->create([
            'max_students' => 1,
            'max_users' => 2,
            'max_student_accounts' => 10,
            'features_json' => PlanSeeder::defaultFeaturesForTier(Plan::CODE_PRO),
        ]);

        $school = School::factory()->create(['plan_id' => $customPlan->id]);
        $admin = User::factory()->forSchool($school, UserRole::SchoolAdmin)->create();

        Student::factory()->create(['school_id' => $school->id, 'status' => 'active']);
        Student::factory()->create(['school_id' => $school->id, 'status' => 'graduated']);

        $this->actingAs($admin)
            ->from(route('school.students.index'))
            ->post(route('school.students.store'), [
                'nis' => 'ACT-0002',
                'full_name' => 'Siswa Baru',
                'gender' => 'P',
                'status' => 'active',
            ])
            ->assertRedirect(route('school.students.index'))
            ->assertSessionHasErrors('quota');
    }
}
