<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Letter;
use App\Models\Plan;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use App\Services\StudentSpreadsheetService;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PlanSeeder::class);
    }

    public function test_school_signature_and_stamp_media_are_restricted_to_authorized_same_school_leaders(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $proPlan = Plan::where('code', Plan::CODE_PRO)->firstOrFail();
        $schoolA = School::factory()->create(['plan_id' => $proPlan->id]);
        $schoolB = School::factory()->create(['plan_id' => $proPlan->id]);

        $adminA = User::factory()->forSchool($schoolA, UserRole::SchoolAdmin)->create();
        $principalA = User::factory()->forSchool($schoolA, UserRole::Principal)->create();
        $teacherA = User::factory()->forSchool($schoolA, UserRole::Teacher)->create();
        $studentUserA = User::factory()->forSchool($schoolA, UserRole::Student)->create();
        $adminB = User::factory()->forSchool($schoolB, UserRole::SchoolAdmin)->create();

        $sigPath = UploadedFile::fake()->image('ttd.png', 200, 80)->store("school-signatures/{$schoolA->id}", 'local');
        $stampPath = UploadedFile::fake()->image('stempel.png', 150, 150)->store("school-stamps/{$schoolA->id}", 'local');
        $logoPath = UploadedFile::fake()->image('logo.png', 120, 120)->store("school-logos/{$schoolA->id}", 'public');

        $schoolA->update([
            'signature_path' => $sigPath,
            'stamp_path' => $stampPath,
            'logo_path' => $logoPath,
        ]);

        // Public logo still accessible with nosniff header
        $this->get(route('school.logo', $schoolA))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        // Guest blocked from signature & stamp
        $this->get(route('school.media', [$schoolA, 'signature']))->assertForbidden();
        $this->get(route('school.media', [$schoolA, 'stamp']))->assertForbidden();

        // Cross-tenant admin, same-school teacher, and student blocked
        $this->actingAs($adminB)->get(route('school.media', [$schoolA, 'signature']))->assertForbidden();
        $this->actingAs($teacherA)->get(route('school.media', [$schoolA, 'signature']))->assertForbidden();
        $this->actingAs($studentUserA)->get(route('school.media', [$schoolA, 'stamp']))->assertForbidden();

        // Same-school admin & principal allowed with private no-store + nosniff
        $sigResp = $this->actingAs($adminA)->get(route('school.media', [$schoolA, 'signature']));
        $sigResp->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('no-store', (string) $sigResp->headers->get('Cache-Control'));

        $this->actingAs($principalA)->get(route('school.media', [$schoolA, 'stamp']))->assertOk();
    }

    public function test_letter_attachment_and_signature_uploads_are_stored_on_private_local_disk(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $proPlan = Plan::where('code', Plan::CODE_PRO)->firstOrFail();
        $school = School::factory()->create(['plan_id' => $proPlan->id]);
        $admin = User::factory()->forSchool($school, UserRole::SchoolAdmin)->create();

        $this->actingAs($admin)->put(route('school.settings.update'), [
            'name' => $school->name,
            'npsn_or_code' => $school->npsn_or_code,
            'active_academic_year' => '2026/2027',
            'ppdb_wave_label' => 'Gelombang 1',
            'letter_number_format' => '{seq}/SK/{month_roman}/{year}',
            'signatory_title' => 'Kepala Sekolah',
            'signature' => UploadedFile::fake()->image('sig.png', 200, 80),
            'stamp' => UploadedFile::fake()->image('stamp.png', 150, 150),
        ])->assertRedirect(route('school.settings.edit'));

        $school->refresh();
        Storage::disk('local')->assertExists($school->signature_path);
        Storage::disk('public')->assertMissing($school->signature_path);
        Storage::disk('local')->assertExists($school->stamp_path);
        Storage::disk('public')->assertMissing($school->stamp_path);

        $this->actingAs($admin)->post(route('school.letters.store'), [
            'letter_type' => Letter::TYPE_INCOMING,
            'letter_number' => 'SM-001/XII/2026',
            'letter_date' => '2026-12-23',
            'subject' => 'Surat Masuk Rahasia',
            'recipient_or_sender' => 'Dinas Pendidikan',
            'attachment' => UploadedFile::fake()->create('lampiran.pdf', 50, 'application/pdf'),
        ])->assertRedirect();

        $letter = Letter::withoutSchoolScope()->where('letter_number', 'SM-001/XII/2026')->firstOrFail();
        Storage::disk('local')->assertExists($letter->attachment_path);
        Storage::disk('public')->assertMissing($letter->attachment_path);
    }

    public function test_password_policies_and_csv_formula_sanitization(): void
    {
        $proPlan = Plan::where('code', Plan::CODE_PRO)->firstOrFail();
        $school = School::factory()->create(['plan_id' => $proPlan->id]);
        $admin = User::factory()->forSchool($school, UserRole::SchoolAdmin)->create();
        $studentUser = User::factory()->forSchool($school, UserRole::Student)->create([
            'password' => 'password123',
        ]);
        $student = Student::factory()->create([
            'school_id' => $school->id,
            'user_id' => $studentUser->id,
            'full_name' => '=CMD|calc!A0',
        ]);

        // Student self-service password change requires min 8 chars
        $this->actingAs($studentUser)->put(route('student.profile.password'), [
            'current_password' => 'password123',
            'password' => '123456',
            'password_confirmation' => '123456',
        ])->assertSessionHasErrors('password');

        // Admin manual reset password requires min 8 chars
        $this->actingAs($admin)->post(route('school.student-accounts.reset-password', $student), [
            'password' => '1234',
        ])->assertSessionHasErrors('password');

        // CSV export neutralizes formula injection
        $export = app(StudentSpreadsheetService::class)->export($school, 'csv');
        $csv = file_get_contents($export->getFile()->getPathname());
        $this->assertStringContainsString("'=CMD|calc!A0", (string) $csv);
        @unlink($export->getFile()->getPathname());
    }
}
