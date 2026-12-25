<?php

namespace Database\Factories;

use App\Models\Asset;
use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Asset>
 */
class AssetFactory extends Factory
{
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'asset_code' => 'AST-'.fake()->unique()->numerify('####'),
            'name' => fake()->randomElement(['Proyektor Kelas', 'Meja Belajar', 'Kursi Siswa', 'Laptop TU', 'Papan Tulis']),
            'category' => 'Sarana Kelas',
            'location' => 'Ruang Kelas 1A',
            'condition' => Asset::CONDITION_GOOD,
            'quantity' => 1,
            'person_in_charge' => fake()->name(),
            'acquired_at' => now()->subMonths(6)->toDateString(),
            'acquisition_cost' => 1500000,
            'notes' => null,
        ];
    }
}
