<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\AcademicClass;
use App\Models\AcademicTerm;
use App\Models\FeeType;
use App\Models\Plan;
use App\Models\ReportTemplate;
use App\Models\School;
use App\Models\SchoolHoliday;
use App\Models\Subject;
use App\Models\User;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuickSetupAndHelpTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PlanSeeder::class);
    }

    public function test_school_admin_can_run_one_click_quick_setup_idempotently(): void
    {
        $proPlan = Plan::where('code', Plan::CODE_PRO)->firstOrFail();
        $school = School::factory()->create(['plan_id' => $proPlan->id]);
        $admin = User::factory()->forSchool($school, UserRole::SchoolAdmin)->create();

        // Dashboard shows Onboarding Checklist for fresh school
        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Langkah Cepat Persiapan Sekolah')
            ->assertSee('Cari menu...');

        // Open Quick Setup page
        $this->actingAs($admin)
            ->get(route('school.setup.index'))
            ->assertOk()
            ->assertSee('Generator Paket Awal 1-Klik');

        $payload = [
            'level' => 'smp',
            'academic_year' => '2026/2027',
            'active_semester' => 'ganjil',
            'classes_per_level' => 2,
            'school_days_mode' => '5days',
            'create_terms' => 1,
            'create_holidays' => 1,
            'create_subjects' => 1,
            'create_classes' => 1,
            'create_fee_types' => 1,
            'create_report_template' => 1,
        ];

        // First run creates complete SMP starter pack
        $this->actingAs($admin)
            ->post(route('school.setup.apply'), $payload)
            ->assertRedirect(route('school.setup.index'))
            ->assertSessionHas('success');

        $this->assertSame(2, AcademicTerm::withoutSchoolScope()->where('school_id', $school->id)->count());
        $this->assertSame(7, SchoolHoliday::withoutSchoolScope()->where('school_id', $school->id)->count());
        $this->assertSame(11, Subject::withoutSchoolScope()->where('school_id', $school->id)->count());
        $this->assertSame(6, AcademicClass::withoutSchoolScope()->where('school_id', $school->id)->count()); // 3 levels * 2 classes
        $this->assertSame(3, FeeType::withoutSchoolScope()->where('school_id', $school->id)->count());
        $this->assertSame(1, ReportTemplate::withoutSchoolScope()->where('school_id', $school->id)->count());

        // Second identical run is 100% idempotent (zero duplicates created!)
        $this->actingAs($admin)
            ->post(route('school.setup.apply'), $payload)
            ->assertRedirect(route('school.setup.index'));

        $this->assertSame(2, AcademicTerm::withoutSchoolScope()->where('school_id', $school->id)->count());
        $this->assertSame(7, SchoolHoliday::withoutSchoolScope()->where('school_id', $school->id)->count());
        $this->assertSame(11, Subject::withoutSchoolScope()->where('school_id', $school->id)->count());
        $this->assertSame(6, AcademicClass::withoutSchoolScope()->where('school_id', $school->id)->count());
        $this->assertSame(3, FeeType::withoutSchoolScope()->where('school_id', $school->id)->count());
        $this->assertSame(1, ReportTemplate::withoutSchoolScope()->where('school_id', $school->id)->count());
    }

    public function test_teacher_cannot_run_quick_setup_but_can_view_help_center(): void
    {
        $proPlan = Plan::where('code', Plan::CODE_PRO)->firstOrFail();
        $school = School::factory()->create(['plan_id' => $proPlan->id]);
        $teacherUser = User::factory()->forSchool($school, UserRole::Teacher)->create();

        $this->actingAs($teacherUser)
            ->get(route('school.setup.index'))
            ->assertForbidden();

        $this->actingAs($teacherUser)
            ->get(route('school.help.index'))
            ->assertOk()
            ->assertSee('Panduan Absensi QR');
    }
}
