<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Subject extends Model
{
    use BelongsToSchool, HasFactory;

    public const CATEGORY_CORE = 'wajib';
    public const CATEGORY_LOCAL = 'muatan_lokal';
    public const CATEGORY_ELECTIVE = 'peminatan';
    public const CATEGORY_EXTRACURRICULAR = 'ekskul';

    protected $fillable = [
        'school_id',
        'unit_id',
        'code',
        'name',
        'category',
        'kkm',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'kkm' => 'decimal:2',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(SchoolUnit::class, 'unit_id');
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(ClassSchedule::class);
    }

    public function grades(): HasMany
    {
        return $this->hasMany(StudentGrade::class);
    }

    /**
     * @return array<string, string>
     */
    public static function categoryOptions(): array
    {
        return [
            self::CATEGORY_CORE => 'Wajib',
            self::CATEGORY_LOCAL => 'Muatan Lokal',
            self::CATEGORY_ELECTIVE => 'Peminatan',
            self::CATEGORY_EXTRACURRICULAR => 'Ekstrakurikuler',
        ];
    }

    public function categoryLabel(): string
    {
        return self::categoryOptions()[$this->category] ?? ucfirst($this->category);
    }
}
