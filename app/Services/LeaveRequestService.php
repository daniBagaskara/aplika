<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\LeaveRequest;
use App\Models\School;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class LeaveRequestService
{
    public function __construct(
        private readonly AcademicCalendarService $calendarService
    ) {
    }

    /**
     * @param  array{category:string, start_date:string, end_date:string, planned_time?:?string, reason:string}  $data
     */
    public function submitForStudent(
        School $school,
        Student $student,
        User $submitter,
        array $data,
        ?UploadedFile $attachment = null
    ): LeaveRequest {
        $attachmentPath = $attachment
            ? $attachment->store("leave-attachments/{$school->id}", 'local')
            : null;

        return LeaveRequest::withoutSchoolScope()->create([
            'school_id' => $school->id,
            'academic_term_id' => $school->activeTerm()?->id,
            'requester_type' => LeaveRequest::REQUESTER_STUDENT,
            'student_id' => $student->id,
            'teacher_id' => null,
            'class_id' => $student->class_id,
            'submitted_by' => $submitter->id,
            'category' => $data['category'],
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'],
            'planned_time' => ! empty($data['planned_time']) ? $data['planned_time'].':00' : null,
            'reason' => trim($data['reason']),
            'attachment_path' => $attachmentPath,
            'status' => LeaveRequest::STATUS_PENDING,
        ]);
    }

    /**
     * @param  array{category:string, start_date:string, end_date:string, planned_time?:?string, reason:string}  $data
     */
    public function submitForTeacher(
        School $school,
        Teacher $teacher,
        User $submitter,
        array $data,
        ?UploadedFile $attachment = null
    ): LeaveRequest {
        $attachmentPath = $attachment
            ? $attachment->store("leave-attachments/{$school->id}", 'local')
            : null;

        return LeaveRequest::withoutSchoolScope()->create([
            'school_id' => $school->id,
            'academic_term_id' => $school->activeTerm()?->id,
            'requester_type' => LeaveRequest::REQUESTER_TEACHER,
            'student_id' => null,
            'teacher_id' => $teacher->id,
            'class_id' => null,
            'submitted_by' => $submitter->id,
            'category' => $data['category'],
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'],
            'planned_time' => ! empty($data['planned_time']) ? $data['planned_time'].':00' : null,
            'reason' => trim($data['reason']),
            'attachment_path' => $attachmentPath,
            'status' => LeaveRequest::STATUS_PENDING,
        ]);
    }

    public function canReview(User $reviewer, LeaveRequest $leaveRequest): bool
    {
        if ((int) $reviewer->school_id !== (int) $leaveRequest->school_id) {
            return false;
        }

        if ($reviewer->hasRole('school_admin', 'principal')) {
            return true;
        }

        // Homeroom teacher can review student leave requests in their own class
        if ($leaveRequest->requester_type === LeaveRequest::REQUESTER_STUDENT && $reviewer->hasRole('teacher')) {
            $teacher = $reviewer->teacher;
            if ($teacher === null || $leaveRequest->class_id === null) {
                return false;
            }

            return $teacher->homeroomClasses()
                ->where('id', $leaveRequest->class_id)
                ->exists();
        }

        return false;
    }

    public function approve(LeaveRequest $leaveRequest, User $reviewer, ?string $reviewNotes = null): LeaveRequest
    {
        if (! $this->canReview($reviewer, $leaveRequest)) {
            throw new AuthorizationException('Anda tidak memiliki wewenang menyetujui pengajuan izin ini.');
        }

        return DB::transaction(function () use ($leaveRequest, $reviewer, $reviewNotes): LeaveRequest {
            $locked = LeaveRequest::withoutSchoolScope()
                ->whereKey($leaveRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $locked->isPending()) {
                throw new DomainException('Pengajuan izin ini sudah diproses sebelumnya.');
            }

            $locked->update([
                'status' => LeaveRequest::STATUS_APPROVED,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'review_notes' => $reviewNotes ? trim($reviewNotes) : null,
            ]);

            $this->syncToAttendances($locked->school, $locked, $reviewer);

            return $locked->fresh();
        });
    }

    public function reject(LeaveRequest $leaveRequest, User $reviewer, ?string $reviewNotes = null): LeaveRequest
    {
        if (! $this->canReview($reviewer, $leaveRequest)) {
            throw new AuthorizationException('Anda tidak memiliki wewenang menolak pengajuan izin ini.');
        }

        return DB::transaction(function () use ($leaveRequest, $reviewer, $reviewNotes): LeaveRequest {
            $locked = LeaveRequest::withoutSchoolScope()
                ->whereKey($leaveRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $locked->isPending()) {
                throw new DomainException('Pengajuan izin ini sudah diproses sebelumnya.');
            }

            $locked->update([
                'status' => LeaveRequest::STATUS_REJECTED,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'review_notes' => $reviewNotes ? trim($reviewNotes) : null,
            ]);

            return $locked->fresh();
        });
    }

    private function syncToAttendances(School $school, LeaveRequest $leaveRequest, User $reviewer): void
    {
        $targetType = $leaveRequest->requester_type === LeaveRequest::REQUESTER_TEACHER
            ? Attendance::TARGET_TEACHER
            : Attendance::TARGET_STUDENT;

        $effectiveDates = $this->calendarService->effectiveDatesBetween(
            $school,
            $leaveRequest->start_date,
            $leaveRequest->end_date,
            $targetType
        );

        // If user requested a single-day leave on an active/special day, fall back to start_date if effectiveDates is empty
        if ($effectiveDates === [] && $leaveRequest->start_date->isSameDay($leaveRequest->end_date)) {
            $effectiveDates = [$leaveRequest->start_date->toDateString()];
        }

        $notePrefix = $leaveRequest->categoryLabel();
        $timePart = $leaveRequest->planned_time ? ' (pukul '.substr((string) $leaveRequest->planned_time, 0, 5).')' : '';
        $compiledNote = mb_substr("{$notePrefix}{$timePart}: {$leaveRequest->reason}", 0, 250);

        foreach ($effectiveDates as $dateStr) {
            $match = [
                'school_id' => $school->id,
                'attendance_date' => $dateStr,
                'target_type' => $targetType,
                'student_id' => $leaveRequest->student_id,
                'teacher_id' => $leaveRequest->teacher_id,
            ];

            if (in_array($leaveRequest->category, [
                LeaveRequest::CATEGORY_SICK,
                LeaveRequest::CATEGORY_PERMISSION,
                LeaveRequest::CATEGORY_DUTY,
            ], true)) {
                $mappedStatus = match ($leaveRequest->category) {
                    LeaveRequest::CATEGORY_SICK => Attendance::STATUS_SICK,
                    LeaveRequest::CATEGORY_DUTY => Attendance::STATUS_DUTY,
                    default => Attendance::STATUS_PERMISSION,
                };

                Attendance::withoutSchoolScope()->updateOrCreate($match, [
                    'academic_term_id' => $leaveRequest->academic_term_id ?? $school->activeTerm()?->id,
                    'class_id' => $leaveRequest->class_id,
                    'status' => $mappedStatus,
                    'check_in_method' => Attendance::METHOD_LEAVE_REQUEST,
                    'notes' => $compiledNote,
                    'recorded_by' => $reviewer->id,
                ]);
            } elseif ($leaveRequest->category === LeaveRequest::CATEGORY_EARLY_LEAVE) {
                $existing = Attendance::withoutSchoolScope()->where($match)->first();
                $plannedOut = $leaveRequest->planned_time
                    ? Carbon::parse($dateStr.' '.$leaveRequest->planned_time)
                    : now();

                if ($existing !== null) {
                    $existing->update([
                        'check_out_at' => $existing->check_out_at ?? $plannedOut,
                        'check_out_method' => Attendance::METHOD_LEAVE_REQUEST,
                        'notes' => mb_substr(trim(($existing->notes ? $existing->notes.' · ' : '').$compiledNote), 0, 250),
                        'recorded_by' => $reviewer->id,
                    ]);
                } else {
                    Attendance::withoutSchoolScope()->create([
                        ...$match,
                        'academic_term_id' => $leaveRequest->academic_term_id ?? $school->activeTerm()?->id,
                        'class_id' => $leaveRequest->class_id,
                        'status' => Attendance::STATUS_PERMISSION,
                        'check_out_at' => $plannedOut,
                        'check_in_method' => Attendance::METHOD_LEAVE_REQUEST,
                        'check_out_method' => Attendance::METHOD_LEAVE_REQUEST,
                        'notes' => $compiledNote,
                        'recorded_by' => $reviewer->id,
                    ]);
                }
            } elseif ($leaveRequest->category === LeaveRequest::CATEGORY_LATE_ARRIVAL) {
                $existing = Attendance::withoutSchoolScope()->where($match)->first();
                if ($existing !== null) {
                    $existing->update([
                        'notes' => mb_substr(trim(($existing->notes ? $existing->notes.' · ' : '').$compiledNote), 0, 250),
                    ]);
                }
            }
        }
    }
}
