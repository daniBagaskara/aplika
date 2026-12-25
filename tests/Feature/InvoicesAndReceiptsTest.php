<?php

namespace Tests\Feature;

use App\Enums\BillingCycle;
use App\Enums\UserRole;
use App\Models\FeeType;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\School;
use App\Models\Student;
use App\Models\StudentBill;
use App\Models\User;
use App\Services\DocumentSecurityService;
use App\Services\SubscriptionService;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvoicesAndReceiptsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PlanSeeder::class);
    }

    public function test_spp_invoice_pdf_and_student_portal_downloads_enforce_ownership(): void
    {
        $proPlan = Plan::where('code', Plan::CODE_PRO)->firstOrFail();
        $schoolA = School::factory()->create(['plan_id' => $proPlan->id]);
        $schoolB = School::factory()->create(['plan_id' => $proPlan->id]);

        $adminA = User::factory()->forSchool($schoolA, UserRole::SchoolAdmin)->create();
        $adminB = User::factory()->forSchool($schoolB, UserRole::SchoolAdmin)->create();

        $studentUser1 = User::factory()->forSchool($schoolA, UserRole::Student)->create();
        $studentUser2 = User::factory()->forSchool($schoolA, UserRole::Student)->create();
        $student1 = Student::factory()->create(['school_id' => $schoolA->id, 'user_id' => $studentUser1->id]);
        $student2 = Student::factory()->create(['school_id' => $schoolA->id, 'user_id' => $studentUser2->id]);

        $feeType = FeeType::withoutSchoolScope()->create([
            'school_id' => $schoolA->id,
            'name' => 'SPP Bulanan',
            'category' => FeeType::CATEGORY_MONTHLY,
            'default_amount' => 350000,
            'is_active' => true,
        ]);

        $bill = StudentBill::withoutSchoolScope()->create([
            'school_id' => $schoolA->id,
            'student_id' => $student1->id,
            'fee_type_id' => $feeType->id,
            'bill_number' => 'TAG-2026-0001',
            'period_month' => 12,
            'period_year' => 2026,
            'period_label' => 'Desember 2026',
            'due_date' => '2026-12-20',
            'amount' => 350000,
            'discount_amount' => 50000,
            'paid_amount' => 150000,
            'status' => StudentBill::STATUS_PARTIAL,
        ]);

        $payment = Payment::withoutSchoolScope()->create([
            'school_id' => $schoolA->id,
            'student_bill_id' => $bill->id,
            'receipt_number' => 'KWT-202612-0001',
            'payment_date' => '2026-12-10',
            'amount' => 150000,
            'payment_method' => Payment::METHOD_TRANSFER,
            'received_by' => $adminA->id,
        ]);

        // School admin A can stream SPP invoice PDF; admin B gets 404
        $invResp = $this->actingAs($adminA)->get(route('school.finance.bills.invoice-pdf', $bill));
        $invResp->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $invResp->headers->get('content-type'));

        $this->actingAs($adminB)->get(route('school.finance.bills.invoice-pdf', $bill->id))->assertNotFound();

        // Student 1 sees Invoice & Kwitansi buttons and can download both PDFs
        $this->actingAs($studentUser1)->get(route('student.bills'))
            ->assertOk()
            ->assertSee('Invoice')
            ->assertSee('Kwitansi');

        $studentInvPdf = $this->actingAs($studentUser1)->get(route('student.bills.invoice-pdf', $bill));
        $studentInvPdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $studentInvPdf->headers->get('content-type'));

        $studentPayPdf = $this->actingAs($studentUser1)->get(route('student.payments.receipt-pdf', $payment));
        $studentPayPdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $studentPayPdf->headers->get('content-type'));

        // Student 2 cannot download Student 1's invoice or receipt
        $this->actingAs($studentUser2)->get(route('student.bills.invoice-pdf', $bill))->assertForbidden();
        $this->actingAs($studentUser2)->get(route('student.payments.receipt-pdf', $payment))->assertForbidden();

        // Make sure unused student2 var is referenced cleanly
        $this->assertNotSame($student1->id, $student2->id);
    }

    public function test_subscription_invoice_and_receipt_pdf_for_super_admin_and_school_billing(): void
    {
        $proPlan = Plan::where('code', Plan::CODE_PRO)->firstOrFail();
        $superAdmin = User::factory()->superAdmin()->create();
        $schoolA = School::factory()->expired()->create(['plan_id' => $proPlan->id]);
        $schoolB = School::factory()->create(['plan_id' => $proPlan->id]);

        $adminA = User::factory()->forSchool($schoolA, UserRole::SchoolAdmin)->create();
        $adminB = User::factory()->forSchool($schoolB, UserRole::SchoolAdmin)->create();

        $service = app(SubscriptionService::class);
        $invoiceA = $service->createInvoice($schoolA, $proPlan, BillingCycle::Annual, 2500000, 'Perpanjangan tahunan');

        // Super admin can view unpaid invoice PDF
        $superPdf = $this->actingAs($superAdmin)->get(route('super-admin.invoices.pdf', $invoiceA));
        $superPdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $superPdf->headers->get('content-type'));

        // Expired school A can still open billing page and download own invoice PDF
        $this->actingAs($adminA)->get(route('school.billing.index'))
            ->assertOk()
            ->assertSee($invoiceA->invoice_number);

        $schoolPdf = $this->actingAs($adminA)->get(route('school.billing.pdf', $invoiceA));
        $schoolPdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $schoolPdf->headers->get('content-type'));

        // School B cannot download School A's invoice
        $this->actingAs($adminB)->get(route('school.billing.pdf', $invoiceA->id))->assertNotFound();

        // After marking paid, super admin & school A can download receipt PDF
        $service->markInvoiceAsPaid($invoiceA);
        $paidPdf = $this->actingAs($adminA)->get(route('school.billing.pdf', $invoiceA->fresh()));
        $paidPdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $paidPdf->headers->get('content-type'));

        $this->assertInstanceOf(Invoice::class, $invoiceA->fresh());
    }

    public function test_anti_forgery_security_background_qr_and_hmac_verification_endpoints(): void
    {
        $proPlan = Plan::where('code', Plan::CODE_PRO)->firstOrFail();
        $school = School::factory()->create(['plan_id' => $proPlan->id, 'name' => 'SMP Anti Palsu']);
        $student = Student::factory()->create(['school_id' => $school->id, 'full_name' => 'Budi Santoso', 'nis' => '20269988']);
        $admin = User::factory()->forSchool($school, UserRole::SchoolAdmin)->create();

        $invoice = app(SubscriptionService::class)->createInvoice($school, $proPlan, BillingCycle::Monthly, 199000);
        app(SubscriptionService::class)->markInvoiceAsPaid($invoice);

        $feeType = FeeType::withoutSchoolScope()->create([
            'school_id' => $school->id,
            'name' => 'SPP',
            'category' => FeeType::CATEGORY_MONTHLY,
            'default_amount' => 250000,
            'is_active' => true,
        ]);
        $bill = StudentBill::withoutSchoolScope()->create([
            'school_id' => $school->id,
            'student_id' => $student->id,
            'fee_type_id' => $feeType->id,
            'bill_number' => 'TAG-SEC-0001',
            'period_month' => 12,
            'period_year' => 2026,
            'period_label' => 'Desember 2026',
            'due_date' => '2026-12-20',
            'amount' => 250000,
            'discount_amount' => 0,
            'paid_amount' => 250000,
            'status' => StudentBill::STATUS_PAID,
        ]);
        $payment = Payment::withoutSchoolScope()->create([
            'school_id' => $school->id,
            'student_bill_id' => $bill->id,
            'receipt_number' => 'KWT-SEC-0001',
            'payment_date' => '2026-12-12',
            'amount' => 250000,
            'payment_method' => Payment::METHOD_QRIS,
            'received_by' => $admin->id,
        ]);

        $security = app(DocumentSecurityService::class);
        $bgUri = $security->securityPaperDataUri('APLIKA • LUNAS', '#0D9488');
        $this->assertNotNull($bgUri);
        $this->assertStringStartsWith('data:image/png;base64,', $bgUri);

        // Valid subscription invoice verification
        $invToken = $security->verificationToken(DocumentSecurityService::TYPE_SUBSCRIPTION_INVOICE, $invoice->id, $invoice->invoice_number);
        $this->get(route('documents.verify', [DocumentSecurityService::TYPE_SUBSCRIPTION_INVOICE, $invoice->id, $invToken]))
            ->assertOk()
            ->assertSee('Dokumen Terverifikasi Asli')
            ->assertSee('Rp 199.000')
            ->assertSee('SMP Anti Palsu');

        // Tampered token rejected
        $this->get(route('documents.verify', [DocumentSecurityService::TYPE_SUBSCRIPTION_INVOICE, $invoice->id, 'DEADBEF0000000000000']))
            ->assertOk()
            ->assertSee('Tanda Tangan Dokumen Tidak Cocok');

        // Valid SPP receipt verification masks student name
        $payToken = $security->verificationToken(DocumentSecurityService::TYPE_SPP_RECEIPT, $payment->id, $payment->receipt_number);
        $this->get(route('documents.verify', [DocumentSecurityService::TYPE_SPP_RECEIPT, $payment->id, $payToken]))
            ->assertOk()
            ->assertSee('Dokumen Terverifikasi Asli')
            ->assertSee('Rp 250.000')
            ->assertSee('Bu** Sa*****')
            ->assertDontSee('Budi Santoso');
    }
}
