<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    public static function defaultFeaturesForTier(string $tier): array
    {
        $catalog = config('aplika.features', []);
        $tierRank = ['basic' => 1, 'pro' => 2, 'premium' => 3];
        $currentRank = $tierRank[$tier] ?? 1;

        $features = [];
        foreach ($catalog as $key => $meta) {
            $minRank = $tierRank[$meta['min_plan'] ?? 'basic'] ?? 1;
            $features[$key] = $currentRank >= $minRank;
        }

        return $features;
    }

    public function run(): void
    {
        $plans = [
            [
                'code' => Plan::CODE_BASIC,
                'name' => 'Basic',
                'description' => 'Full akses seluruh layanan administrasi ERP sekolah tanpa batas data & arsip alumni.',
                'max_students' => null,
                'max_users' => null,
                'max_student_accounts' => 0,
                'features_json' => self::defaultFeaturesForTier(Plan::CODE_BASIC),
                'monthly_price' => 199000,
                'semester_price' => 1090000,
                'annual_price' => 1990000,
                'is_active' => true,
            ],
            [
                'code' => Plan::CODE_PRO,
                'name' => 'Pro',
                'description' => 'Full administrasi ERP + Portal Siswa aktif hingga 1.000 akun siswa.',
                'max_students' => null,
                'max_users' => null,
                'max_student_accounts' => 1000,
                'features_json' => self::defaultFeaturesForTier(Plan::CODE_PRO),
                'monthly_price' => 399000,
                'semester_price' => 2190000,
                'annual_price' => 3990000,
                'is_active' => true,
            ],
            [
                'code' => Plan::CODE_PREMIUM,
                'name' => 'Premium',
                'description' => 'Full administrasi ERP + Portal Siswa aktif hingga 5.000 akun siswa.',
                'max_students' => null,
                'max_users' => null,
                'max_student_accounts' => 5000,
                'features_json' => self::defaultFeaturesForTier(Plan::CODE_PREMIUM),
                'monthly_price' => 799000,
                'semester_price' => 4390000,
                'annual_price' => 7990000,
                'is_active' => true,
            ],
        ];

        foreach ($plans as $planData) {
            Plan::query()->updateOrCreate(
                ['code' => $planData['code']],
                $planData
            );
        }
    }
}
