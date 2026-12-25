<?php

namespace Database\Factories;

use App\Enums\BillingCycle;
use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use App\Models\Plan;
use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Invoice>
 */
class InvoiceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'invoice_number' => 'INV-'.now()->format('Ym').'-'.fake()->unique()->numerify('####'),
            'school_id' => School::factory(),
            'plan_id' => Plan::factory(),
            'billing_cycle' => BillingCycle::Monthly,
            'amount' => 249000,
            'status' => InvoiceStatus::Unpaid,
            'period_start' => now()->toDateString(),
            'period_end' => now()->addMonth()->toDateString(),
            'paid_at' => null,
            'notes' => null,
        ];
    }
}
