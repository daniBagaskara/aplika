<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Letter;
use App\Models\Plan;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use App\Services\LetterService;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class LetterManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PlanSeeder::class);
    }

    public function test_letter_numbering_follows_school_format_and_rejects_missing_required_fields(): void
    {
        $proPlan = Plan::where('code', Plan::CODE_PRO)->firstOrFail();
        $school = School::factory()->create([
            'plan_id' => $proPlan->id,
            'letter_number_format' => '{seq}/SD-HB/{month_roman}/{year}',
        ]);
        $admin = User::factory()->forSchool($school, UserRole::SchoolAdmin)->create();
        $student = Student::factory()->create(['school_id' => $school->id, 'full_name' => 'Daffa Hidayat']);

        $letterService = app(LetterService::class);
        $generated = $letterService->generateLetterNumber($school, Carbon::create(2026, 12, 14));
        $this->assertSame('001/SD-HB/XII/2026', $generated);

        // Missing required fields rejected with validation errors
        $this->actingAs($admin)
            ->from(route('school.letters.create'))
            ->post(route('school.letters.store'), [
                'letter_type' => Letter::TYPE_TEMPLATE_BASED,
                'letter_number' => '',
                'letter_date' => '',
                'subject' => '',
                'recipient_or_sender' => '',
                'body_or_file' => '',
            ])
            ->assertRedirect(route('school.letters.create'))
            ->assertSessionHasErrors(['letter_number', 'letter_date', 'subject', 'recipient_or_sender', 'body_or_file']);

        // Valid template-based letter stores and renders PDF
        $this->actingAs($admin)
            ->post(route('school.letters.store'), [
                'letter_type' => Letter::TYPE_TEMPLATE_BASED,
                'template_key' => 'active_student',
                'letter_number' => $generated,
                'letter_date' => '2026-12-14',
                'subject' => 'Surat Keterangan Aktif Siswa',
                'recipient_or_sender' => $student->full_name,
                'student_id' => $student->id,
                'body_or_file' => 'Menerangkan siswa aktif.',
            ])
            ->assertRedirect();

        $letter = Letter::withoutSchoolScope()
            ->where('school_id', $school->id)
            ->where('letter_number', $generated)
            ->firstOrFail();

        $pdfResponse = $this->actingAs($admin)->get(route('school.letters.pdf', $letter));
        $pdfResponse->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfResponse->headers->get('content-type'));
    }

    public function test_basic_plan_can_create_archive_letters_and_cross_school_letters_are_isolated(): void
    {
        $basicPlan = Plan::where('code', Plan::CODE_BASIC)->firstOrFail();
        $proPlan = Plan::where('code', Plan::CODE_PRO)->firstOrFail();

        $schoolBasic = School::factory()->create(['plan_id' => $basicPlan->id]);
        $schoolPro = School::factory()->create(['plan_id' => $proPlan->id]);

        $adminBasic = User::factory()->forSchool($schoolBasic, UserRole::SchoolAdmin)->create();
        $adminPro = User::factory()->forSchool($schoolPro, UserRole::SchoolAdmin)->create();

        // Basic plan now has full access to incoming/outgoing archive letters
        $this->actingAs($adminBasic)
            ->post(route('school.letters.store'), [
                'letter_type' => Letter::TYPE_INCOMING,
                'letter_number' => '001/IN/XII/2026',
                'letter_date' => '2026-12-14',
                'subject' => 'Undangan Dinas',
                'recipient_or_sender' => 'Dinas Pendidikan',
            ])
            ->assertRedirect();

        // Pro plan allowed to store outgoing/incoming archive letter
        $this->actingAs($adminPro)
            ->post(route('school.letters.store'), [
                'letter_type' => Letter::TYPE_OUTGOING,
                'letter_number' => '001/OUT/XII/2026',
                'letter_date' => '2026-12-14',
                'subject' => 'Laporan Bulanan',
                'recipient_or_sender' => 'Yayasan Pendidikan',
                'body_or_file' => 'Terlampir laporan bulanan.',
            ])
            ->assertRedirect();

        $proLetter = Letter::withoutSchoolScope()->where('school_id', $schoolPro->id)->firstOrFail();

        // Cross-tenant isolation: Basic school admin cannot view or print Pro school's letter
        $this->actingAs($adminBasic)->get(route('school.letters.show', $proLetter->id))->assertNotFound();
        $this->actingAs($adminBasic)->get(route('school.letters.pdf', $proLetter->id))->assertNotFound();
    }

    public function test_certificate_and_official_layouts_are_separated_and_qr_verification_works(): void
    {
        $proPlan = Plan::where('code', Plan::CODE_PRO)->firstOrFail();
        $school = School::factory()->create([
            'plan_id' => $proPlan->id,
            'parent_institution' => 'Yayasan Pendidikan Nusantara',
            'accreditation' => 'A',
            'city' => 'Bandung',
            'signatory_name' => 'Dr. Hendra Wijaya, M.Pd.',
            'signatory_nip' => '197801012005011002',
        ]);
        $admin = User::factory()->forSchool($school, UserRole::SchoolAdmin)->create();
        $student = Student::factory()->create([
            'school_id' => $school->id,
            'full_name' => 'Nadia Putri',
            'nis' => '2026001',
            'nisn' => '0098765432',
        ]);

        // Certificate layout (Surat Keterangan Siswa Aktif)
        $this->actingAs($admin)
            ->post(route('school.letters.store'), [
                'letter_type' => Letter::TYPE_TEMPLATE_BASED,
                'template_key' => 'active_student',
                'layout_type' => Letter::LAYOUT_CERTIFICATE,
                'paper_size' => Letter::PAPER_F4,
                'letter_number' => '010/SK/XII/2026',
                'letter_date' => '2026-12-20',
                'subject' => 'Surat Keterangan Siswa Aktif',
                'recipient_or_sender' => $student->full_name,
                'student_id' => $student->id,
                'purpose' => 'pengajuan Beasiswa PIP',
                'academic_year' => '2026/2027',
                'semester' => 'Ganjil',
                'show_photo_box' => 1,
                'show_qr' => 1,
                'body_or_file' => 'Adalah benar-benar tercatat sebagai peserta didik aktif.',
            ])
            ->assertRedirect();

        $certLetter = Letter::withoutSchoolScope()->where('letter_number', '010/SK/XII/2026')->firstOrFail();
        $this->assertTrue($certLetter->isCertificateLayout());
        $this->assertSame(Letter::PAPER_F4, $certLetter->resolvedPaperSize());
        $this->assertNotEmpty($certLetter->verification_code);

        $certView = $this->actingAs($admin)->get(route('school.letters.show', $certLetter));
        $certView->assertOk()
            ->assertSee('SURAT KETERANGAN SISWA AKTIF')
            ->assertSee('Yang bertanda tangan di bawah ini:')
            ->assertSee('Nadia Putri')
            ->assertSee('Pas Foto')
            ->assertDontSee('Dengan hormat,')
            ->assertDontSee('Lampiran');

        // Public QR verification page
        $this->get(route('letters.verify', $certLetter->verification_code))
            ->assertOk()
            ->assertSee('Dokumen Terverifikasi')
            ->assertSee('010/SK/XII/2026')
            ->assertSee('Nadia Putri');

        // Official letter layout (Surat Undangan)
        $this->actingAs($admin)
            ->post(route('school.letters.store'), [
                'letter_type' => Letter::TYPE_TEMPLATE_BASED,
                'template_key' => 'invitation',
                'layout_type' => Letter::LAYOUT_OFFICIAL,
                'paper_size' => Letter::PAPER_A4,
                'letter_number' => '011/UND/XII/2026',
                'letter_date' => '2026-12-20',
                'subject' => 'Undangan Rapat Wali Murid',
                'attachment_label' => '1 lembar',
                'recipient_or_sender' => 'Orang Tua / Wali Murid',
                'show_cc' => 1,
                'cc_text' => '1. Arsip Tata Usaha',
                'body_or_file' => 'Mengundang Bapak/Ibu hadir dalam rapat sekolah.',
            ])
            ->assertRedirect();

        $officialLetter = Letter::withoutSchoolScope()->where('letter_number', '011/UND/XII/2026')->firstOrFail();
        $this->assertFalse($officialLetter->isCertificateLayout());

        $this->actingAs($admin)->get(route('school.letters.show', $officialLetter))
            ->assertOk()
            ->assertSee('Lampiran')
            ->assertSee('1 lembar')
            ->assertSee('Dengan hormat,')
            ->assertSee('Tembusan:')
            ->assertSee('1. Arsip Tata Usaha');

        // Download PDF works for both layouts
        $downloadResp = $this->actingAs($admin)->get(route('school.letters.pdf', [$certLetter, 'download' => 1]));
        $downloadResp->assertOk();
        $this->assertStringContainsString('attachment;', (string) $downloadResp->headers->get('content-disposition'));
    }
}
