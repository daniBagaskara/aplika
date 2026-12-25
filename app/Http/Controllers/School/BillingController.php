<?php

namespace App\Http\Controllers\School;

use App\Enums\InvoiceStatus;
use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Services\DocumentSecurityService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class BillingController extends Controller
{
    public function index(Request $request): View
    {
        $school = $request->user()->school->load('plan');

        $invoices = Invoice::withoutSchoolScope()
            ->with('plan')
            ->where('school_id', $school->id)
            ->latest('id')
            ->paginate(15);

        return view('school.billing.index', compact('school', 'invoices'));
    }

    public function pdf(Request $request, Invoice $invoice, DocumentSecurityService $security): Response
    {
        $school = $request->user()->school;

        if ((int) $invoice->school_id !== (int) $school->id) {
            abort(404);
        }

        $invoice->load(['school', 'plan']);
        $isPaid = $invoice->status === InvoiceStatus::Paid;
        $label = $isPaid ? "APLIKA • LUNAS • {$invoice->invoice_number}" : "APLIKA • {$invoice->invoice_number}";
        $accent = $isPaid ? '#0D9488' : ($invoice->status === InvoiceStatus::Cancelled ? '#64748B' : '#D97706');

        $pdf = Pdf::loadView('super-admin.invoices.pdf', [
            'invoice' => $invoice,
            'security' => $security->pdfSecurityMeta(
                DocumentSecurityService::TYPE_SUBSCRIPTION_INVOICE,
                $invoice->id,
                $invoice->invoice_number,
                $label,
                $accent
            ),
        ])->setPaper('a4', 'portrait');

        $safeNumber = preg_replace('/[^A-Za-z0-9\-_]+/', '-', $invoice->invoice_number);

        return $pdf->stream("invoice-{$safeNumber}.pdf");
    }
}
