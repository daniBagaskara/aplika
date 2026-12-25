<?php

namespace Tests\Feature;

use App\Enums\BillingCycle;
use App\Enums\UserRole;
use App\Models\AcademicClass;
use App\Models\AcademicTerm;
use App\Models\ExamCard;
use App\Models\ExamEvent;
use App\Models\ExamRoom;
use App\Models\ExamSession;
use App\Models\FeeType;
use App\Models\Plan;
use App\Models\School;
use App\Models\Student;
use App\Models\StudentBill;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Services\SubscriptionService;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExamSessionsAndBillingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PlanSeeder::class);
    }

    public function test_exam_sessions_rooms_auto_distribute_proctor_conflict_and_bulk_pdfs(): void
    {
        $proPlan = Plan::where('code', Plan::CODE_PRO)->firstOrFail();
        $schoolA = School::factory()->create(['plan_id' => $proPlan->id]);
        $schoolB = School::factory()->create(['plan_id' => $proPlan->id]);

        $adminA = User::factory()->forSchool($schoolA, UserRole::SchoolAdmin)->create();
        $adminB = User::factory()->forSchool($schoolB, UserRole::SchoolAdmin)->create();

        $term = AcademicTerm::withoutSchoolScope()->create([
            'school_id' => $schoolA->id,
            'academic_year' => '2026/2027',
            'semester' => 'odd',
            'label' => 'TA 2026/2027 Ganjil',
            'is_active' => true,
        ]);

        $class7A = AcademicClass::factory()->create(['school_id' => $schoolA->id, 'name' => '7A', 'level' => '7']);
        $class7B = AcademicClass::factory()->create(['school_id' => $schoolA->id, 'name' => '7B', 'level' => '7']);

        $subject = Subject::withoutSchoolScope()->create([
            'school_id' => $schoolA->id,
            'name' => 'Matematika',
            'code' => 'MTK',
            'is_active' => true,
        ]);

        $teacher = Teacher::withoutSchoolScope()->create([
            'school_id' => $schoolA->id,
            'full_name' => 'Bu Sari, S.Pd.',
            'position' => 'Guru Matematika',
            'status' => 'active',
        ]);

        foreach (['Andi', 'Bima'] as $i => $name) {
            Student::factory()->create([
                'school_id' => $schoolA->id,
                'class_id' => $class7A->id,
                'nis' => '7A0'.($i + 1),
                'full_name' => $name,
                'status' => 'active',
            ]);
        }
        foreach (['Citra', 'Dina'] as $i => $name) {
            Student::factory()->create([
                'school_id' => $schoolA->id,
                'class_id' => $class7B->id,
                'nis' => '7B0'.($i + 1),
                'full_name' => $name,
                'status' => 'active',
            ]);
        }

        $event = ExamEvent::withoutSchoolScope()->create([
            'school_id' => $schoolA->id,
            'academic_term_id' => $term->id,
            'title' => 'PAS Ganjil 2026',
            'exam_type' => 'uas',
            'start_date' => '2026-12-07',
            'end_date' => '2026-12-12',
            'is_published' => true,
        ]);

        // Add 2 sessions & 1 room (capacity 2 -> total 2 x 2 = 4 seats)
        $this->actingAs($adminA)->post(route('school.exams.sessions.store', $event), [
            'name' => 'Sesi 1',
            'start_time' => '07:30',
            'end_time' => '09:30',
        ])->assertRedirect();
        $this->actingAs($adminA)->post(route('school.exams.sessions.store', $event), [
            'name' => 'Sesi 2',
            'start_time' => '10:00',
            'end_time' => '12:00',
        ])->assertRedirect();

        $this->actingAs($adminA)->post(route('school.exams.rooms.store', $event), [
            'name' => 'Lab Komputer 1',
            'capacity' => 2,
            'location' => 'Lantai 2',
        ])->assertRedirect();

        $session1 = ExamSession::withoutSchoolScope()->where('exam_event_id', $event->id)->where('name', 'Sesi 1')->firstOrFail();
        $session2 = ExamSession::withoutSchoolScope()->where('exam_event_id', $event->id)->where('name', 'Sesi 2')->firstOrFail();
        $room = ExamRoom::withoutSchoolScope()->where('exam_event_id', $event->id)->firstOrFail();

        // Auto distribute interleaved across classes
        $this->actingAs($adminA)->post(route('school.exams.auto-distribute', $event), [
            'strategy' => 'interleaved',
            'overwrite_existing' => '1',
        ])->assertRedirect()->assertSessionHas('success');

        $cards = ExamCard::withoutSchoolScope()
            ->with('student.academicClass')
            ->where('exam_event_id', $event->id)
            ->orderBy('exam_session_id')
            ->orderBy('seat_number')
            ->get();

        $this->assertCount(4, $cards);
        // Sesi 1 seat 01 = 7A (Andi), seat 02 = 7B (Citra)
        $this->assertSame($session1->id, $cards[0]->exam_session_id);
        $this->assertSame('7A', $cards[0]->student->academicClass->name);
        $this->assertSame('7B', $cards[1]->student->academicClass->name);
        $this->assertSame($session2->id, $cards[2]->exam_session_id);

        // Proctor assignment succeeds once, rejects conflict on same date + session
        $this->actingAs($adminA)->post(route('school.exams.proctors.store', $event), [
            'exam_date' => '2026-12-07',
            'exam_session_id' => $session1->id,
            'exam_room_id' => $room->id,
            'teacher_id' => $teacher->id,
            'role' => 'utama',
        ])->assertRedirect()->assertSessionHas('success');

        $this->actingAs($adminA)->post(route('school.exams.proctors.store', $event), [
            'exam_date' => '2026-12-07',
            'exam_session_id' => $session1->id,
            'exam_room_id' => $room->id,
            'teacher_id' => $teacher->id,
            'role' => 'pendamping',
        ])->assertRedirect()->assertSessionHas('error');

        // All 4 bulk PDF endpoints return valid PDFs for owner school
        foreach ([
            route('school.exams.cards.bulk-pdf', ['examEvent' => $event, 'exam_session_id' => $session1->id]),
            route('school.exams.attendance-sheet-pdf', ['examEvent' => $event, 'exam_room_id' => $room->id, 'exam_session_id' => $session1->id, 'exam_date' => '2026-12-07', 'subject_id' => $subject->id]),
            route('school.exams.desk-cards-pdf', ['examEvent' => $event, 'exam_room_id' => $room->id, 'exam_session_id' => $session1->id]),
            route('school.exams.minutes-pdf', ['examEvent' => $event, 'exam_room_id' => $room->id, 'exam_session_id' => $session1->id, 'exam_date' => '2026-12-07', 'subject_id' => $subject->id]),
        ] as $url) {
            $resp = $this->actingAs($adminA)->get($url);
            $resp->assertOk();
            $this->assertStringContainsString('application/pdf', (string) $resp->headers->get('content-type'));
        }

        // Cross-tenant admin cannot access event bulk PDF
        $this->actingAs($adminB)
            ->get(route('school.exams.cards.bulk-pdf', $event->id))
            ->assertNotFound();
    }

    public function test_school_bank_account_saves_and_renders_on_spp_invoice_and_aplika_bank_on_subscription_invoice(): void
    {
        $proPlan = Plan::where('code', Plan::CODE_PRO)->firstOrFail();
        $school = School::factory()->create(['plan_id' => $proPlan->id]);
        $admin = User::factory()->forSchool($school, UserRole::SchoolAdmin)->create();
        $superAdmin = User::factory()->superAdmin()->create();
        $student = Student::factory()->create(['school_id' => $school->id]);

        $this->actingAs($admin)->put(route('school.settings.update'), [
            'name' => $school->name,
            'npsn_or_code' => $school->npsn_or_code,
            'active_academic_year' => '2026/2027',
            'ppdb_wave_label' => 'Gelombang 1',
            'letter_number_format' => '{seq}/SK/{month_roman}/{year}',
            'signatory_title' => 'Kepala Sekolah',
            'bank_name' => 'BSI',
            'bank_account_number' => '7778889990',
            'bank_account_holder' => 'Yayasan Cendekia',
            'payment_instructions' => 'Kirim bukti ke WA TU.',
        ])->assertRedirect(route('school.settings.edit'));

        $school->refresh();
        $this->assertTrue($school->hasBankAccount());

        $feeType = FeeType::withoutSchoolScope()->create([
            'school_id' => $school->id,
            'name' => 'SPP',
            'category' => FeeType::CATEGORY_MONTHLY,
            'default_amount' => 300000,
            'is_active' => true,
        ]);
        $bill = StudentBill::withoutSchoolScope()->create([
            'school_id' => $school->id,
            'student_id' => $student->id,
            'fee_type_id' => $feeType->id,
            'bill_number' => 'TAG-BANK-01',
            'period_month' => 12,
            'period_year' => 2026,
            'period_label' => 'Desember 2026',
            'due_date' => '2026-12-28',
            'amount' => 300000,
            'discount_amount' => 0,
            'paid_amount' => 0,
            'status' => StudentBill::STATUS_UNPAID,
        ]);

        $sppHtml = view('school.finance.invoice-pdf', [
            'school' => $school,
            'bill' => $bill->load(['student.academicClass', 'feeType', 'payments']),
            'logoDataUri' => null,
            'security' => ['verifyCode' => 'TESTCODE'],
        ])->render();
        $this->assertStringContainsString('7778889990', $sppHtml);
        $this->assertStringContainsString('Yayasan Cendekia', $sppHtml);

        // Configure Aplika central billing bank account
        config()->set('aplika.billing_payment', [
            'bank_name' => 'Mandiri',
            'account_number' => '1300012345678',
            'account_holder' => 'PT Aplika Nusantara',
            'instructions' => 'Cantumkan nomor invoice.',
        ]);

        $invoice = app(SubscriptionService::class)->createInvoice($school, $proPlan, BillingCycle::Monthly, 199000);
        $unpaidHtml = view('super-admin.invoices.pdf', [
            'invoice' => $invoice->load(['school', 'plan']),
            'security' => ['verifyCode' => 'TESTCODE'],
        ])->render();
        $this->assertStringContainsString('1300012345678', $unpaidHtml);

        // When paid, payment bank instructions should NOT appear
        app(SubscriptionService::class)->markInvoiceAsPaid($invoice);
        $paidHtml = view('super-admin.invoices.pdf', [
            'invoice' => $invoice->fresh(['school', 'plan']),
            'security' => ['verifyCode' => 'TESTCODE'],
        ])->render();
        $this->assertStringNotContainsString('1300012345678', $paidHtml);

        $this->actingAs($superAdmin)->get(route('super-admin.invoices.pdf', $invoice))->assertOk();
    }
}
