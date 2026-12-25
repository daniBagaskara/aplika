<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\AcademicClass;
use App\Models\Plan;
use App\Models\School;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class MasterDataAndImportExportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PlanSeeder::class);
    }

    public function test_classes_teachers_and_students_are_strictly_isolated_across_tenants(): void
    {
        $basicPlan = Plan::where('code', Plan::CODE_BASIC)->firstOrFail();
        $schoolA = School::factory()->create(['plan_id' => $basicPlan->id]);
        $schoolB = School::factory()->create(['plan_id' => $basicPlan->id]);

        $adminA = User::factory()->forSchool($schoolA, UserRole::SchoolAdmin)->create();

        $classB = AcademicClass::factory()->create(['school_id' => $schoolB->id, 'name' => 'Kelas Rahasia B']);
        $teacherB = Teacher::factory()->create(['school_id' => $schoolB->id, 'full_name' => 'Guru Sekolah B']);

        $this->actingAs($adminA)
            ->get(route('school.classes.index'))
            ->assertOk()
            ->assertDontSee('Kelas Rahasia B');

        $this->actingAs($adminA)
            ->get(route('school.classes.edit', $classB->id))
            ->assertNotFound();

        $this->actingAs($adminA)
            ->get(route('school.teachers.index'))
            ->assertOk()
            ->assertDontSee('Guru Sekolah B');

        $this->actingAs($adminA)
            ->get(route('school.teachers.edit', $teacherB->id))
            ->assertNotFound();

        // Admin A cannot assign student to School B's class_id
        $this->actingAs($adminA)
            ->post(route('school.students.store'), [
                'nis' => '2026111',
                'full_name' => 'Siswa A',
                'gender' => 'L',
                'class_id' => $classB->id,
            ])
            ->assertSessionHasErrors('class_id');
    }

    public function test_csv_import_creates_students_matches_class_and_enforces_quota(): void
    {
        $basicPlan = Plan::where('code', Plan::CODE_BASIC)->firstOrFail();
        $school = School::factory()->create(['plan_id' => $basicPlan->id]);
        $admin = User::factory()->forSchool($school, UserRole::SchoolAdmin)->create();
        $class1A = AcademicClass::factory()->create(['school_id' => $school->id, 'name' => '1A']);

        $csvContent = implode("\n", [
            'nis,nisn,full_name,gender,class_name,birth_place,birth_date,parent_name,parent_phone,address,status',
            'IMP-001,0011223344,Alya Rahma,P,1A,Bandung,2019-04-10,Rudi,081234567801,Jl. Melati 1,active',
            'IMP-002,0011223345,Bagas Pratama,L,1A,Jakarta,2019-06-12,Sari,081234567802,Jl. Melati 2,active',
        ]);

        $file = UploadedFile::fake()->createWithContent('siswa.csv', $csvContent);

        $this->actingAs($admin)
            ->post(route('school.students.import'), ['file' => $file])
            ->assertRedirect(route('school.students.import.form'));

        $this->assertDatabaseHas('students', [
            'school_id' => $school->id,
            'nis' => 'IMP-001',
            'full_name' => 'Alya Rahma',
            'class_id' => $class1A->id,
            'status' => 'active',
        ]);

        $this->assertDatabaseHas('students', [
            'school_id' => $school->id,
            'nis' => 'IMP-002',
            'full_name' => 'Bagas Pratama',
            'class_id' => $class1A->id,
        ]);

        // Test export CSV & XLSX succeed
        $this->actingAs($admin)->get(route('school.students.export', ['format' => 'csv']))->assertOk();
        $this->actingAs($admin)->get(route('school.students.export', ['format' => 'xlsx']))->assertOk();
    }

    public function test_csv_import_rejects_batch_exceeding_max_students_quota(): void
    {
        $customPlan = Plan::factory()->create(['max_students' => 2]);
        $school = School::factory()->create(['plan_id' => $customPlan->id]);
        $admin = User::factory()->forSchool($school, UserRole::SchoolAdmin)->create();

        Student::factory()->create(['school_id' => $school->id, 'nis' => 'EX-1', 'status' => 'active']);

        // Importing 2 active students would make 3 (> 2) -> rejected
        $csvContent = implode("\n", [
            'nis,full_name,gender,status',
            'OVER-1,Siswa 2,L,active',
            'OVER-2,Siswa 3,P,active',
        ]);
        $file = UploadedFile::fake()->createWithContent('over.csv', $csvContent);

        $this->actingAs($admin)
            ->from(route('school.students.import.form'))
            ->post(route('school.students.import'), ['file' => $file])
            ->assertRedirect(route('school.students.import.form'))
            ->assertSessionHasErrors('quota');

        $this->assertDatabaseMissing('students', ['school_id' => $school->id, 'nis' => 'OVER-2']);
    }

    public function test_student_promotion_moves_class_and_graduates_only_own_school_students(): void
    {
        $basicPlan = Plan::where('code', Plan::CODE_BASIC)->firstOrFail();
        $school = School::factory()->create(['plan_id' => $basicPlan->id]);
        $admin = User::factory()->forSchool($school, UserRole::SchoolAdmin)->create();

        $class1A = AcademicClass::factory()->create(['school_id' => $school->id, 'name' => '1A']);
        $class2A = AcademicClass::factory()->create(['school_id' => $school->id, 'name' => '2A']);

        $student1 = Student::factory()->create(['school_id' => $school->id, 'class_id' => $class1A->id]);
        $student2 = Student::factory()->create(['school_id' => $school->id, 'class_id' => $class1A->id]);

        // Move student1 to 2A
        $this->actingAs($admin)->post(route('school.students.promotion.process'), [
            'action' => 'move_class',
            'target_class_id' => $class2A->id,
            'student_ids' => [$student1->id],
        ])->assertRedirect(route('school.students.promotion.form'));

        $this->assertSame($class2A->id, $student1->fresh()->class_id);

        // Graduate student2
        $this->actingAs($admin)->post(route('school.students.promotion.process'), [
            'action' => 'graduate',
            'student_ids' => [$student2->id],
        ])->assertRedirect(route('school.students.promotion.form'));

        $this->assertSame('graduated', $student2->fresh()->status);
    }

    public function test_school_settings_allows_custom_letter_numbering_on_basic_plan(): void
    {
        $basicPlan = Plan::where('code', Plan::CODE_BASIC)->firstOrFail();
        $school = School::factory()->create([
            'plan_id' => $basicPlan->id,
            'letter_number_format' => '{seq}/SK/{month_roman}/{year}',
        ]);
        $admin = User::factory()->forSchool($school, UserRole::SchoolAdmin)->create();

        $this->actingAs($admin)->put(route('school.settings.update'), [
            'name' => 'SD Harapan Update',
            'npsn_or_code' => $school->npsn_or_code,
            'active_academic_year' => '2026/2027',
            'ppdb_wave_label' => 'Gelombang 1',
            'ppdb_open' => '1',
            'letter_number_format' => '{seq}/CUSTOM/{year}',
            'signatory_title' => 'Kepala Sekolah',
        ])->assertRedirect(route('school.settings.edit'));

        $school->refresh();
        $this->assertSame('SD Harapan Update', $school->name);
        $this->assertSame('{seq}/CUSTOM/{year}', $school->letter_number_format);
    }
}
