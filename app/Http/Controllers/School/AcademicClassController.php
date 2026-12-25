<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\AcademicClass;
use App\Models\ClassCategory;
use App\Models\SchoolUnit;
use App\Models\Teacher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AcademicClassController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', AcademicClass::class);

        $school = $request->user()->school->load('plan');
        $cohortYear = $request->string('cohort_year')->trim()->toString() ?: null;
        $categoryId = $request->integer('class_category_id') ?: null;

        $query = AcademicClass::query()
            ->with(['unit', 'classCategory', 'homeroomTeacher'])
            ->withCount(['students as active_students_count' => fn ($q) => $q->where('status', 'active')])
            ->orderByDesc('academic_year')
            ->orderByDesc('cohort_year')
            ->orderBy('level')
            ->orderBy('name');

        if ($cohortYear) {
            $query->where('cohort_year', $cohortYear);
        }
        if ($categoryId) {
            $query->where('class_category_id', $categoryId);
        }

        $classes = $query->get();
        $cohorts = AcademicClass::query()->whereNotNull('cohort_year')->distinct()->orderByDesc('cohort_year')->pluck('cohort_year');
        $categories = ClassCategory::query()->orderBy('name')->get();

        return view('school.classes.index', compact('school', 'classes', 'cohorts', 'categories', 'cohortYear', 'categoryId'));
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', AcademicClass::class);
        $school = $request->user()->school->load('plan');
        $units = SchoolUnit::query()->orderBy('name')->get();
        $categories = ClassCategory::query()->where('is_active', true)->orderBy('name')->get();
        $teachers = Teacher::query()->where('status', 'active')->orderBy('full_name')->get();

        return view('school.classes.create', compact('school', 'units', 'categories', 'teachers'));
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', AcademicClass::class);
        $school = $request->user()->school->load('plan');

        $validated = $request->validate([
            'unit_id' => ['nullable', Rule::exists('school_units', 'id')->where('school_id', $school->id)],
            'class_category_id' => ['nullable', Rule::exists('class_categories', 'id')->where('school_id', $school->id)],
            'homeroom_teacher_id' => ['nullable', Rule::exists('teachers', 'id')->where('school_id', $school->id)],
            'name' => [
                'required',
                'string',
                'max:80',
                Rule::unique('academic_classes', 'name')
                    ->where('school_id', $school->id)
                    ->where('academic_year', (string) $request->input('academic_year')),
            ],
            'level' => ['required', 'string', 'max:40'],
            'cohort_year' => ['nullable', 'string', 'max:10'],
            'category' => ['nullable', 'string', 'max:80'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:500'],
            'academic_year' => ['required', 'string', 'max:20'],
        ], [
            'name.unique' => 'Nama rombel pada tahun ajaran tersebut sudah ada.',
        ]);

        if (! empty($validated['class_category_id']) && empty($validated['category'])) {
            $validated['category'] = ClassCategory::query()->find($validated['class_category_id'])?->name;
        }

        AcademicClass::query()->create([
            ...$validated,
            'school_id' => $school->id,
        ]);

        return redirect()
            ->route('school.classes.index')
            ->with('success', "Rombel {$validated['name']} ditambahkan.");
    }

    public function edit(Request $request, AcademicClass $academicClass): View
    {
        Gate::authorize('update', $academicClass);
        $school = $request->user()->school->load('plan');
        $units = SchoolUnit::query()->orderBy('name')->get();
        $categories = ClassCategory::query()->where('is_active', true)->orderBy('name')->get();
        $teachers = Teacher::query()->where('status', 'active')->orderBy('full_name')->get();

        return view('school.classes.edit', [
            'class' => $academicClass,
            'school' => $school,
            'units' => $units,
            'categories' => $categories,
            'teachers' => $teachers,
        ]);
    }

    public function update(Request $request, AcademicClass $academicClass): RedirectResponse
    {
        Gate::authorize('update', $academicClass);
        $school = $request->user()->school->load('plan');

        $validated = $request->validate([
            'unit_id' => ['nullable', Rule::exists('school_units', 'id')->where('school_id', $school->id)],
            'class_category_id' => ['nullable', Rule::exists('class_categories', 'id')->where('school_id', $school->id)],
            'homeroom_teacher_id' => ['nullable', Rule::exists('teachers', 'id')->where('school_id', $school->id)],
            'name' => [
                'required',
                'string',
                'max:80',
                Rule::unique('academic_classes', 'name')
                    ->where('school_id', $school->id)
                    ->where('academic_year', (string) $request->input('academic_year'))
                    ->ignore($academicClass->id),
            ],
            'level' => ['required', 'string', 'max:40'],
            'cohort_year' => ['nullable', 'string', 'max:10'],
            'category' => ['nullable', 'string', 'max:80'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:500'],
            'academic_year' => ['required', 'string', 'max:20'],
        ], [
            'name.unique' => 'Nama rombel pada tahun ajaran tersebut sudah ada.',
        ]);

        if (! empty($validated['class_category_id'])) {
            $validated['category'] = ClassCategory::query()->find($validated['class_category_id'])?->name ?? ($validated['category'] ?? null);
        }

        $academicClass->update($validated);

        return redirect()
            ->route('school.classes.index')
            ->with('success', "Rombel {$academicClass->name} diperbarui.");
    }

    public function destroy(AcademicClass $academicClass): RedirectResponse
    {
        Gate::authorize('delete', $academicClass);

        $name = $academicClass->name;
        $academicClass->delete();

        return redirect()
            ->route('school.classes.index')
            ->with('success', "Rombel {$name} dihapus.");
    }
}
