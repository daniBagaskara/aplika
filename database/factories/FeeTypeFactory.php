<?php

namespace Database\Factories;

use App\Models\FeeType;
use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FeeType>
 */
class FeeTypeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'name' => 'SPP Bulanan '.fake()->unique()->numerify('##'),
            'category' => FeeType::CATEGORY_MONTHLY,
            'default_amount' => 350000,
            'is_active' => true,
        ];
    }
}
