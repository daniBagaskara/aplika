<?php

namespace App\Services;

use App\Enums\BillingCycle;
use App\Enums\InvoiceStatus;
use App\Enums\SchoolStatus;
use App\Models\Invoice;
use App\Models\Plan;
use App\Models\School;
use DomainException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class SubscriptionService
{
    public function generateInvoiceNumber(): string
    {
        $prefix = 'INV-'.now()->format('Ym').'-';
        $latestId = (int) Invoice::withoutSchoolScope()->max('id') + 1;

        do {
            $candidate = $prefix.str_pad((string) $latestId, 4, '0', STR_PAD_LEFT);
            $exists = Invoice::withoutSchoolScope()->where('invoice_number', $candidate)->exists();
            $latestId++;
        } while ($exists);

        return $candidate;
    }

    public function createInvoice(
        School $school,
        Plan $plan,
        BillingCycle $billingCycle,
        ?float $customAmount = null,
        ?string $notes = null
    ): Invoice {
        $amount = $customAmount ?? $plan->priceForCycle($billingCycle);

        $baseStart = ($school->subscription_ends_at !== null && $school->subscription_ends_at->isFuture())
            ? $school->subscription_ends_at->copy()
            : Carbon::now();

        $periodEnd = $baseStart->copy()->addMonthsNoOverflow($billingCycle->months());

        return Invoice::withoutSchoolScope()->create([
            'invoice_number' => $this->generateInvoiceNumber(),
            'school_id' => $school->id,
            'plan_id' => $plan->id,
            'billing_cycle' => $billingCycle,
            'amount' => $amount,
            'status' => InvoiceStatus::Unpaid,
            'period_start' => $baseStart->toDateString(),
            'period_end' => $periodEnd->toDateString(),
            'notes' => $notes,
        ]);
    }

    public function markInvoiceAsPaid(Invoice $invoice): Invoice
    {
        if ($invoice->status === InvoiceStatus::Paid) {
            throw new DomainException('Tagihan ini sudah ditandai lunas sebelumnya.');
        }

        if ($invoice->status === InvoiceStatus::Cancelled) {
            throw new DomainException('Tagihan yang sudah dibatalkan tidak dapat ditandai lunas.');
        }

        return DB::transaction(function () use ($invoice): Invoice {
            /** @var School $school */
            $school = School::query()->lockForUpdate()->findOrFail($invoice->school_id);

            $baseDate = ($school->subscription_ends_at !== null && $school->subscription_ends_at->isFuture())
                ? $school->subscription_ends_at->copy()
                : Carbon::now();

            $months = $invoice->billing_cycle->months();
            $newSubscriptionEnd = $baseDate->copy()->addMonthsNoOverflow($months)->endOfDay();

            $invoice->update([
                'status' => InvoiceStatus::Paid,
                'paid_at' => Carbon::now(),
                'period_start' => $baseDate->toDateString(),
                'period_end' => $newSubscriptionEnd->toDateString(),
            ]);

            $school->update([
                'plan_id' => $invoice->plan_id,
                'status' => SchoolStatus::Active,
                'subscription_ends_at' => $newSubscriptionEnd,
            ]);

            return $invoice->fresh(['school', 'plan']);
        });
    }
}
