<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\SchoolUnit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SchoolUnitController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', SchoolUnit::class);

        $school = $request->user()->school->load('plan');
        $units = SchoolUnit::query()
            ->withCount([
                'academicClasses',
                'students as active_students_count' => fn ($q) => $q->where('status', 'active'),
                'assets',
            ])
            ->orderBy('code')
            ->get();

        return view('school.units.index', compact('school', 'units'));
    }

    public function create(): View
    {
        Gate::authorize('create', SchoolUnit::class);

        return view('school.units.create');
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', SchoolUnit::class);
        $school = $request->user()->school;

        $validated = $request->validate([
            'code' => [
                'required',
                'string',
                'max:30',
                Rule::unique('school_units', 'code')->where('school_id', $school->id),
            ],
            'name' => ['required', 'string', 'max:120'],
            'level' => ['required', 'string', 'max:40'],
            'head_name' => ['nullable', 'string', 'max:150'],
            'address' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'code.unique' => 'Kode unit tersebut sudah terdaftar di lembaga ini.',
        ]);

        SchoolUnit::query()->create([
            ...$validated,
            'school_id' => $school->id,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()
            ->route('school.units.index')
            ->with('success', "Unit {$validated['name']} berhasil ditambahkan.");
    }

    public function show(SchoolUnit $schoolUnit): View
    {
        Gate::authorize('view', $schoolUnit);

        $schoolUnit->load([
            'academicClasses' => fn ($q) => $q->withCount(['students as active_students_count' => fn ($sq) => $sq->where('status', 'active')]),
            'assets',
        ]);

        $studentsCount = $schoolUnit->students()->where('status', 'active')->count();

        return view('school.units.show', [
            'unit' => $schoolUnit,
            'studentsCount' => $studentsCount,
        ]);
    }

    public function edit(SchoolUnit $schoolUnit): View
    {
        Gate::authorize('update', $schoolUnit);

        return view('school.units.edit', ['unit' => $schoolUnit]);
    }

    public function update(Request $request, SchoolUnit $schoolUnit): RedirectResponse
    {
        Gate::authorize('update', $schoolUnit);
        $school = $request->user()->school;

        $validated = $request->validate([
            'code' => [
                'required',
                'string',
                'max:30',
                Rule::unique('school_units', 'code')->where('school_id', $school->id)->ignore($schoolUnit->id),
            ],
            'name' => ['required', 'string', 'max:120'],
            'level' => ['required', 'string', 'max:40'],
            'head_name' => ['nullable', 'string', 'max:150'],
            'address' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $schoolUnit->update([
            ...$validated,
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()
            ->route('school.units.index')
            ->with('success', "Unit {$schoolUnit->name} berhasil diperbarui.");
    }

    public function destroy(SchoolUnit $schoolUnit): RedirectResponse
    {
        Gate::authorize('delete', $schoolUnit);

        $name = $schoolUnit->name;
        $schoolUnit->delete();

        return redirect()
            ->route('school.units.index')
            ->with('success', "Unit {$name} berhasil dihapus.");
    }
}
