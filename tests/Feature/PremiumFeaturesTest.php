<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\AcademicClass;
use App\Models\Asset;
use App\Models\AssetLog;
use App\Models\Attendance;
use App\Models\FeeType;
use App\Models\LetterTemplate;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\PpdbWave;
use App\Models\School;
use App\Models\SchoolUnit;
use App\Models\Student;
use App\Models\StudentBill;
use App\Models\User;
use App\Services\LetterService;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PremiumFeaturesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PlanSeeder::class);
    }

    public function test_basic_plan_can_also_access_all_full_admin_routes(): void
    {
        $basicPlan = Plan::where('code', Plan::CODE_BASIC)->firstOrFail();
        $school = School::factory()->create(['plan_id' => $basicPlan->id]);
        $admin = User::factory()->forSchool($school, UserRole::SchoolAdmin)->create();

        $this->actingAs($admin)->get(route('school.units.index'))->assertOk();
        $this->actingAs($admin)->get(route('school.letter-templates.index'))->assertOk();
        $this->actingAs($admin)->get(route('school.ppdb.waves.index'))->assertOk();
        $this->actingAs($admin)->get(route('school.finance.report'))->assertOk();
        $this->actingAs($admin)->get(route('school.attendance.analytics'))->assertOk();
    }

    public function test_premium_multi_unit_and_custom_letter_template_work_with_tenant_isolation(): void
    {
        $premiumPlan = Plan::where('code', Plan::CODE_PREMIUM)->firstOrFail();
        $schoolA = School::factory()->create(['plan_id' => $premiumPlan->id, 'name' => 'Yayasan A']);
        $schoolB = School::factory()->create(['plan_id' => $premiumPlan->id, 'name' => 'Yayasan B']);

        $adminA = User::factory()->forSchool($schoolA, UserRole::SchoolAdmin)->create();

        // Multi-unit CRUD
        $this->actingAs($adminA)->post(route('school.units.store'), [
            'code' => 'UNIT-TK',
            'name' => 'TK Yayasan A',
            'level' => 'TK',
            'head_name' => 'Ibu Sari',
            'is_active' => '1',
        ])->assertRedirect(route('school.units.index'));

        $unitA = SchoolUnit::withoutSchoolScope()->where('school_id', $schoolA->id)->firstOrFail();
        $unitB = SchoolUnit::factory()->create(['school_id' => $schoolB->id, 'name' => 'Unit Rahasia B']);

        $this->actingAs($adminA)->get(route('school.units.show', $unitA))->assertOk()->assertSee('TK Yayasan A');
        $this->actingAs($adminA)->get(route('school.units.show', $unitB->id))->assertNotFound();

        // Custom Letter Template CRUD & variable substitution
        $this->actingAs($adminA)->post(route('school.letter-templates.store'), [
            'code' => 'TPL-PRESTASI',
            'name' => 'Surat Keterangan Prestasi',
            'default_subject' => 'Keterangan Prestasi Siswa',
            'body_template' => 'Siswa {student_name} (NIS {student_nis}) dari {school_name} berprestasi.',
            'is_active' => '1',
        ])->assertRedirect(route('school.letter-templates.index'));

        $templateA = LetterTemplate::withoutSchoolScope()->where('school_id', $schoolA->id)->firstOrFail();
        $studentA = Student::factory()->create(['school_id' => $schoolA->id, 'nis' => '9988', 'full_name' => 'Raka Wijaya']);

        $rendered = app(LetterService::class)->renderCustomTemplate($templateA, $schoolA, $studentA);
        $this->assertStringContainsString('Raka Wijaya', $rendered);
        $this->assertStringContainsString('9988', $rendered);
        $this->assertStringContainsString('Yayasan A', $rendered);

        $templateB = LetterTemplate::factory()->create(['school_id' => $schoolB->id]);
        $this->actingAs($adminA)->get(route('school.letter-templates.edit', $templateB->id))->assertNotFound();
    }

    public function test_premium_ppdb_waves_enforce_quota_and_render_stats(): void
    {
        $premiumPlan = Plan::where('code', Plan::CODE_PREMIUM)->firstOrFail();
        $school = School::factory()->create([
            'plan_id' => $premiumPlan->id,
            'npsn_or_code' => '20269901',
            'ppdb_open' => true,
        ]);
        $admin = User::factory()->forSchool($school, UserRole::SchoolAdmin)->create();

        $this->actingAs($admin)->post(route('school.ppdb.waves.store'), [
            'name' => 'Gelombang Prestasi',
            'track' => 'Prestasi',
            'quota' => 1,
            'is_active' => '1',
        ])->assertRedirect(route('school.ppdb.waves.index'));

        $wave = PpdbWave::withoutSchoolScope()->where('school_id', $school->id)->firstOrFail();

        // 1st applicant fills quota (1/1)
        $this->post(route('ppdb.public.store', $school->ppdb_token), [
            'full_name' => 'Pendaftar Pertama',
            'gender' => 'L',
            'parent_name' => 'Orang Tua 1',
            'parent_phone' => '081234567001',
            'ppdb_wave_id' => $wave->id,
        ])->assertRedirect();

        // 2nd applicant rejected because wave quota is full
        $this->from(route('ppdb.public.form', $school->ppdb_token))
            ->post(route('ppdb.public.store', $school->ppdb_token), [
                'full_name' => 'Pendaftar Kedua',
                'gender' => 'P',
                'parent_name' => 'Orang Tua 2',
                'parent_phone' => '081234567002',
                'ppdb_wave_id' => $wave->id,
            ])
            ->assertSessionHasErrors('ppdb_wave_id');

        $this->actingAs($admin)->get(route('school.ppdb.waves.index'))
            ->assertOk()
            ->assertSee('Gelombang Prestasi');
    }

    public function test_premium_scholarship_discount_cash_vs_bank_report_asset_logs_and_attendance_analytics(): void
    {
        $premiumPlan = Plan::where('code', Plan::CODE_PREMIUM)->firstOrFail();
        $school = School::factory()->create(['plan_id' => $premiumPlan->id]);
        $admin = User::factory()->forSchool($school, UserRole::SchoolAdmin)->create();
        $treasurer = User::factory()->forSchool($school, UserRole::Treasurer)->create();

        $class = AcademicClass::factory()->create(['school_id' => $school->id, 'name' => '7A']);
        $student = Student::factory()->create(['school_id' => $school->id, 'class_id' => $class->id]);
        $feeType = FeeType::factory()->create(['school_id' => $school->id, 'default_amount' => 500000]);
        $bill = StudentBill::factory()->create([
            'school_id' => $school->id,
            'student_id' => $student->id,
            'fee_type_id' => $feeType->id,
            'amount' => 500000,
            'paid_amount' => 250000,
            'status' => StudentBill::STATUS_PARTIAL,
        ]);

        // Applying 250,000 scholarship discount makes net = 250,000 -> paid!
        $this->actingAs($treasurer)->patch(route('school.finance.bills.discount', $bill), [
            'discount_amount' => 250000,
            'discount_note' => 'Beasiswa Prestasi 50%',
        ])->assertRedirect(route('school.finance.bills.show', $bill));

        $bill->refresh();
        $this->assertSame(StudentBill::STATUS_PAID, $bill->status);
        $this->assertSame(0.0, $bill->remainingAmount());

        // Cash vs Bank Report + Export
        Payment::factory()->create([
            'school_id' => $school->id,
            'student_bill_id' => $bill->id,
            'payment_date' => now()->toDateString(),
            'amount' => 250000,
            'payment_method' => Payment::METHOD_TRANSFER,
        ]);

        $this->actingAs($treasurer)->get(route('school.finance.report'))->assertOk()->assertSee('250.000');
        $this->actingAs($treasurer)->get(route('school.finance.report.export', ['format' => 'xlsx']))->assertOk();

        // Asset Mutation automatically updates asset location
        $asset = Asset::factory()->create(['school_id' => $school->id, 'location' => 'Gudang Lama']);
        $this->actingAs($admin)->post(route('school.inventory.logs.store', $asset), [
            'log_type' => AssetLog::TYPE_MUTATION,
            'log_date' => now()->toDateString(),
            'to_location' => 'Lab IPA',
            'performed_by' => 'Staf Sarpras',
            'notes' => 'Dipindahkan ke ruang praktikum',
        ])->assertRedirect(route('school.inventory.show', $asset));

        $this->assertSame('Lab IPA', $asset->fresh()->location);

        // Attendance analytics lists recurring late/absent students
        Attendance::factory()->create([
            'school_id' => $school->id,
            'student_id' => $student->id,
            'class_id' => $class->id,
            'target_type' => Attendance::TARGET_STUDENT,
            'attendance_date' => now()->toDateString(),
            'status' => Attendance::STATUS_LATE,
        ]);

        $this->actingAs($admin)->get(route('school.attendance.analytics'))
            ->assertOk()
            ->assertSee($student->full_name);
    }
}
