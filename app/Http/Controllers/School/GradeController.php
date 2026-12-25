<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\AcademicClass;
use App\Models\AcademicTerm;
use App\Models\ReportTemplate;
use App\Models\Student;
use App\Models\StudentGrade;
use App\Models\Subject;
use App\Services\ReportCardService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class GradeController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', StudentGrade::class);
        $school = $request->user()->school;

        $terms = AcademicTerm::query()->orderByDesc('is_active')->orderByDesc('academic_year')->get();
        $classes = AcademicClass::query()->orderBy('level')->orderBy('name')->get();
        $subjects = Subject::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get();

        $selectedTermId = $request->integer('term_id') ?: ($school->activeTerm()?->id);
        $selectedClassId = $request->integer('class_id') ?: ($classes->first()?->id);
        $selectedSubjectId = $request->integer('subject_id') ?: ($subjects->first()?->id);

        $students = collect();
        $existingGrades = collect();

        if ($selectedClassId) {
            $students = Student::query()
                ->where('class_id', $selectedClassId)
                ->where('status', 'active')
                ->orderBy('full_name')
                ->get();
        }

        if ($selectedTermId && $selectedSubjectId && $students->isNotEmpty()) {
            $existingGrades = StudentGrade::query()
                ->where('academic_term_id', $selectedTermId)
                ->where('subject_id', $selectedSubjectId)
                ->whereIn('student_id', $students->pluck('id'))
                ->get()
                ->keyBy('student_id');
        }

        $activeTemplate = ReportTemplate::query()
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->first();

        return view('school.grades.index', compact(
            'terms',
            'classes',
            'subjects',
            'selectedTermId',
            'selectedClassId',
            'selectedSubjectId',
            'students',
            'existingGrades',
            'activeTemplate'
        ));
    }

    public function store(Request $request, ReportCardService $reportCardService): RedirectResponse
    {
        Gate::authorize('create', StudentGrade::class);
        $school = $request->user()->school;

        $validated = $request->validate([
            'academic_term_id' => ['required', Rule::exists('academic_terms', 'id')->where('school_id', $school->id)],
            'class_id' => ['required', Rule::exists('academic_classes', 'id')->where('school_id', $school->id)],
            'subject_id' => ['required', Rule::exists('subjects', 'id')->where('school_id', $school->id)],
            'grades' => ['required', 'array'],
            'grades.*.assignment_score' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'grades.*.midterm_score' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'grades.*.final_score' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'grades.*.skill_score' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'grades.*.competency_note' => ['nullable', 'string', 'max:500'],
        ]);

        $template = ReportTemplate::query()
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->first() ?? new ReportTemplate([
                'weight_assignment' => 30,
                'weight_midterm' => 30,
                'weight_final' => 40,
            ]);

        $userId = $request->user()->id;

        DB::transaction(function () use ($school, $validated, $template, $reportCardService, $userId): void {
            $validStudentIds = Student::query()
                ->where('class_id', $validated['class_id'])
                ->pluck('id')
                ->all();

            foreach ($validated['grades'] as $studentId => $row) {
                if (! in_array((int) $studentId, $validStudentIds, true)) {
                    continue;
                }

                $assignment = ($row['assignment_score'] ?? '') !== '' ? (float) $row['assignment_score'] : null;
                $midterm = ($row['midterm_score'] ?? '') !== '' ? (float) $row['midterm_score'] : null;
                $final = ($row['final_score'] ?? '') !== '' ? (float) $row['final_score'] : null;
                $skill = ($row['skill_score'] ?? '') !== '' ? (float) $row['skill_score'] : null;

                $finalNumeric = $reportCardService->computeFinalNumeric($assignment, $midterm, $final, $template);
                $predicate = $template->predicateFor($finalNumeric);

                if ($assignment === null && $midterm === null && $final === null && $skill === null && empty($row['competency_note'])) {
                    continue;
                }

                StudentGrade::query()->updateOrCreate(
                    [
                        'school_id' => $school->id,
                        'academic_term_id' => $validated['academic_term_id'],
                        'student_id' => (int) $studentId,
                        'subject_id' => $validated['subject_id'],
                    ],
                    [
                        'class_id' => $validated['class_id'],
                        'assignment_score' => $assignment,
                        'midterm_score' => $midterm,
                        'final_score' => $final,
                        'skill_score' => $skill,
                        'final_numeric' => $finalNumeric,
                        'predicate' => $predicate,
                        'competency_note' => $row['competency_note'] ?? null,
                        'updated_by' => $userId,
                    ]
                );
            }
        });

        return redirect()
            ->route('school.grades.index', [
                'term_id' => $validated['academic_term_id'],
                'class_id' => $validated['class_id'],
                'subject_id' => $validated['subject_id'],
            ])
            ->with('success', 'Nilai berhasil disimpan.');
    }
}
