<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Storage;

/**
 * Notice: Opportunity does NOT use BelongsToSchool global scope
 * because records can be either school-specific (school_id = X)
 * OR global from Super Admin (is_global = true, school_id = null).
 */
class Opportunity extends Model
{
    use HasFactory;

    public const TYPE_COMPETITION = 'competition';
    public const TYPE_SCHOLARSHIP = 'scholarship';

    public const STATUS_DRAFT = 'draft';
    public const STATUS_PUBLISHED = 'published';
    public const STATUS_CLOSED = 'closed';

    protected $fillable = [
        'school_id',
        'is_global',
        'type',
        'title',
        'organizer',
        'level',
        'target_levels',
        'deadline_date',
        'registration_url',
        'poster_path',
        'summary',
        'status',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'is_global' => 'boolean',
            'deadline_date' => 'date',
        ];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function bookmarkedByStudents(): BelongsToMany
    {
        return $this->belongsToMany(Student::class, 'opportunity_bookmarks', 'opportunity_id', 'student_id')
            ->withPivot('created_at');
    }

    public function scopeVisibleToSchool(Builder $query, int $schoolId): Builder
    {
        return $query->where(function (Builder $q) use ($schoolId): void {
            $q->where('school_id', $schoolId)
                ->orWhere('is_global', true);
        });
    }

    public function posterUrl(): ?string
    {
        if (empty($this->poster_path) || ! Storage::disk('public')->exists($this->poster_path)) {
            return null;
        }

        return route('opportunity.poster', $this);
    }

    public function typeLabel(): string
    {
        return $this->type === self::TYPE_SCHOLARSHIP ? 'Beasiswa' : 'Lomba';
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_PUBLISHED => 'Aktif',
            self::STATUS_CLOSED => 'Ditutup',
            default => 'Draft',
        };
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            self::STATUS_PUBLISHED => 'status-active',
            self::STATUS_CLOSED => 'status-neutral',
            default => 'status-warning',
        };
    }
}
