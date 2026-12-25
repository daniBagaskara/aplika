<?php

namespace App\Models;

use App\Enums\BillingCycle;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plan extends Model
{
    use HasFactory;

    public const CODE_BASIC = 'basic';
    public const CODE_PRO = 'pro';
    public const CODE_PREMIUM = 'premium';

    protected $fillable = [
        'code',
        'name',
        'description',
        'max_students',
        'max_users',
        'max_student_accounts',
        'features_json',
        'monthly_price',
        'semester_price',
        'annual_price',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'max_students' => 'integer',
            'max_users' => 'integer',
            'max_student_accounts' => 'integer',
            'features_json' => 'array',
            'monthly_price' => 'decimal:2',
            'semester_price' => 'decimal:2',
            'annual_price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function allowsStudentPortal(): bool
    {
        if (! $this->hasFeature('student_portal')) {
            return false;
        }

        return $this->max_student_accounts === null || $this->max_student_accounts > 0;
    }

    public function schools(): HasMany
    {
        return $this->hasMany(School::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function hasFeature(string $featureKey): bool
    {
        $features = $this->features_json ?? [];

        if (array_is_list($features)) {
            return in_array($featureKey, $features, true);
        }

        return (bool) ($features[$featureKey] ?? false);
    }

    /**
     * @return array<int, string>
     */
    public function enabledFeatures(): array
    {
        $features = $this->features_json ?? [];

        if (array_is_list($features)) {
            return array_values($features);
        }

        return array_keys(array_filter($features, fn ($enabled) => (bool) $enabled));
    }

    public function priceForCycle(BillingCycle $cycle): float
    {
        return match ($cycle) {
            BillingCycle::Monthly => (float) $this->monthly_price,
            BillingCycle::Semester => (float) $this->semester_price,
            BillingCycle::Annual => (float) $this->annual_price,
        };
    }
}
