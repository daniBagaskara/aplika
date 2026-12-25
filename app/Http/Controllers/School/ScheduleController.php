<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\AcademicClass;
use App\Models\AcademicTerm;
use App\Models\ClassSchedule;
use App\Models\Subject;
use App\Models\Teacher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ScheduleController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', ClassSchedule::class);
        $school = $request->user()->school;

        $terms = AcademicTerm::query()->orderByDesc('is_active')->orderByDesc('academic_year')->get();
        $selectedTermId = $request->integer('term_id') ?: ($school->activeTerm()?->id);
        $classes = AcademicClass::query()->orderBy('level')->orderBy('name')->get();
        $selectedClassId = $request->integer('class_id') ?: ($classes->first()?->id);
        $subjects = Subject::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get();
        $teachers = Teacher::query()->where('status', 'active')->orderBy('full_name')->get();
        $days = ClassSchedule::dayOptions();

        $schedules = collect();
        if ($selectedTermId && $selectedClassId) {
            $schedules = ClassSchedule::query()
                ->with(['subject', 'teacher', 'academicClass'])
                ->where('academic_term_id', $selectedTermId)
                ->where('class_id', $selectedClassId)
                ->orderBy('day_of_week')
                ->orderBy('start_time')
                ->get()
                ->groupBy('day_of_week');
        }

        return view('school.schedules.index', compact(
            'terms',
            'selectedTermId',
            'classes',
            'selectedClassId',
            'subjects',
            'teachers',
            'days',
            'schedules'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', ClassSchedule::class);
        $school = $request->user()->school;

        $validated = $request->validate([
            'academic_term_id' => ['required', Rule::exists('academic_terms', 'id')->where('school_id', $school->id)],
            'class_id' => ['required', Rule::exists('academic_classes', 'id')->where('school_id', $school->id)],
            'subject_id' => ['required', Rule::exists('subjects', 'id')->where('school_id', $school->id)],
            'teacher_id' => ['nullable', Rule::exists('teachers', 'id')->where('school_id', $school->id)],
            'day_of_week' => ['required', 'integer', 'between:1,6'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'room' => ['nullable', 'string', 'max:60'],
            'notes' => ['nullable', 'string', 'max:200'],
        ]);

        // Detect teacher time conflict
        if (! empty($validated['teacher_id'])) {
            $conflict = ClassSchedule::query()
                ->where('academic_term_id', $validated['academic_term_id'])
                ->where('teacher_id', $validated['teacher_id'])
                ->where('day_of_week', $validated['day_of_week'])
                ->where('start_time', '<', $validated['end_time'])
                ->where('end_time', '>', $validated['start_time'])
                ->exists();

            if ($conflict) {
                return back()->withInput()->withErrors([
                    'teacher_id' => 'Guru sudah memiliki jadwal di rentang jam tersebut.',
                ]);
            }
        }

        ClassSchedule::query()->create([
            ...$validated,
            'school_id' => $school->id,
        ]);

        return redirect()
            ->route('school.schedules.index', [
                'term_id' => $validated['academic_term_id'],
                'class_id' => $validated['class_id'],
            ])
            ->with('success', 'Jadwal ditambahkan.');
    }

    public function destroy(ClassSchedule $classSchedule): RedirectResponse
    {
        Gate::authorize('delete', $classSchedule);
        $termId = $classSchedule->academic_term_id;
        $classId = $classSchedule->class_id;
        $classSchedule->delete();

        return redirect()
            ->route('school.schedules.index', ['term_id' => $termId, 'class_id' => $classId])
            ->with('success', 'Jadwal dihapus.');
    }
}
