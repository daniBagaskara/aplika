<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SchoolUnit extends Model
{
    use BelongsToSchool, HasFactory;

    protected $fillable = [
        'school_id',
        'code',
        'name',
        'level',
        'head_name',
        'address',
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
        return $this->hasMany(AcademicClass::class, 'unit_id');
    }

    public function students(): HasMany
    {
        return $this->hasMany(Student::class, 'unit_id');
    }

    public function assets(): HasMany
    {
        return $this->hasMany(Asset::class, 'unit_id');
    }
}
