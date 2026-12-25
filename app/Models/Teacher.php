<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Teacher extends Model
{
    use BelongsToSchool, HasFactory;

    protected $fillable = [
        'school_id',
        'user_id',
        'nip_or_nuptk',
        'full_name',
        'phone',
        'position',
        'photo_path',
        'status',
    ];

    public function hasPhoto(): bool
    {
        return ! empty($this->photo_path) && Storage::disk('local')->exists($this->photo_path);
    }

    public function photoUrl(): ?string
    {
        return $this->hasPhoto() ? route('school.teachers.photo', $this) : null;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function homeroomClasses(): HasMany
    {
        return $this->hasMany(AcademicClass::class, 'homeroom_teacher_id');
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(ClassSchedule::class, 'teacher_id');
    }
}
