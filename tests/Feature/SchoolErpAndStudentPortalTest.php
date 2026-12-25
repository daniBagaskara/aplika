<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\AcademicClass;
use App\Models\AcademicTerm;
use App\Models\ExamCard;
use App\Models\ExamEvent;
use App\Models\FeeType;
use App\Models\Opportunity;
use App\Models\Plan;
use App\Models\ReportCard;
use App\Models\ReportTemplate;
use App\Models\School;
use App\Models\Student;
use App\Models\StudentBill;
use App\Models\Subject;
use App\Models\User;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SchoolErpAndStudentPortalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PlanSeeder::class);
    }

    public function test_student_can_login_with_nis_and_is_redirected_to_student_portal(): void
    {
        $pro = Plan::where('code', Plan::CODE_PRO)->firstOrFail();
        $school = School::factory()->create(['plan_id' => $pro->id]);
        $studentUser = User::factory()->forSchool($school, UserRole::Student)->create([
            'email' => 'siswa1@sekolah.test',
            'password' => 'rahasia123',
        ]);
        Student::factory()->create([
            'school_id' => $school->id,
            'user_id' => $studentUser->id,
            'nis' => '20260101',
        ]);

        $response = $this->post('/login', [
            'identity' => '20260101',
            'password' => 'rahasia123',
        ]);

        $response->assertRedirect(route('student.dashboard'));
        $this->assertAuthenticatedAs($studentUser);

        // Student cannot access admin routes
        $this->actingAs($studentUser)->get('/dashboard')->assertForbidden();
        $this->actingAs($studentUser)->get('/school/students')->assertForbidden();
    }

    public function test_report_template_grades_and_published_report_card_flow(): void
    {
        $pro = Plan::where('code', Plan::CODE_PRO)->firstOrFail();
        $school = School::factory()->create(['plan_id' => $pro->id]);
        $admin = User::factory()->forSchool($school, UserRole::SchoolAdmin)->create();
        $studentUser = User::factory()->forSchool($school, UserRole::Student)->create();

        $term = AcademicTerm::create([
            'school_id' => $school->id,
            'academic_year' => '2026/2027',
            'semester' => 'ganjil',
            'label' => '2026/2027 · Ganjil',
            'is_active' => true,
        ]);

        $class = AcademicClass::factory()->create(['school_id' => $school->id, 'cohort_year' => '2026']);
        $student = Student::factory()->create([
            'school_id' => $school->id,
            'class_id' => $class->id,
            'user_id' => $studentUser->id,
            'cohort_year' => '2026',
        ]);

        $subject = Subject::create([
            'school_id' => $school->id,
            'code' => 'MTK',
            'name' => 'Matematika',
            'category' => 'wajib',
            'kkm' => 75,
        ]);

        // Create Kurikulum Merdeka report template
        $this->actingAs($admin)->post(route('school.report-templates.store'), [
            'code' => 'RPT-MDK',
            'name' => 'Merdeka',
            'curriculum' => 'merdeka',
            'paper_size' => 'A4',
            'layout_style' => 'modern',
            'weight_assignment' => 20,
            'weight_midterm' => 30,
            'weight_final' => 50,
            'show_school_logo' => '1',
            'show_attendance' => '1',
            'show_notes' => '1',
            'is_default' => '1',
        ])->assertRedirect(route('school.report-templates.index'));

        $template = ReportTemplate::withoutSchoolScope()->firstOrFail();

        // Save student grades (80*0.2 + 90*0.3 + 100*0.5 = 93 -> A)
        $this->actingAs($admin)->post(route('school.grades.store'), [
            'academic_term_id' => $term->id,
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'grades' => [
                $student->id => [
                    'assignment_score' => 80,
                    'midterm_score' => 90,
                    'final_score' => 100,
                    'competency_note' => 'Sangat baik',
                ],
            ],
        ])->assertRedirect();

        // Generate draft report card
        $this->actingAs($admin)->post(route('school.reports.generate'), [
            'academic_term_id' => $term->id,
            'class_id' => $class->id,
            'report_template_id' => $template->id,
        ])->assertRedirect();

        $report = ReportCard::withoutSchoolScope()->firstOrFail();
        $this->assertEquals(93.0, (float) $report->average_score);
        $this->assertSame(ReportCard::STATUS_DRAFT, $report->status);

        // Draft report cannot be downloaded by student yet
        $this->actingAs($studentUser)->get(route('student.reports.pdf', $report))->assertForbidden();

        // Publish class reports
        $this->actingAs($admin)->post(route('school.reports.publish-class'), [
            'academic_term_id' => $term->id,
            'class_id' => $class->id,
        ])->assertRedirect();

        $this->assertTrue($report->fresh()->isPublished());

        // Student can view grades and download published report PDF
        $this->actingAs($studentUser)->get(route('student.grades'))->assertOk()->assertSee('93.0');
        $this->actingAs($studentUser)->get(route('student.reports.pdf', $report))->assertOk();
    }

    public function test_exam_card_arrears_lock_and_opportunities_with_global_broadcast(): void
    {
        $pro = Plan::where('code', Plan::CODE_PRO)->firstOrFail();
        $school = School::factory()->create(['plan_id' => $pro->id]);
        $superAdmin = User::factory()->superAdmin()->create();
        $admin = User::factory()->forSchool($school, UserRole::SchoolAdmin)->create();
        $studentUser = User::factory()->forSchool($school, UserRole::Student)->create();

        $term = AcademicTerm::create([
            'school_id' => $school->id,
            'academic_year' => '2026/2027',
            'semester' => 'ganjil',
            'label' => '2026/2027 · Ganjil',
            'is_active' => true,
        ]);
        $class = AcademicClass::factory()->create(['school_id' => $school->id]);
        $student = Student::factory()->create([
            'school_id' => $school->id,
            'class_id' => $class->id,
            'user_id' => $studentUser->id,
        ]);

        // Unpaid bill blocks exam card when require_paid_bills = true
        $feeType = FeeType::factory()->create(['school_id' => $school->id]);
        $bill = StudentBill::factory()->create([
            'school_id' => $school->id,
            'student_id' => $student->id,
            'fee_type_id' => $feeType->id,
            'amount' => 300000,
            'paid_amount' => 0,
            'status' => StudentBill::STATUS_UNPAID,
        ]);

        $event = ExamEvent::create([
            'school_id' => $school->id,
            'academic_term_id' => $term->id,
            'title' => 'UAS Ganjil',
            'exam_type' => 'uas',
            'start_date' => now()->addDays(5),
            'end_date' => now()->addDays(10),
            'is_published' => true,
            'require_paid_bills' => true,
        ]);

        $this->actingAs($admin)->post(route('school.exams.issue-cards', $event), [
            'class_id' => $class->id,
            'default_room' => 'R.1',
        ])->assertRedirect();

        $card = ExamCard::withoutSchoolScope()->firstOrFail();

        // Blocked while unpaid
        $this->actingAs($studentUser)
            ->get(route('student.exam-cards.pdf', $card))
            ->assertRedirect(route('student.exams'))
            ->assertSessionHas('error');

        // Mark bill paid -> exam card PDF downloads cleanly
        $bill->update(['paid_amount' => 300000, 'status' => StudentBill::STATUS_PAID]);
        $this->actingAs($studentUser)->get(route('student.exam-cards.pdf', $card))->assertOk();

        // Global opportunity by Super Admin appears to school student
        $this->actingAs($superAdmin)->post(route('super-admin.opportunities.store'), [
            'type' => Opportunity::TYPE_SCHOLARSHIP,
            'title' => 'Beasiswa Nasional 2027',
            'level' => 'nasional',
            'status' => 'published',
        ])->assertRedirect(route('super-admin.opportunities.index'));

        $opp = Opportunity::query()->where('is_global', true)->firstOrFail();

        $this->actingAs($studentUser)
            ->get(route('student.opportunities'))
            ->assertOk()
            ->assertSee('Beasiswa Nasional 2027');

        // School admin cannot edit/delete global opportunity
        $this->actingAs($admin)->get(route('school.opportunities.edit', $opp))->assertForbidden();

        // Student can bookmark opportunity
        $this->actingAs($studentUser)->post(route('student.opportunities.bookmark', $opp))->assertRedirect();
        $this->actingAs($studentUser)
            ->get(route('student.opportunities', ['tab' => 'saved']))
            ->assertOk()
            ->assertSee('Beasiswa Nasional 2027');
    }
}
