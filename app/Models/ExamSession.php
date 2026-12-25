<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExamSession extends Model
{
    use BelongsToSchool, HasFactory;

    protected $fillable = [
        'school_id',
        'exam_event_id',
        'name',
        'start_time',
        'end_time',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    public function examEvent(): BelongsTo
    {
        return $this->belongsTo(ExamEvent::class);
    }

    public function cards(): HasMany
    {
        return $this->hasMany(ExamCard::class);
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(ExamSchedule::class);
    }

    public function proctorAssignments(): HasMany
    {
        return $this->hasMany(ExamProctorAssignment::class);
    }

    public function timeRangeLabel(): string
    {
        return "{$this->start_time} – {$this->end_time}";
    }

    public function displayLabel(): string
    {
        return "{$this->name} ({$this->timeRangeLabel()})";
    }
}
