<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClassCategory extends Model
{
    use BelongsToSchool, HasFactory;

    public const GROUP_PROGRAM = 'program';
    public const GROUP_MAJOR = 'jurusan';
    public const GROUP_EXCELLENCE = 'unggulan';
    public const GROUP_COHORT = 'angkatan';

    protected $fillable = [
        'school_id',
        'name',
        'group_type',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function academicClasses(): HasMany
    {
        return $this->hasMany(AcademicClass::class, 'class_category_id');
    }

    /**
     * @return array<string, string>
     */
    public static function groupOptions(): array
    {
        return [
            self::GROUP_PROGRAM => 'Program',
            self::GROUP_MAJOR => 'Jurusan',
            self::GROUP_EXCELLENCE => 'Unggulan',
            self::GROUP_COHORT => 'Angkatan',
        ];
    }

    public function groupLabel(): string
    {
        return self::groupOptions()[$this->group_type] ?? ucfirst($this->group_type);
    }
}
