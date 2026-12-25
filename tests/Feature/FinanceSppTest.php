<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\AcademicClass;
use App\Models\FeeType;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\School;
use App\Models\Student;
use App\Models\StudentBill;
use App\Models\User;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinanceSppTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PlanSeeder::class);
    }

    public function test_basic_plan_has_full_access_to_all_finance_routes(): void
    {
        $basicPlan = Plan::where('code', Plan::CODE_BASIC)->firstOrFail();
        $school = School::factory()->create(['plan_id' => $basicPlan->id]);
        $admin = User::factory()->forSchool($school, UserRole::SchoolAdmin)->create();

        $this->actingAs($admin)->get(route('school.finance.index'))->assertOk();
        $this->actingAs($admin)->get(route('school.finance.fee-types.index'))->assertOk();
        $this->actingAs($admin)->get(route('school.finance.bills.create'))->assertOk();
        $this->actingAs($admin)->get(route('school.finance.arrears'))->assertOk();
    }

    public function test_pro_treasurer_can_generate_bills_record_partial_and_full_payments_and_stream_receipt_pdf(): void
    {
        $proPlan = Plan::where('code', Plan::CODE_PRO)->firstOrFail();
        $school = School::factory()->create(['plan_id' => $proPlan->id]);
        $treasurer = User::factory()->forSchool($school, UserRole::Treasurer)->create();
        $class = AcademicClass::factory()->create(['school_id' => $school->id, 'name' => '1A']);
        $student = Student::factory()->create(['school_id' => $school->id, 'class_id' => $class->id, 'status' => 'active']);

        // Create fee type
        $this->actingAs($treasurer)->post(route('school.finance.fee-types.store'), [
            'name' => 'SPP Bulanan',
            'category' => FeeType::CATEGORY_MONTHLY,
            'default_amount' => 300000,
            'is_active' => '1',
        ])->assertRedirect(route('school.finance.fee-types.index'));

        $feeType = FeeType::withoutSchoolScope()->where('school_id', $school->id)->firstOrFail();

        // Generate bill for class 1A
        $this->actingAs($treasurer)->post(route('school.finance.bills.store'), [
            'fee_type_id' => $feeType->id,
            'period_month' => 12,
            'period_year' => 2026,
            'target_mode' => 'class',
            'class_id' => $class->id,
        ])->assertRedirect(route('school.finance.index'));

        $bill = StudentBill::withoutSchoolScope()->where('school_id', $school->id)->firstOrFail();
        $this->assertSame(StudentBill::STATUS_UNPAID, $bill->status);
        $this->assertSame(300000.0, (float) $bill->amount);

        // Partial payment (100,000) -> status partial
        $this->actingAs($treasurer)->post(route('school.finance.bills.payments.store', $bill), [
            'amount' => 100000,
            'payment_date' => '2026-12-14',
            'payment_method' => Payment::METHOD_CASH,
            'notes' => 'Cicilan 1',
        ])->assertRedirect(route('school.finance.bills.show', $bill));

        $bill->refresh();
        $this->assertSame(StudentBill::STATUS_PARTIAL, $bill->status);
        $this->assertSame(200000.0, $bill->remainingAmount());

        // Overpayment rejected
        $this->actingAs($treasurer)->post(route('school.finance.bills.payments.store', $bill), [
            'amount' => 250000,
            'payment_date' => '2026-12-14',
            'payment_method' => Payment::METHOD_TRANSFER,
        ])->assertSessionHas('error');

        // Remaining payment (200,000) -> status paid
        $this->actingAs($treasurer)->post(route('school.finance.bills.payments.store', $bill), [
            'amount' => 200000,
            'payment_date' => '2026-12-14',
            'payment_method' => Payment::METHOD_TRANSFER,
        ])->assertRedirect(route('school.finance.bills.show', $bill));

        $bill->refresh();
        $this->assertSame(StudentBill::STATUS_PAID, $bill->status);
        $this->assertSame(0.0, $bill->remainingAmount());

        // Render PDF receipt
        $payment = Payment::withoutSchoolScope()->where('student_bill_id', $bill->id)->latest('id')->firstOrFail();
        $pdfResp = $this->actingAs($treasurer)->get(route('school.finance.payments.receipt-pdf', $payment));
        $pdfResp->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfResp->headers->get('content-type'));

        // Export arrears CSV/XLSX
        $this->actingAs($treasurer)->get(route('school.finance.arrears.export', ['format' => 'xlsx']))->assertOk();
    }

    public function test_finance_bills_and_payments_are_isolated_across_tenants(): void
    {
        $proPlan = Plan::where('code', Plan::CODE_PRO)->firstOrFail();
        $schoolA = School::factory()->create(['plan_id' => $proPlan->id]);
        $schoolB = School::factory()->create(['plan_id' => $proPlan->id]);

        $adminA = User::factory()->forSchool($schoolA, UserRole::SchoolAdmin)->create();

        $studentB = Student::factory()->create(['school_id' => $schoolB->id, 'full_name' => 'Siswa Keuangan B']);
        $feeTypeB = FeeType::factory()->create(['school_id' => $schoolB->id]);
        $billB = StudentBill::factory()->create([
            'school_id' => $schoolB->id,
            'student_id' => $studentB->id,
            'fee_type_id' => $feeTypeB->id,
        ]);
        $paymentB = Payment::factory()->create([
            'school_id' => $schoolB->id,
            'student_bill_id' => $billB->id,
        ]);

        $this->actingAs($adminA)->get(route('school.finance.index'))->assertOk()->assertDontSee('Siswa Keuangan B');
        $this->actingAs($adminA)->get(route('school.finance.bills.show', $billB->id))->assertNotFound();
        $this->actingAs($adminA)->get(route('school.finance.payments.receipt-pdf', $paymentB->id))->assertNotFound();
        $this->actingAs($adminA)->post(route('school.finance.bills.payments.store', $billB->id), [
            'amount' => 50000,
            'payment_date' => '2026-12-14',
            'payment_method' => Payment::METHOD_CASH,
        ])->assertNotFound();
    }
}
