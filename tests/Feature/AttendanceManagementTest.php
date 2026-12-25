<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\AcademicClass;
use App\Models\Attendance;
use App\Models\Plan;
use App\Models\School;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PlanSeeder::class);
    }

    public function test_basic_plan_can_record_daily_student_attendance_and_access_full_teacher_attendance_and_recap(): void
    {
        $basicPlan = Plan::where('code', Plan::CODE_BASIC)->firstOrFail();
        $school = School::factory()->create(['plan_id' => $basicPlan->id]);
        $teacherUser = User::factory()->forSchool($school, UserRole::Teacher)->create();
        $class = AcademicClass::factory()->create(['school_id' => $school->id]);
        $student = Student::factory()->create(['school_id' => $school->id, 'class_id' => $class->id]);

        $this->actingAs($teacherUser)->get(route('school.attendance.index'))->assertOk();

        $this->actingAs($teacherUser)->post(route('school.attendance.students.store'), [
            'attendance_date' => '2026-12-14',
            'class_id' => $class->id,
            'entries' => [
                $student->id => ['status' => Attendance::STATUS_PRESENT, 'notes' => 'Tepat waktu'],
            ],
        ])->assertRedirect();

        $this->assertDatabaseHas('attendances', [
            'school_id' => $school->id,
            'student_id' => $student->id,
            'target_type' => Attendance::TARGET_STUDENT,
            'status' => Attendance::STATUS_PRESENT,
        ]);

        // Full admin access enabled on Basic plan
        $this->actingAs($teacherUser)->get(route('school.attendance.recap'))->assertOk();

        $adminBasic = User::factory()->forSchool($school, UserRole::SchoolAdmin)->create();
        $this->actingAs($adminBasic)->get(route('school.attendance.teachers'))->assertOk();
    }

    public function test_pro_plan_can_record_teacher_attendance_and_view_monthly_and_semester_recap(): void
    {
        $proPlan = Plan::where('code', Plan::CODE_PRO)->firstOrFail();
        $school = School::factory()->create(['plan_id' => $proPlan->id]);
        $admin = User::factory()->forSchool($school, UserRole::SchoolAdmin)->create();
        $teacher = Teacher::factory()->create(['school_id' => $school->id, 'full_name' => 'Pak Ahmad']);

        $this->actingAs($admin)->get(route('school.attendance.teachers'))->assertOk();

        $this->actingAs($admin)->post(route('school.attendance.teachers.store'), [
            'attendance_date' => '2026-12-14',
            'entries' => [
                $teacher->id => ['status' => Attendance::STATUS_LATE, 'notes' => 'Hujan deras'],
            ],
        ])->assertRedirect();

        $this->assertDatabaseHas('attendances', [
            'school_id' => $school->id,
            'teacher_id' => $teacher->id,
            'target_type' => Attendance::TARGET_TEACHER,
            'status' => Attendance::STATUS_LATE,
        ]);

        $this->actingAs($admin)
            ->get(route('school.attendance.recap', [
                'target_type' => 'teacher',
                'mode' => 'month',
                'year' => 2026,
                'month' => 12,
            ]))
            ->assertOk()
            ->assertSee('Pak Ahmad');

        $this->actingAs($admin)
            ->get(route('school.attendance.recap', [
                'target_type' => 'teacher',
                'mode' => 'semester',
                'year' => 2026,
                'semester' => 1,
            ]))
            ->assertOk()
            ->assertSee('Pak Ahmad');
    }

    public function test_attendance_batch_ignores_students_from_another_school(): void
    {
        $basicPlan = Plan::where('code', Plan::CODE_BASIC)->firstOrFail();
        $schoolA = School::factory()->create(['plan_id' => $basicPlan->id]);
        $schoolB = School::factory()->create(['plan_id' => $basicPlan->id]);

        $adminA = User::factory()->forSchool($schoolA, UserRole::SchoolAdmin)->create();
        $classA = AcademicClass::factory()->create(['school_id' => $schoolA->id]);
        $studentB = Student::factory()->create(['school_id' => $schoolB->id]);

        $this->actingAs($adminA)->post(route('school.attendance.students.store'), [
            'attendance_date' => '2026-12-14',
            'class_id' => $classA->id,
            'entries' => [
                $studentB->id => ['status' => Attendance::STATUS_ABSENT],
            ],
        ])->assertRedirect();

        $this->assertDatabaseMissing('attendances', [
            'student_id' => $studentB->id,
        ]);
    }
}
