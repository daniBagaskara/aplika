<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Enums\BillingCycle;
use App\Enums\InvoiceStatus;
use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Plan;
use App\Models\School;
use App\Services\DocumentSecurityService;
use App\Services\SubscriptionService;
use Barryvdh\DomPDF\Facade\Pdf;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function index(Request $request): View
    {
        $query = Invoice::withoutSchoolScope()
            ->with(['school', 'plan']);

        if ($request->filled('status')) {
            $query->where('status', (string) $request->input('status'));
        }

        if ($request->filled('school_id')) {
            $query->where('school_id', (int) $request->input('school_id'));
        }

        $invoices = $query->latest()->paginate(15)->withQueryString();
        $schools = School::query()->orderBy('name')->get(['id', 'name']);

        return view('super-admin.invoices.index', compact('invoices', 'schools'));
    }

    public function create(Request $request): View
    {
        $schools = School::query()->with('plan')->orderBy('name')->get();
        $plans = Plan::query()->where('is_active', true)->orderBy('monthly_price')->get();
        $selectedSchoolId = $request->integer('school_id') ?: null;

        return view('super-admin.invoices.create', compact('schools', 'plans', 'selectedSchoolId'));
    }

    public function store(Request $request, SubscriptionService $subscriptionService): RedirectResponse
    {
        $validated = $request->validate([
            'school_id' => ['required', 'exists:schools,id'],
            'plan_id' => ['required', 'exists:plans,id'],
            'billing_cycle' => ['required', Rule::enum(BillingCycle::class)],
            'amount' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'mark_paid_now' => ['nullable', 'boolean'],
        ]);

        $school = School::query()->findOrFail($validated['school_id']);
        $plan = Plan::query()->findOrFail($validated['plan_id']);
        $cycle = BillingCycle::from($validated['billing_cycle']);
        $customAmount = (isset($validated['amount']) && $validated['amount'] !== '')
            ? (float) $validated['amount']
            : null;

        $invoice = $subscriptionService->createInvoice(
            school: $school,
            plan: $plan,
            billingCycle: $cycle,
            customAmount: $customAmount,
            notes: $validated['notes'] ?? null
        );

        if ($request->boolean('mark_paid_now')) {
            $subscriptionService->markInvoiceAsPaid($invoice);

            return redirect()
                ->route('super-admin.invoices.index')
                ->with('success', "Invoice {$invoice->invoice_number} berhasil dibuat, ditandai lunas, dan masa aktif {$school->name} otomatis diperpanjang.");
        }

        return redirect()
            ->route('super-admin.invoices.index')
            ->with('success', "Invoice {$invoice->invoice_number} untuk {$school->name} berhasil dibuat.");
    }

    public function markPaid(Invoice $invoice, SubscriptionService $subscriptionService): RedirectResponse
    {
        try {
            $updated = $subscriptionService->markInvoiceAsPaid($invoice);
        } catch (DomainException $e) {
            return redirect()
                ->back()
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->back()
            ->with('success', "Invoice {$updated->invoice_number} berhasil ditandai LUNAS. Masa berlaku {$updated->school->name} diperpanjang hingga {$updated->school->subscription_ends_at?->format('d M Y')}.");
    }

    public function cancel(Invoice $invoice): RedirectResponse
    {
        if ($invoice->status === InvoiceStatus::Paid) {
            return redirect()
                ->back()
                ->with('error', 'Tagihan yang sudah lunas tidak dapat dibatalkan.');
        }

        $invoice->update([
            'status' => InvoiceStatus::Cancelled,
        ]);

        return redirect()
            ->back()
            ->with('success', "Invoice {$invoice->invoice_number} telah dibatalkan.");
    }

    public function pdf(Invoice $invoice, DocumentSecurityService $security): Response
    {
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
