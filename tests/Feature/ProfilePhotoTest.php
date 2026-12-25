<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Plan;
use App\Models\PpdbApplicant;
use App\Models\PpdbDocument;
use App\Models\School;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use App\Services\PpdbConversionService;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfilePhotoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PlanSeeder::class);
    }

    public function test_student_photo_upload_compression_privacy_and_removal(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $proPlan = Plan::where('code', Plan::CODE_PRO)->firstOrFail();
        $schoolA = School::factory()->create(['plan_id' => $proPlan->id]);
        $schoolB = School::factory()->create(['plan_id' => $proPlan->id]);
        $adminA = User::factory()->forSchool($schoolA, UserRole::SchoolAdmin)->create();
        $adminB = User::factory()->forSchool($schoolB, UserRole::SchoolAdmin)->create();
        $studentUserA = User::factory()->forSchool($schoolA, UserRole::Student)->create();

        $this->actingAs($adminA)->post(route('school.students.store'), [
            'nis' => '2026991',
            'full_name' => 'Rani Kartika',
            'gender' => 'P',
            'status' => 'active',
            'photo' => UploadedFile::fake()->image('rani.png', 900, 1200),
        ])->assertRedirect(route('school.students.index'));

        $student = Student::withoutSchoolScope()->where('nis', '2026991')->firstOrFail();
        $student->update(['user_id' => $studentUserA->id]);

        $this->assertNotNull($student->photo_path);
        Storage::disk('local')->assertExists($student->photo_path);
        Storage::disk('public')->assertMissing($student->photo_path);

        // Verify resized dimensions <= 400x533
        $size = getimagesizefromstring(Storage::disk('local')->get($student->photo_path));
        $this->assertNotFalse($size);
        $this->assertLessThanOrEqual(400, $size[0]);
        $this->assertLessThanOrEqual(533, $size[1]);

        // Owner admin can view with nosniff; cross-tenant admin gets 404
        $this->actingAs($adminA)->get(route('school.students.photo', $student))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->actingAs($adminB)->get(route('school.students.photo', $student->id))->assertNotFound();

        // Student can view own photo from portal
        $this->actingAs($studentUserA)->get(route('student.profile.photo'))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        // Student detail page renders image
        $this->actingAs($adminA)->get(route('school.students.show', $student))
            ->assertOk()
            ->assertSee(route('school.students.photo', $student), false);

        // Remove photo
        $oldPath = $student->photo_path;
        $this->actingAs($adminA)->put(route('school.students.update', $student), [
            'nis' => $student->nis,
            'full_name' => $student->full_name,
            'gender' => $student->gender,
            'status' => 'active',
            'remove_photo' => '1',
        ])->assertRedirect(route('school.students.index'));

        $this->assertNull($student->fresh()->photo_path);
        Storage::disk('local')->assertMissing($oldPath);
    }

    public function test_teacher_photo_upload_privacy_and_cleanup_on_delete(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $basicPlan = Plan::where('code', Plan::CODE_BASIC)->firstOrFail();
        $schoolA = School::factory()->create(['plan_id' => $basicPlan->id]);
        $schoolB = School::factory()->create(['plan_id' => $basicPlan->id]);
        $adminA = User::factory()->forSchool($schoolA, UserRole::SchoolAdmin)->create();
        $adminB = User::factory()->forSchool($schoolB, UserRole::SchoolAdmin)->create();

        $this->actingAs($adminA)->post(route('school.teachers.store'), [
            'full_name' => 'Drs. Hendra Gunawan',
            'position' => 'Kepala Sekolah',
            'status' => 'active',
            'photo' => UploadedFile::fake()->image('hendra.jpg', 600, 800),
        ])->assertRedirect(route('school.teachers.index'));

        $teacher = Teacher::withoutSchoolScope()->where('full_name', 'Drs. Hendra Gunawan')->firstOrFail();
        $photoPath = $teacher->photo_path;

        $this->assertNotNull($photoPath);
        Storage::disk('local')->assertExists($photoPath);
        Storage::disk('public')->assertMissing($photoPath);

        $this->actingAs($adminA)->get(route('school.teachers.photo', $teacher))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->actingAs($adminB)->get(route('school.teachers.photo', $teacher->id))->assertNotFound();

        $this->actingAs($adminA)->delete(route('school.teachers.destroy', $teacher))
            ->assertRedirect(route('school.teachers.index'));

        Storage::disk('local')->assertMissing($photoPath);
    }

    public function test_ppdb_conversion_copies_applicant_photo_to_student(): void
    {
        Storage::fake('local');

        $proPlan = Plan::where('code', Plan::CODE_PRO)->firstOrFail();
        $school = School::factory()->create(['plan_id' => $proPlan->id]);
        $applicant = PpdbApplicant::factory()->create([
            'school_id' => $school->id,
            'admission_status' => PpdbApplicant::ADMISSION_ACCEPTED,
        ]);

        $ppdbPhotoPath = UploadedFile::fake()->image('pasfoto.jpg', 500, 667)
            ->store("ppdb-documents/{$school->id}/{$applicant->id}", 'local');

        PpdbDocument::withoutSchoolScope()->create([
            'school_id' => $school->id,
            'ppdb_applicant_id' => $applicant->id,
            'document_type' => PpdbDocument::TYPE_PHOTO,
            'original_name' => 'pasfoto.jpg',
            'file_path' => $ppdbPhotoPath,
            'mime_type' => 'image/jpeg',
            'file_size' => 12345,
            'status' => PpdbDocument::STATUS_VERIFIED,
        ]);

        $student = app(PpdbConversionService::class)->convertToStudent($applicant);

        $this->assertNotNull($student->photo_path);
        Storage::disk('local')->assertExists($student->photo_path);
        $this->assertStringStartsWith("student-photos/{$school->id}/", $student->photo_path);
    }
}
