<?php

namespace Database\Factories;

use App\Models\Asset;
use App\Models\AssetLog;
use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AssetLog>
 */
class AssetLogFactory extends Factory
{
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'asset_id' => Asset::factory(),
            'log_type' => AssetLog::TYPE_MAINTENANCE,
            'log_date' => now()->toDateString(),
            'from_location' => 'Ruang Kelas 1A',
            'to_location' => null,
            'cost' => 150000,
            'performed_by' => fake()->name(),
            'notes' => 'Perawatan rutin berkala.',
        ];
    }
}
