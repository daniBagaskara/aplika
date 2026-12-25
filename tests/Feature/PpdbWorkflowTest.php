<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\AcademicClass;
use App\Models\Plan;
use App\Models\PpdbApplicant;
use App\Models\PpdbDocument;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PpdbWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PlanSeeder::class);
    }

    public function test_public_ppdb_registration_creates_applicant_and_shows_receipt(): void
    {
        $basicPlan = Plan::where('code', Plan::CODE_BASIC)->firstOrFail();
        $school = School::factory()->create([
            'plan_id' => $basicPlan->id,
            'npsn_or_code' => '20268811',
            'ppdb_open' => true,
            'ppdb_wave_label' => 'Gelombang 1',
        ]);

        $this->get(route('ppdb.public.form', $school->ppdb_token))
            ->assertOk()
            ->assertSee($school->name);

        // Guessing by NPSN must NOT expose the school PPDB page
        $this->get(route('ppdb.public.form', $school->npsn_or_code))->assertNotFound();

        $response = $this->post(route('ppdb.public.store', $school->ppdb_token), [
            'full_name' => 'Kezia Putri',
            'birth_date' => '2019-03-15',
            'gender' => 'P',
            'parent_name' => 'Budi Santoso',
            'parent_phone' => '081299887766',
            'address' => 'Jl. Cempaka No. 5',
        ]);

        $applicant = PpdbApplicant::withoutSchoolScope()
            ->where('school_id', $school->id)
            ->where('full_name', 'Kezia Putri')
            ->firstOrFail();

        $this->assertMatchesRegularExpression('/^PPDB-\d{4}-[A-HJ-NP-Z2-9]{8}$/', $applicant->registration_code);

        $response->assertRedirect(route('ppdb.public.receipt', [$school->ppdb_token, $applicant->registration_code]));

        $this->get(route('ppdb.public.receipt', [$school->ppdb_token, $applicant->registration_code]))
            ->assertOk()
            ->assertSee($applicant->registration_code)
            ->assertSee('Kezia Putri');

        // Without verified session, receipt URL must redirect to status verification (anti-IDOR)
        $this->flushSession();
        $this->get(route('ppdb.public.receipt', [$school->ppdb_token, $applicant->registration_code]))
            ->assertRedirect(route('ppdb.public.status', $school->ppdb_token));
    }

    public function test_public_ppdb_is_blocked_when_school_expired_or_ppdb_closed(): void
    {
        $basicPlan = Plan::where('code', Plan::CODE_BASIC)->firstOrFail();
        $closedSchool = School::factory()->create([
            'plan_id' => $basicPlan->id,
            'npsn_or_code' => '20268812',
            'ppdb_open' => false,
        ]);
        $expiredSchool = School::factory()->expired()->create([
            'plan_id' => $basicPlan->id,
            'npsn_or_code' => '20268813',
            'ppdb_open' => true,
        ]);

        $this->get(route('ppdb.public.form', $closedSchool->ppdb_token))->assertForbidden();
        $this->get(route('ppdb.public.form', $expiredSchool->ppdb_token))->assertForbidden();
    }

    public function test_accepted_ppdb_applicant_converts_to_active_student_and_records_converted_student_id(): void
    {
        $basicPlan = Plan::where('code', Plan::CODE_BASIC)->firstOrFail();
        $school = School::factory()->create(['plan_id' => $basicPlan->id]);
        $admin = User::factory()->forSchool($school, UserRole::SchoolAdmin)->create();
        $class = AcademicClass::factory()->create(['school_id' => $school->id, 'name' => '1A']);

        $applicant = PpdbApplicant::factory()->create([
            'school_id' => $school->id,
            'full_name' => 'Naufal Hakim',
            'gender' => 'L',
            'admission_status' => PpdbApplicant::ADMISSION_PENDING,
        ]);

        // Cannot convert while still pending
        $this->actingAs($admin)
            ->post(route('school.ppdb.convert', $applicant), ['class_id' => $class->id])
            ->assertRedirect();
        $this->assertNull($applicant->fresh()->converted_student_id);

        // Update admission_status to accepted
        $this->actingAs($admin)
            ->put(route('school.ppdb.update', $applicant), [
                'full_name' => $applicant->full_name,
                'gender' => $applicant->gender,
                'parent_name' => $applicant->parent_name,
                'parent_phone' => $applicant->parent_phone,
                'document_status' => PpdbApplicant::DOCUMENT_VERIFIED,
                'payment_status' => PpdbApplicant::PAYMENT_PAID,
                'admission_status' => PpdbApplicant::ADMISSION_ACCEPTED,
            ])
            ->assertRedirect(route('school.ppdb.show', $applicant));

        // Convert to active student
        $this->actingAs($admin)
            ->post(route('school.ppdb.convert', $applicant), [
                'class_id' => $class->id,
                'nis' => '2026901',
            ])
            ->assertRedirect(route('school.ppdb.show', $applicant));

        $applicant->refresh();
        $this->assertNotNull($applicant->converted_student_id);

        $this->assertDatabaseHas('students', [
            'id' => $applicant->converted_student_id,
            'school_id' => $school->id,
            'class_id' => $class->id,
            'nis' => '2026901',
            'full_name' => 'Naufal Hakim',
            'status' => 'active',
        ]);
    }

    public function test_ppdb_conversion_respects_plan_max_students_quota(): void
    {
        $customPlan = Plan::factory()->create(['max_students' => 1]);
        $school = School::factory()->create(['plan_id' => $customPlan->id]);
        $admin = User::factory()->forSchool($school, UserRole::SchoolAdmin)->create();

        Student::factory()->create(['school_id' => $school->id, 'nis' => 'FULL-1', 'status' => 'active']);

        $applicant = PpdbApplicant::factory()->create([
            'school_id' => $school->id,
            'admission_status' => PpdbApplicant::ADMISSION_ACCEPTED,
        ]);

        $this->actingAs($admin)
            ->from(route('school.ppdb.show', $applicant))
            ->post(route('school.ppdb.convert', $applicant), [])
            ->assertRedirect(route('school.ppdb.show', $applicant))
            ->assertSessionHasErrors('quota');

        $this->assertNull($applicant->fresh()->converted_student_id);
    }

    public function test_ppdb_isolation_and_basic_receipt_pdf_access(): void
    {
        $basicPlan = Plan::where('code', Plan::CODE_BASIC)->firstOrFail();
        $proPlan = Plan::where('code', Plan::CODE_PRO)->firstOrFail();

        $schoolA = School::factory()->create(['plan_id' => $basicPlan->id]);
        $schoolB = School::factory()->create(['plan_id' => $proPlan->id]);

        $adminA = User::factory()->forSchool($schoolA, UserRole::SchoolAdmin)->create();
        $adminB = User::factory()->forSchool($schoolB, UserRole::SchoolAdmin)->create();

        $applicantA = PpdbApplicant::factory()->create(['school_id' => $schoolA->id, 'full_name' => 'Calon A']);
        $applicantB = PpdbApplicant::factory()->create(['school_id' => $schoolB->id, 'full_name' => 'Calon B']);

        // Cross-tenant isolation
        $this->actingAs($adminA)->get(route('school.ppdb.show', $applicantB->id))->assertNotFound();
        $this->actingAs($adminA)->get(route('school.ppdb.index'))->assertOk()->assertDontSee('Calon B');

        // Basic plan now has full access to receipt PDF
        $this->actingAs($adminA)
            ->get(route('school.ppdb.receipt-pdf', $applicantA))
            ->assertOk();

        // Pro plan can render receipt PDF
        $pdfResponse = $this->actingAs($adminB)
            ->get(route('school.ppdb.receipt-pdf', $applicantB));
        $pdfResponse->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfResponse->headers->get('content-type'));
    }

    public function test_public_ppdb_supports_private_document_upload_status_check_and_admin_verification(): void
    {
        Storage::fake('local');

        $proPlan = Plan::where('code', Plan::CODE_PRO)->firstOrFail();
        $school = School::factory()->create([
            'plan_id' => $proPlan->id,
            'npsn_or_code' => '20268855',
            'ppdb_open' => true,
        ]);
        $otherSchool = School::factory()->create([
            'plan_id' => $proPlan->id,
            'npsn_or_code' => '20268856',
            'ppdb_open' => true,
        ]);
        $admin = User::factory()->forSchool($school, UserRole::SchoolAdmin)->create();
        $otherAdmin = User::factory()->forSchool($otherSchool, UserRole::SchoolAdmin)->create();

        $kkFile = UploadedFile::fake()->create('kartu-keluarga.pdf', 120, 'application/pdf');
        $photoFile = UploadedFile::fake()->image('pas-foto.jpg', 300, 400);

        $storeResp = $this->post(route('ppdb.public.store', $school->ppdb_token), [
            'full_name' => 'Alya Rahma',
            'nisn' => '0091234567',
            'birth_place' => 'Bandung',
            'birth_date' => '2014-05-12',
            'gender' => 'P',
            'religion' => 'Islam',
            'origin_school' => 'SDN 01 Bandung',
            'father_name' => 'Hendra Wijaya',
            'mother_name' => 'Siti Aminah',
            'parent_name' => 'Hendra Wijaya',
            'parent_phone' => '0812-3456-7890',
            'address' => 'Jl. Merdeka No. 10',
            'documents' => [
                'kk' => $kkFile,
                'photo' => $photoFile,
            ],
        ]);

        $applicant = PpdbApplicant::withoutSchoolScope()
            ->where('school_id', $school->id)
            ->where('full_name', 'Alya Rahma')
            ->firstOrFail();

        $storeResp->assertRedirect(route('ppdb.public.receipt', [$school->ppdb_token, $applicant->registration_code]));
        $this->assertSame('0091234567', $applicant->nisn);
        $this->assertSame('SDN 01 Bandung', $applicant->origin_school);
        $this->assertCount(2, $applicant->documents);

        $kkDoc = $applicant->documents()->where('document_type', PpdbDocument::TYPE_KK)->firstOrFail();
        Storage::disk('local')->assertExists($kkDoc->file_path);

        // Status check rejects wrong phone number
        $this->flushSession();
        $this->post(route('ppdb.public.status.check', $school->ppdb_token), [
            'registration_code' => $applicant->registration_code,
            'parent_phone' => '080000000000',
        ])->assertSessionHasErrors('registration_code');

        // Status check accepts normalized phone digits (+62 / 08)
        $this->post(route('ppdb.public.status.check', $school->ppdb_token), [
            'registration_code' => $applicant->registration_code,
            'parent_phone' => '+62 812-3456-7890',
        ])->assertRedirect(route('ppdb.public.status', $school->ppdb_token));

        $this->get(route('ppdb.public.status', $school->ppdb_token))
            ->assertOk()
            ->assertSee('Alya Rahma')
            ->assertSee('kartu-keluarga.pdf');

        // Registrant can upload additional document (akta) while verified
        $aktaFile = UploadedFile::fake()->create('akta.pdf', 80, 'application/pdf');
        $this->post(route('ppdb.public.documents.upload', $school->ppdb_token), [
            'document_type' => PpdbDocument::TYPE_BIRTH_CERTIFICATE,
            'document_file' => $aktaFile,
        ])->assertRedirect(route('ppdb.public.status', $school->ppdb_token));

        $this->assertSame(3, $applicant->documents()->count());

        // Public preview includes X-Content-Type-Options: nosniff
        $this->get(route('ppdb.public.documents.view', [$school->ppdb_token, $kkDoc]))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        // Cross-tenant admin cannot view private document
        $this->actingAs($otherAdmin)
            ->get(route('school.ppdb.documents.view', [$applicant->id, $kkDoc->id]))
            ->assertNotFound();

        // Owner admin can view and verify document
        $this->actingAs($admin)
            ->get(route('school.ppdb.documents.view', [$applicant, $kkDoc]))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->actingAs($admin)
            ->patch(route('school.ppdb.documents.verify', [$applicant, $kkDoc]), [
                'status' => PpdbDocument::STATUS_VERIFIED,
                'note' => 'Jelas dan sesuai.',
            ])
            ->assertRedirect(route('school.ppdb.show', $applicant));

        $this->assertSame(PpdbDocument::STATUS_VERIFIED, $kkDoc->fresh()->status);

        // Verified document cannot be overwritten by applicant
        $replacementKk = UploadedFile::fake()->create('fake-kk.pdf', 50, 'application/pdf');
        $this->post(route('ppdb.public.documents.upload', $school->ppdb_token), [
            'document_type' => PpdbDocument::TYPE_KK,
            'document_file' => $replacementKk,
        ])->assertSessionHasErrors('document_file');

        $this->assertSame('kartu-keluarga.pdf', $kkDoc->fresh()->original_name);

        // Regenerating token invalidates old link
        $oldToken = $school->ppdb_token;
        $this->actingAs($admin)
            ->post(route('school.settings.ppdb-token.regenerate'))
            ->assertRedirect(route('school.settings.edit'));

        $school->refresh();
        $this->assertNotSame($oldToken, $school->ppdb_token);
        $this->get(route('ppdb.public.form', $oldToken))->assertNotFound();
        $this->get(route('ppdb.public.form', $school->ppdb_token))->assertOk();

        // Honeypot blocks bot submissions
        $this->post(route('ppdb.public.store', $school->ppdb_token), [
            'full_name' => 'Bot Spam',
            'gender' => 'L',
            'parent_name' => 'Bot',
            'parent_phone' => '081234567899',
            'website_url' => 'https://spam.example',
        ])->assertSessionHasErrors('full_name');
        $this->assertDatabaseMissing('ppdb_applicants', ['full_name' => 'Bot Spam']);

        // Deleting applicant also removes physical folder from private local disk
        $folder = "ppdb-documents/{$school->id}/{$applicant->id}";
        Storage::disk('local')->assertExists($kkDoc->file_path);
        $this->actingAs($admin)
            ->delete(route('school.ppdb.destroy', $applicant))
            ->assertRedirect(route('school.ppdb.index'));
        $this->assertFalse(Storage::disk('local')->exists($folder));
    }
}
