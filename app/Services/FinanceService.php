<?php

namespace App\Services;

use App\Models\AcademicClass;
use App\Models\FeeType;
use App\Models\Payment;
use App\Models\School;
use App\Models\Student;
use App\Models\StudentBill;
use DomainException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\CSV\Writer as CsvWriter;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class FinanceService
{
    private const MONTH_NAMES = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    /**
     * @return array{created:int, skipped:int}
     */
    public function generateBills(
        School $school,
        FeeType $feeType,
        int $periodMonth,
        int $periodYear,
        ?int $classId = null,
        ?int $studentId = null,
        ?float $customAmount = null,
        ?string $dueDate = null
    ): array {
        if ((int) $feeType->school_id !== (int) $school->id) {
            throw new DomainException('Jenis tagihan tidak valid untuk sekolah ini.');
        }

        if ($classId !== null) {
            $validClass = AcademicClass::withoutSchoolScope()
                ->where('school_id', $school->id)
                ->where('id', $classId)
                ->exists();
            if (! $validClass) {
                throw new DomainException('Rombel tidak valid untuk sekolah ini.');
            }
        }

        $studentsQuery = Student::withoutSchoolScope()
            ->where('school_id', $school->id)
            ->where('status', 'active');

        if ($studentId !== null) {
            $studentsQuery->where('id', $studentId);
        } elseif ($classId !== null) {
            $studentsQuery->where('class_id', $classId);
        }

        $students = $studentsQuery->orderBy('id')->get();
        if ($students->isEmpty()) {
            throw new DomainException('Tidak ada siswa aktif yang cocok dengan target tagihan.');
        }

        $amount = $customAmount !== null ? $customAmount : (float) $feeType->default_amount;
        $periodLabel = (self::MONTH_NAMES[$periodMonth] ?? (string) $periodMonth).' '.$periodYear;
        $resolvedDueDate = $dueDate ?: Carbon::create($periodYear, $periodMonth, 1)->endOfMonth()->toDateString();

        $existingStudentIds = StudentBill::withoutSchoolScope()
            ->where('school_id', $school->id)
            ->where('fee_type_id', $feeType->id)
            ->where('period_year', $periodYear)
            ->where('period_month', $periodMonth)
            ->pluck('student_id')
            ->all();
        $existingLookup = array_flip($existingStudentIds);

        $prefix = 'TAG-'.sprintf('%04d%02d', $periodYear, $periodMonth).'-';
        $seq = StudentBill::withoutSchoolScope()->where('school_id', $school->id)->count() + 1;

        $created = 0;
        $skipped = 0;

        DB::transaction(function () use (
            $school,
            $feeType,
            $students,
            $existingLookup,
            $periodMonth,
            $periodYear,
            $periodLabel,
            $resolvedDueDate,
            $amount,
            $prefix,
            &$seq,
            &$created,
            &$skipped
        ): void {
            foreach ($students as $student) {
                if (isset($existingLookup[$student->id])) {
                    $skipped++;
                    continue;
                }

                do {
                    $billNumber = $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
                    $exists = StudentBill::withoutSchoolScope()
                        ->where('school_id', $school->id)
                        ->where('bill_number', $billNumber)
                        ->exists();
                    $seq++;
                } while ($exists);

                StudentBill::withoutSchoolScope()->create([
                    'school_id' => $school->id,
                    'student_id' => $student->id,
                    'fee_type_id' => $feeType->id,
                    'bill_number' => $billNumber,
                    'period_month' => $periodMonth,
                    'period_year' => $periodYear,
                    'period_label' => $periodLabel,
                    'due_date' => $resolvedDueDate,
                    'amount' => $amount,
                    'discount_amount' => 0,
                    'paid_amount' => 0,
                    'status' => StudentBill::STATUS_UNPAID,
                ]);

                $created++;
            }
        });

        return ['created' => $created, 'skipped' => $skipped];
    }

    public function recordPayment(
        StudentBill $bill,
        float $amount,
        string $paymentDate,
        string $paymentMethod,
        ?int $receivedBy = null,
        ?string $notes = null
    ): Payment {
        if ($amount <= 0) {
            throw new DomainException('Nominal pembayaran harus lebih dari Rp 0.');
        }

        return DB::transaction(function () use ($bill, $amount, $paymentDate, $paymentMethod, $receivedBy, $notes): Payment {
            /** @var StudentBill $lockedBill */
            $lockedBill = StudentBill::withoutSchoolScope()->lockForUpdate()->findOrFail($bill->id);

            $remaining = $lockedBill->remainingAmount();
            if ($remaining <= 0) {
                throw new DomainException('Tagihan ini sudah lunas.');
            }

            if ($amount > $remaining + 0.01) {
                throw new DomainException('Nominal pembayaran melebihi sisa tagihan sebesar Rp '.number_format($remaining, 0, ',', '.').'.');
            }

            $prefix = 'KWT-'.Carbon::parse($paymentDate)->format('Ym').'-';
            $seq = Payment::withoutSchoolScope()->where('school_id', $lockedBill->school_id)->count() + 1;

            do {
                $receiptNumber = $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
                $exists = Payment::withoutSchoolScope()
                    ->where('school_id', $lockedBill->school_id)
                    ->where('receipt_number', $receiptNumber)
                    ->exists();
                $seq++;
            } while ($exists);

            $payment = Payment::withoutSchoolScope()->create([
                'school_id' => $lockedBill->school_id,
                'student_bill_id' => $lockedBill->id,
                'receipt_number' => $receiptNumber,
                'payment_date' => $paymentDate,
                'amount' => $amount,
                'payment_method' => $paymentMethod,
                'received_by' => $receivedBy,
                'notes' => $notes,
            ]);

            $newPaid = round((float) $lockedBill->paid_amount + $amount, 2);
            $net = $lockedBill->netAmount();
            $newStatus = $newPaid >= ($net - 0.01)
                ? StudentBill::STATUS_PAID
                : StudentBill::STATUS_PARTIAL;

            $lockedBill->update([
                'paid_amount' => $newPaid,
                'status' => $newStatus,
            ]);

            return $payment;
        });
    }

    /**
     * @return array{labels:array<int, string>, totals:array<int, float>}
     */
    public function monthlyIncomeTrend(School $school, int $months = 6): array
    {
        $labels = [];
        $totals = [];

        for ($i = $months - 1; $i >= 0; $i--) {
            $cursor = now()->startOfMonth()->subMonths($i);
            $monthName = self::MONTH_NAMES[$cursor->month] ?? $cursor->format('M');
            $labels[] = substr($monthName, 0, 3).' '.$cursor->format('Y');

            $sum = (float) Payment::withoutSchoolScope()
                ->where('school_id', $school->id)
                ->whereYear('payment_date', $cursor->year)
                ->whereMonth('payment_date', $cursor->month)
                ->sum('amount');

            $totals[] = $sum;
        }

        return ['labels' => $labels, 'totals' => $totals];
    }

    public function exportArrears(
        School $school,
        ?int $periodYear = null,
        ?int $periodMonth = null,
        ?int $classId = null,
        string $format = 'xlsx'
    ): BinaryFileResponse {
        $format = strtolower($format) === 'csv' ? 'csv' : 'xlsx';
        $filename = 'laporan-tunggakan-'.$school->npsn_or_code.'-'.now()->format('Ymd-His').'.'.$format;

        $dir = storage_path('app/temp');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $tempPath = $dir.DIRECTORY_SEPARATOR.'aplika_tunggakan_'.uniqid('', true).'.'.$format;

        $query = StudentBill::withoutSchoolScope()
            ->with(['student.academicClass', 'feeType'])
            ->where('school_id', $school->id)
            ->whereIn('status', [StudentBill::STATUS_UNPAID, StudentBill::STATUS_PARTIAL])
            ->orderBy('period_year')
            ->orderBy('period_month');

        if ($periodYear !== null) {
            $query->where('period_year', $periodYear);
        }
        if ($periodMonth !== null) {
            $query->where('period_month', $periodMonth);
        }
        if ($classId !== null) {
            $query->whereHas('student', fn ($q) => $q->where('class_id', $classId));
        }

        $bills = $query->get();

        $writer = $format === 'csv' ? new CsvWriter() : new XlsxWriter();
        $writer->openToFile($tempPath);
        $writer->addRow(Row::fromValues([
            'No. Tagihan',
            'NIS',
            'Nama Siswa',
            'Rombel',
            'Jenis Tagihan',
            'Periode',
            'Total Tagihan',
            'Sudah Dibayar',
            'Sisa Tunggakan',
            'Status',
        ]));

        foreach ($bills as $bill) {
            $writer->addRow(Row::fromValues([
                $this->safeCell($bill->bill_number),
                $this->safeCell($bill->student?->nis ?? '-'),
                $this->safeCell($bill->student?->full_name ?? '-'),
                $this->safeCell($bill->student?->academicClass?->name ?? '-'),
                $this->safeCell($bill->feeType?->name ?? '-'),
                $this->safeCell($bill->period_label),
                (float) $bill->netAmount(),
                (float) $bill->paid_amount,
                (float) $bill->remainingAmount(),
                $this->safeCell($bill->statusLabel()),
            ]));
        }

        $writer->close();

        return response()->download($tempPath, $filename)->deleteFileAfterSend(true);
    }

    public function applyDiscount(
        StudentBill $bill,
        float $discountAmount,
        ?string $discountNote = null
    ): StudentBill {
        if ($discountAmount < 0 || $discountAmount > (float) $bill->amount) {
            throw new DomainException('Nominal potongan/beasiswa tidak boleh negatif atau melebihi nominal tagihan awal.');
        }

        return DB::transaction(function () use ($bill, $discountAmount, $discountNote): StudentBill {
            /** @var StudentBill $lockedBill */
            $lockedBill = StudentBill::withoutSchoolScope()->lockForUpdate()->findOrFail($bill->id);

            $net = max(0.0, round((float) $lockedBill->amount - $discountAmount, 2));
            $paid = (float) $lockedBill->paid_amount;

            $status = $paid >= ($net - 0.01)
                ? StudentBill::STATUS_PAID
                : ($paid > 0 ? StudentBill::STATUS_PARTIAL : StudentBill::STATUS_UNPAID);

            $lockedBill->update([
                'discount_amount' => $discountAmount,
                'discount_note' => $discountNote,
                'status' => $status,
            ]);

            return $lockedBill->fresh(['student', 'feeType']);
        });
    }

    /**
     * @return array{
     *     cash_total:float,
     *     bank_total:float,
     *     transfer_total:float,
     *     qris_total:float,
     *     grand_total:float,
     *     discount_total:float,
     *     payments:\Illuminate\Database\Eloquent\Collection<int, Payment>
     * }
     */
    public function cashVsBankReport(School $school, string $dateFrom, string $dateTo): array
    {
        $payments = Payment::withoutSchoolScope()
            ->with(['bill.student.academicClass', 'bill.feeType', 'receiver'])
            ->where('school_id', $school->id)
            ->whereBetween('payment_date', [$dateFrom, $dateTo])
            ->latest('payment_date')
            ->latest('id')
            ->get();

        $cashTotal = (float) $payments->where('payment_method', Payment::METHOD_CASH)->sum('amount');
        $transferTotal = (float) $payments->where('payment_method', Payment::METHOD_TRANSFER)->sum('amount');
        $qrisTotal = (float) $payments->where('payment_method', Payment::METHOD_QRIS)->sum('amount');
        $bankTotal = $transferTotal + $qrisTotal;

        $discountTotal = (float) StudentBill::withoutSchoolScope()
            ->where('school_id', $school->id)
            ->where('discount_amount', '>', 0)
            ->sum('discount_amount');

        return [
            'cash_total' => $cashTotal,
            'bank_total' => $bankTotal,
            'transfer_total' => $transferTotal,
            'qris_total' => $qrisTotal,
            'grand_total' => $cashTotal + $bankTotal,
            'discount_total' => $discountTotal,
            'payments' => $payments,
        ];
    }

    public function exportFinanceReport(
        School $school,
        string $dateFrom,
        string $dateTo,
        string $format = 'xlsx'
    ): BinaryFileResponse {
        $format = strtolower($format) === 'csv' ? 'csv' : 'xlsx';
        $filename = 'laporan-kas-bank-'.$school->npsn_or_code.'-'.now()->format('Ymd-His').'.'.$format;

        $dir = storage_path('app/temp');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $tempPath = $dir.DIRECTORY_SEPARATOR.'aplika_kasbank_'.uniqid('', true).'.'.$format;

        $report = $this->cashVsBankReport($school, $dateFrom, $dateTo);

        $writer = $format === 'csv' ? new CsvWriter() : new XlsxWriter();
        $writer->openToFile($tempPath);
        $writer->addRow(Row::fromValues([
            'No. Kwitansi',
            'Tanggal',
            'NIS',
            'Nama Siswa',
            'Jenis Tagihan',
            'Periode',
            'Metode',
            'Kanal',
            'Nominal',
        ]));

        foreach ($report['payments'] as $payment) {
            $channel = $payment->payment_method === Payment::METHOD_CASH ? 'Kas Tunai' : 'Bank / Non-Tunai';
            $writer->addRow(Row::fromValues([
                $this->safeCell($payment->receipt_number),
                $payment->payment_date->format('Y-m-d'),
                $this->safeCell($payment->bill?->student?->nis ?? '-'),
                $this->safeCell($payment->bill?->student?->full_name ?? '-'),
                $this->safeCell($payment->bill?->feeType?->name ?? '-'),
                $this->safeCell($payment->bill?->period_label ?? '-'),
                $this->safeCell($payment->methodLabel()),
                $channel,
                (float) $payment->amount,
            ]));
        }

        $writer->close();

        return response()->download($tempPath, $filename)->deleteFileAfterSend(true);
    }

    private function safeCell(string $value): string
    {
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }
}
