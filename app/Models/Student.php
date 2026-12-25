<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Student extends Model
{
    use BelongsToSchool, HasFactory;

    protected $fillable = [
        'school_id',
        'user_id',
        'unit_id',
        'class_id',
        'cohort_year',
        'nis',
        'nisn',
        'exam_number',
        'full_name',
        'gender',
        'birth_place',
        'birth_date',
        'parent_name',
        'parent_phone',
        'address',
        'photo_path',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
        ];
    }

    public function hasPhoto(): bool
    {
        return ! empty($this->photo_path) && Storage::disk('local')->exists($this->photo_path);
    }

    public function photoUrl(): ?string
    {
        return $this->hasPhoto() ? route('school.students.photo', $this) : null;
    }

    public function portalPhotoUrl(): ?string
    {
        return $this->hasPhoto() ? route('student.profile.photo') : null;
    }

    public function photoBase64DataUri(): ?string
    {
        if (! $this->hasPhoto()) {
            return null;
        }

        $bytes = Storage::disk('local')->get($this->photo_path);
        $mime = Storage::disk('local')->mimeType($this->photo_path) ?: 'image/jpeg';

        return 'data:'.$mime.';base64,'.base64_encode($bytes);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function academicClass(): BelongsTo
    {
        return $this->belongsTo(AcademicClass::class, 'class_id');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(SchoolUnit::class, 'unit_id');
    }

    public function grades(): HasMany
    {
        return $this->hasMany(StudentGrade::class);
    }

    public function reportCards(): HasMany
    {
        return $this->hasMany(ReportCard::class);
    }

    public function examCards(): HasMany
    {
        return $this->hasMany(ExamCard::class);
    }

    public function bills(): HasMany
    {
        return $this->hasMany(StudentBill::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function bookmarkedOpportunities(): BelongsToMany
    {
        return $this->belongsToMany(Opportunity::class, 'opportunity_bookmarks', 'student_id', 'opportunity_id')
            ->withPivot('created_at');
    }

    public function hasUnpaidBills(): bool
    {
        return $this->bills()
            ->whereIn('status', [StudentBill::STATUS_UNPAID, StudentBill::STATUS_PARTIAL])
            ->exists();
    }
}
