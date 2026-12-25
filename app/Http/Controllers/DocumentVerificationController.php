<?php

namespace App\Http\Controllers;

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\ReportCard;
use App\Models\StudentBill;
use App\Services\DocumentSecurityService;
use App\Support\IndonesianFormat;
use Illuminate\View\View;

class DocumentVerificationController extends Controller
{
    public function verify(string $type, int $id, string $token, DocumentSecurityService $security): View
    {
        $valid = false;
        $payload = null;

        if ($type === DocumentSecurityService::TYPE_SUBSCRIPTION_INVOICE) {
            $invoice = Invoice::withoutSchoolScope()->with(['school', 'plan'])->find($id);
            if ($invoice && $security->verifyToken($type, $invoice->id, $invoice->invoice_number, $token)) {
                $valid = true;
                $isPaid = $invoice->status === InvoiceStatus::Paid;
                $payload = [
                    'doc_type' => $isPaid ? 'Kwitansi Langganan Aplika' : 'Invoice Langganan Aplika',
                    'doc_number' => $invoice->invoice_number,
                    'status_label' => $invoice->status->label(),
                    'status_class' => $invoice->status->badgeClass(),
                    'issuer' => 'Aplika Portal Sekolah',
                    'recipient' => $invoice->school?->name ?? '-',
                    'amount' => 'Rp '.number_format((float) $invoice->amount, 0, ',', '.'),
                    'detail' => 'Paket '.($invoice->plan?->name ?? '-').' · '.$invoice->billing_cycle->label(),
                    'date_label' => $invoice->paid_at ? 'Tanggal Lunas' : 'Tanggal Terbit',
                    'date_value' => IndonesianFormat::dateTime($invoice->paid_at ?? $invoice->created_at),
                    'code' => strtoupper($token),
                ];
            }
        } elseif ($type === DocumentSecurityService::TYPE_SPP_INVOICE) {
            $bill = StudentBill::withoutSchoolScope()->with(['school', 'student', 'feeType'])->find($id);
            if ($bill && $security->verifyToken($type, $bill->id, $bill->bill_number, $token)) {
                $valid = true;
                $payload = [
                    'doc_type' => 'Invoice Tagihan Sekolah',
                    'doc_number' => $bill->bill_number,
                    'status_label' => $bill->statusLabel(),
                    'status_class' => $bill->statusBadgeClass(),
                    'issuer' => $bill->school?->name ?? '-',
                    'recipient' => $security->maskName($bill->student?->full_name).' (NIS …'.substr((string) ($bill->student?->nis ?? ''), -4).')',
                    'amount' => 'Rp '.number_format($bill->netAmount(), 0, ',', '.').' (Sisa: Rp '.number_format($bill->remainingAmount(), 0, ',', '.').')',
                    'detail' => ($bill->feeType?->name ?? '-').' · Periode '.$bill->period_label,
                    'date_label' => 'Jatuh Tempo',
                    'date_value' => $bill->due_date ? IndonesianFormat::date($bill->due_date) : '-',
                    'code' => strtoupper($token),
                ];
            }
        } elseif ($type === DocumentSecurityService::TYPE_SPP_RECEIPT) {
            $payment = Payment::withoutSchoolScope()->with(['school', 'bill.student', 'bill.feeType'])->find($id);
            if ($payment && $security->verifyToken($type, $payment->id, $payment->receipt_number, $token)) {
                $valid = true;
                $payload = [
                    'doc_type' => 'Kwitansi Pembayaran Sekolah',
                    'doc_number' => $payment->receipt_number,
                    'status_label' => $payment->bill?->statusLabel() ?? 'Tercatat',
                    'status_class' => $payment->bill?->statusBadgeClass() ?? 'status-active',
                    'issuer' => $payment->school?->name ?? '-',
                    'recipient' => $security->maskName($payment->bill?->student?->full_name).' (NIS …'.substr((string) ($payment->bill?->student?->nis ?? ''), -4).')',
                    'amount' => 'Rp '.number_format((float) $payment->amount, 0, ',', '.'),
                    'detail' => ($payment->bill?->feeType?->name ?? '-').' · '.$payment->methodLabel(),
                    'date_label' => 'Tanggal Pembayaran',
                    'date_value' => IndonesianFormat::date($payment->payment_date),
                    'code' => strtoupper($token),
                ];
            }
        } elseif ($type === DocumentSecurityService::TYPE_REPORT_CARD) {
            $report = ReportCard::withoutSchoolScope()->with(['school', 'student', 'academicTerm', 'academicClass'])->find($id);
            $docNumber = $report ? 'RPT-'.$report->id.'-'.$report->academic_term_id : '';
            if ($report && $security->verifyToken($type, $report->id, $docNumber, $token)) {
                $valid = true;
                $payload = [
                    'doc_type' => 'Laporan Hasil Belajar (Rapor)',
                    'doc_number' => $docNumber,
                    'status_label' => $report->isPublished() ? 'Resmi (Terbit)' : 'Draft',
                    'status_class' => $report->isPublished() ? 'status-active' : 'status-warning',
                    'issuer' => $report->school?->name ?? '-',
                    'recipient' => $security->maskName($report->student?->full_name).' (NIS …'.substr((string) ($report->student?->nis ?? ''), -4).')',
                    'amount' => $report->average_score !== null ? 'Rata-rata '.number_format((float) $report->average_score, 1) : '-',
                    'detail' => ($report->academicTerm?->label ?? '-').' · Kelas '.($report->academicClass?->name ?? '-'),
                    'date_label' => 'Tanggal Terbit',
                    'date_value' => $report->published_at ? IndonesianFormat::date($report->published_at) : '-',
                    'code' => strtoupper($token),
                ];
            }
        }

        return view('public.documents.verify', compact('valid', 'payload', 'token'));
    }
}
