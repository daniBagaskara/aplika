<?php

namespace Database\Factories;

use App\Models\FeeType;
use App\Models\School;
use App\Models\Student;
use App\Models\StudentBill;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StudentBill>
 */
class StudentBillFactory extends Factory
{
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'student_id' => Student::factory(),
            'fee_type_id' => FeeType::factory(),
            'bill_number' => 'TAG-'.now()->format('Ym').'-'.fake()->unique()->numerify('#####'),
            'period_month' => (int) now()->month,
            'period_year' => (int) now()->year,
            'period_label' => now()->translatedFormat('F Y'),
            'due_date' => now()->endOfMonth()->toDateString(),
            'amount' => 350000,
            'discount_amount' => 0,
            'paid_amount' => 0,
            'status' => StudentBill::STATUS_UNPAID,
            'notes' => null,
        ];
    }
}
