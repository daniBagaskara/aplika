<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamProctorAssignment extends Model
{
    use BelongsToSchool, HasFactory;

    public const ROLE_PRIMARY = 'utama';
    public const ROLE_ASSISTANT = 'pendamping';

    protected $fillable = [
        'school_id',
        'exam_event_id',
        'exam_session_id',
        'exam_room_id',
        'teacher_id',
        'exam_date',
        'role',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'exam_date' => 'date',
        ];
    }

    public function examEvent(): BelongsTo
    {
        return $this->belongsTo(ExamEvent::class);
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(ExamSession::class, 'exam_session_id');
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(ExamRoom::class, 'exam_room_id');
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    public function roleLabel(): string
    {
        return $this->role === self::ROLE_ASSISTANT ? 'Pendamping' : 'Pengawas Utama';
    }
}
