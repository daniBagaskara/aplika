<?php

namespace Database\Factories;

use App\Models\Payment;
use App\Models\School;
use App\Models\StudentBill;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'student_bill_id' => StudentBill::factory(),
            'receipt_number' => 'KWT-'.now()->format('Ym').'-'.fake()->unique()->numerify('#####'),
            'payment_date' => now()->toDateString(),
            'amount' => 350000,
            'payment_method' => Payment::METHOD_CASH,
            'received_by' => null,
            'notes' => null,
        ];
    }
}
