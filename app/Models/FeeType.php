<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FeeType extends Model
{
    use BelongsToSchool, HasFactory;

    public const CATEGORY_MONTHLY = 'monthly';
    public const CATEGORY_ONCE = 'once';
    public const CATEGORY_ANNUAL = 'annual';

    protected $fillable = [
        'school_id',
        'name',
        'category',
        'default_amount',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'default_amount' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function bills(): HasMany
    {
        return $this->hasMany(StudentBill::class);
    }

    public function categoryLabel(): string
    {
        return match ($this->category) {
            self::CATEGORY_ANNUAL => 'Tahunan',
            self::CATEGORY_ONCE => 'Sekali Bayar',
            default => 'Bulanan',
        };
    }
}
