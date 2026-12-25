<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Asset extends Model
{
    use BelongsToSchool, HasFactory;

    public const CONDITION_GOOD = 'good';
    public const CONDITION_MINOR_DAMAGE = 'minor_damage';
    public const CONDITION_MAJOR_DAMAGE = 'major_damage';

    protected $fillable = [
        'school_id',
        'unit_id',
        'asset_code',
        'name',
        'category',
        'location',
        'condition',
        'quantity',
        'person_in_charge',
        'acquired_at',
        'acquisition_cost',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'acquired_at' => 'date',
            'acquisition_cost' => 'decimal:2',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function conditionOptions(): array
    {
        return [
            self::CONDITION_GOOD => 'Baik',
            self::CONDITION_MINOR_DAMAGE => 'Rusak Ringan',
            self::CONDITION_MAJOR_DAMAGE => 'Rusak Berat',
        ];
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(SchoolUnit::class, 'unit_id');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(AssetLog::class)->latest('log_date')->latest('id');
    }

    public function conditionLabel(): string
    {
        return self::conditionOptions()[$this->condition] ?? ucfirst($this->condition);
    }

    public function conditionBadgeClass(): string
    {
        return match ($this->condition) {
            self::CONDITION_GOOD => 'status-active',
            self::CONDITION_MINOR_DAMAGE => 'status-warning',
            default => 'status-danger',
        };
    }
}
