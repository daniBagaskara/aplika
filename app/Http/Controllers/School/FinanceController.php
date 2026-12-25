<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\AcademicClass;
use App\Models\FeeType;
use App\Models\Payment;
use App\Models\Student;
use App\Models\StudentBill;
use App\Services\DocumentSecurityService;
use App\Services\FinanceService;
use Barryvdh\DomPDF\Facade\Pdf;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class FinanceController extends Controller
{
    public function index(Request $request, FinanceService $financeService): View
    {
        Gate::authorize('viewAny', StudentBill::class);

        $school = $request->user()->school->load('plan');

        $query = StudentBill::query()
            ->with(['student.academicClass', 'feeType'])
            ->latest('period_year')
            ->latest('period_month')
            ->latest('id');

        if ($request->filled('status')) {
            $query->where('status', (string) $request->input('status'));
        }
        if ($request->filled('period_month')) {
            $query->where('period_month', $request->integer('period_month'));
        }
        if ($request->filled('period_year')) {
            $query->where('period_year', $request->integer('period_year'));
        }

        $bills = $query->get();

        $totalBilled = (float) StudentBill::query()->selectRaw('COALESCE(SUM(amount - discount_amount), 0) as total')->value('total');
        $totalPaid = (float) StudentBill::query()->sum('paid_amount');
        $totalArrears = max(0.0, $totalBilled - $totalPaid);
        $thisMonthIncome = (float) Payment::query()
            ->whereYear('payment_date', now()->year)
            ->whereMonth('payment_date', now()->month)
            ->sum('amount');

        $incomeTrend = $financeService->monthlyIncomeTrend($school, 6);

        return view('school.finance.index', compact(
            'school',
            'bills',
            'totalBilled',
            'totalPaid',
            'totalArrears',
            'thisMonthIncome',
            'incomeTrend'
        ));
    }

    public function feeTypesIndex(Request $request): View
    {
        Gate::authorize('viewAny', FeeType::class);

        $school = $request->user()->school;
        $feeTypes = FeeType::query()->withCount('bills')->orderBy('name')->get();

        return view('school.finance.fee-types', compact('school', 'feeTypes'));
    }

    public function feeTypeCreate(): View
    {
        Gate::authorize('create', FeeType::class);

        return view('school.finance.fee-type-form', ['feeType' => null]);
    }

    public function feeTypeStore(Request $request): RedirectResponse
    {
        Gate::authorize('create', FeeType::class);
        $school = $request->user()->school;

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:120',
                Rule::unique('fee_types', 'name')->where('school_id', $school->id),
            ],
            'category' => ['required', Rule::in([FeeType::CATEGORY_MONTHLY, FeeType::CATEGORY_ONCE, FeeType::CATEGORY_ANNUAL])],
            'default_amount' => ['required', 'numeric', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'name.unique' => 'Jenis tagihan dengan nama tersebut sudah ada.',
        ]);

        FeeType::query()->create([
            'school_id' => $school->id,
            'name' => $validated['name'],
            'category' => $validated['category'],
            'default_amount' => $validated['default_amount'],
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()
            ->route('school.finance.fee-types.index')
            ->with('success', "Jenis tagihan {$validated['name']} berhasil ditambahkan.");
    }

    public function feeTypeEdit(FeeType $feeType): View
    {
        Gate::authorize('update', $feeType);

        return view('school.finance.fee-type-form', compact('feeType'));
    }

    public function feeTypeUpdate(Request $request, FeeType $feeType): RedirectResponse
    {
        Gate::authorize('update', $feeType);
        $school = $request->user()->school;

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:120',
                Rule::unique('fee_types', 'name')->where('school_id', $school->id)->ignore($feeType->id),
            ],
            'category' => ['required', Rule::in([FeeType::CATEGORY_MONTHLY, FeeType::CATEGORY_ONCE, FeeType::CATEGORY_ANNUAL])],
            'default_amount' => ['required', 'numeric', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $feeType->update([
            'name' => $validated['name'],
            'category' => $validated['category'],
            'default_amount' => $validated['default_amount'],
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()
            ->route('school.finance.fee-types.index')
            ->with('success', "Jenis tagihan {$feeType->name} berhasil diperbarui.");
    }

    public function feeTypeDestroy(FeeType $feeType): RedirectResponse
    {
        Gate::authorize('delete', $feeType);

        if ($feeType->bills()->exists()) {
            return redirect()
                ->route('school.finance.fee-types.index')
                ->with('error', 'Jenis tagihan tidak dapat dihapus karena sudah memiliki riwayat tagihan siswa.');
        }

        $name = $feeType->name;
        $feeType->delete();

        return redirect()
            ->route('school.finance.fee-types.index')
            ->with('success', "Jenis tagihan {$name} berhasil dihapus.");
    }

    public function createBill(Request $request): View
    {
        Gate::authorize('create', StudentBill::class);

        $school = $request->user()->school;
        $feeTypes = FeeType::query()->where('is_active', true)->orderBy('name')->get();
        $classes = AcademicClass::query()->orderBy('level')->orderBy('name')->get();
        $students = Student::query()->with('academicClass')->where('status', 'active')->orderBy('full_name')->get();

        return view('school.finance.bill-create', compact('school', 'feeTypes', 'classes', 'students'));
    }

    public function storeBill(Request $request, FinanceService $financeService): RedirectResponse
    {
        Gate::authorize('create', StudentBill::class);
        $school = $request->user()->school;

        $validated = $request->validate([
            'fee_type_id' => ['required', Rule::exists('fee_types', 'id')->where('school_id', $school->id)],
            'period_month' => ['required', 'integer', 'between:1,12'],
            'period_year' => ['required', 'integer', 'between:2020,2100'],
            'target_mode' => ['required', Rule::in(['all', 'class', 'student'])],
            'class_id' => ['nullable', 'required_if:target_mode,class', Rule::exists('academic_classes', 'id')->where('school_id', $school->id)],
            'student_id' => ['nullable', 'required_if:target_mode,student', Rule::exists('students', 'id')->where('school_id', $school->id)],
            'custom_amount' => ['nullable', 'numeric', 'min:0'],
            'due_date' => ['nullable', 'date'],
        ], [
            'class_id.required_if' => 'Pilih rombel tujuan tagihan.',
            'student_id.required_if' => 'Pilih siswa tujuan tagihan.',
        ]);

        $feeType = FeeType::query()->findOrFail($validated['fee_type_id']);
        $customAmount = (isset($validated['custom_amount']) && $validated['custom_amount'] !== '')
            ? (float) $validated['custom_amount']
            : null;

        try {
            $result = $financeService->generateBills(
                school: $school,
                feeType: $feeType,
                periodMonth: (int) $validated['period_month'],
                periodYear: (int) $validated['period_year'],
                classId: $validated['target_mode'] === 'class' ? (int) $validated['class_id'] : null,
                studentId: $validated['target_mode'] === 'student' ? (int) $validated['student_id'] : null,
                customAmount: $customAmount,
                dueDate: $validated['due_date'] ?? null
            );
        } catch (DomainException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        $msg = "{$result['created']} tagihan berhasil diterbitkan";
        if ($result['skipped'] > 0) {
            $msg .= " ({$result['skipped']} siswa dilewati karena tagihan periode yang sama sudah ada)";
        }
        $msg .= '.';

        return redirect()
            ->route('school.finance.index')
            ->with('success', $msg);
    }

    public function showBill(Request $request, StudentBill $studentBill): View
    {
        Gate::authorize('view', $studentBill);

        $school = $request->user()->school;
        $studentBill->load(['student.academicClass', 'feeType', 'payments.receiver']);

        return view('school.finance.bill-show', [
            'school' => $school,
            'bill' => $studentBill,
        ]);
    }

    public function storePayment(Request $request, StudentBill $studentBill, FinanceService $financeService): RedirectResponse
    {
        Gate::authorize('update', $studentBill);

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:1'],
            'payment_date' => ['required', 'date'],
            'payment_method' => ['required', Rule::in([Payment::METHOD_CASH, Payment::METHOD_TRANSFER, Payment::METHOD_QRIS])],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'amount.required' => 'Nominal pembayaran wajib diisi.',
            'amount.min' => 'Nominal pembayaran minimal Rp 1.',
        ]);

        try {
            $payment = $financeService->recordPayment(
                bill: $studentBill,
                amount: (float) $validated['amount'],
                paymentDate: $validated['payment_date'],
                paymentMethod: $validated['payment_method'],
                receivedBy: $request->user()->id,
                notes: $validated['notes'] ?? null
            );
        } catch (DomainException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('school.finance.bills.show', $studentBill)
            ->with('success', "Pembayaran {$payment->receipt_number} sebesar Rp ".number_format((float) $payment->amount, 0, ',', '.').' berhasil dicatat.');
    }

    public function invoicePdf(Request $request, StudentBill $studentBill, DocumentSecurityService $security): Response
    {
        Gate::authorize('view', $studentBill);

        $school = $request->user()->school->load('plan');
        $studentBill->load(['student.academicClass', 'feeType', 'payments']);
        $isPaid = $studentBill->status === StudentBill::STATUS_PAID;
        $accent = $isPaid ? '#0D9488' : ($studentBill->status === StudentBill::STATUS_PARTIAL ? '#D97706' : '#DC2626');
        $shortSchool = mb_strtoupper(mb_substr($school->name, 0, 16));
        $label = $isPaid ? "{$shortSchool} • LUNAS" : "{$shortSchool} • {$studentBill->bill_number}";

        $pdf = Pdf::loadView('school.finance.invoice-pdf', [
            'school' => $school,
            'bill' => $studentBill,
            'logoDataUri' => $school->logoBase64DataUri(),
            'security' => $security->pdfSecurityMeta(
                DocumentSecurityService::TYPE_SPP_INVOICE,
                $studentBill->id,
                $studentBill->bill_number,
                $label,
                $accent
            ),
        ])->setPaper('a4', 'portrait');

        $safeNumber = preg_replace('/[^A-Za-z0-9\-_]+/', '-', $studentBill->bill_number);

        return $pdf->stream("invoice-{$safeNumber}.pdf");
    }

    public function receiptPdf(Request $request, Payment $payment, DocumentSecurityService $security): Response
    {
        Gate::authorize('view', $payment);

        $school = $request->user()->school->load('plan');
        $payment->load(['bill.student.academicClass', 'bill.feeType', 'receiver']);
        $isPaid = $payment->bill && $payment->bill->status === StudentBill::STATUS_PAID;
        $accent = $isPaid ? '#0D9488' : '#D97706';
        $shortSchool = mb_strtoupper(mb_substr($school->name, 0, 16));
        $label = $isPaid ? "{$shortSchool} • LUNAS" : "{$shortSchool} • {$payment->receipt_number}";

        $pdf = Pdf::loadView('school.finance.receipt-pdf', [
            'school' => $school,
            'payment' => $payment,
            'logoDataUri' => $school->logoBase64DataUri(),
            'security' => $security->pdfSecurityMeta(
                DocumentSecurityService::TYPE_SPP_RECEIPT,
                $payment->id,
                $payment->receipt_number,
                $label,
                $accent
            ),
        ])->setPaper('a4', 'portrait');

        return $pdf->stream("kwitansi-{$payment->receipt_number}.pdf");
    }

    public function arrears(Request $request): View
    {
        Gate::authorize('viewAny', StudentBill::class);

        $school = $request->user()->school;
        $classes = AcademicClass::query()->orderBy('level')->orderBy('name')->get();

        $query = StudentBill::query()
            ->with(['student.academicClass', 'feeType'])
            ->whereIn('status', [StudentBill::STATUS_UNPAID, StudentBill::STATUS_PARTIAL])
            ->orderBy('period_year')
            ->orderBy('period_month');

        if ($request->filled('period_year')) {
            $query->where('period_year', $request->integer('period_year'));
        }
        if ($request->filled('period_month')) {
            $query->where('period_month', $request->integer('period_month'));
        }
        if ($request->filled('class_id')) {
            $classId = $request->integer('class_id');
            $query->whereHas('student', fn ($q) => $q->where('class_id', $classId));
        }

        $arrears = $query->get();
        $totalArrears = $arrears->sum(fn (StudentBill $bill) => $bill->remainingAmount());

        return view('school.finance.arrears', compact('school', 'classes', 'arrears', 'totalArrears'));
    }

    public function exportArrears(Request $request, FinanceService $financeService): BinaryFileResponse
    {
        Gate::authorize('viewAny', StudentBill::class);

        $school = $request->user()->school;

        return $financeService->exportArrears(
            school: $school,
            periodYear: $request->filled('period_year') ? $request->integer('period_year') : null,
            periodMonth: $request->filled('period_month') ? $request->integer('period_month') : null,
            classId: $request->filled('class_id') ? $request->integer('class_id') : null,
            format: (string) $request->query('format', 'xlsx')
        );
    }

    public function applyDiscount(Request $request, StudentBill $studentBill, FinanceService $financeService): RedirectResponse
    {
        Gate::authorize('update', $studentBill);

        $validated = $request->validate([
            'discount_amount' => ['required', 'numeric', 'min:0'],
            'discount_note' => ['nullable', 'string', 'max:180'],
        ], [
            'discount_amount.required' => 'Nominal potongan atau beasiswa wajib diisi.',
        ]);

        try {
            $financeService->applyDiscount(
                bill: $studentBill,
                discountAmount: (float) $validated['discount_amount'],
                discountNote: $validated['discount_note'] ?? null
            );
        } catch (DomainException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('school.finance.bills.show', $studentBill)
            ->with('success', 'Potongan/beasiswa pada tagihan berhasil diperbarui.');
    }

    public function report(Request $request, FinanceService $financeService): View
    {
        Gate::authorize('viewAny', StudentBill::class);

        $school = $request->user()->school->load('plan');
        $dateFrom = (string) $request->input('date_from', now()->startOfMonth()->toDateString());
        $dateTo = (string) $request->input('date_to', now()->toDateString());

        $report = $financeService->cashVsBankReport($school, $dateFrom, $dateTo);

        return view('school.finance.report', compact('school', 'dateFrom', 'dateTo', 'report'));
    }

    public function exportReport(Request $request, FinanceService $financeService): BinaryFileResponse
    {
        Gate::authorize('viewAny', StudentBill::class);

        $school = $request->user()->school;
        $dateFrom = (string) $request->input('date_from', now()->startOfMonth()->toDateString());
        $dateTo = (string) $request->input('date_to', now()->toDateString());
        $format = (string) $request->query('format', 'xlsx');

        return $financeService->exportFinanceReport($school, $dateFrom, $dateTo, $format);
    }
}
