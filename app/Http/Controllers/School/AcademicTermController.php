<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\AcademicTerm;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AcademicTermController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', AcademicTerm::class);
        $terms = AcademicTerm::query()
            ->orderByDesc('is_active')
            ->orderByDesc('academic_year')
            ->orderByDesc('semester')
            ->get();

        return view('school.terms.index', compact('terms'));
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', AcademicTerm::class);
        $school = $request->user()->school;

        $validated = $request->validate([
            'academic_year' => ['required', 'string', 'max:20'],
            'semester' => ['required', Rule::in([AcademicTerm::SEMESTER_ODD, AcademicTerm::SEMESTER_EVEN])],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $exists = AcademicTerm::query()
            ->where('academic_year', $validated['academic_year'])
            ->where('semester', $validated['semester'])
            ->exists();

        if ($exists) {
            return back()->withErrors(['academic_year' => 'Semester pada tahun ajaran tersebut sudah ada.'])->withInput();
        }

        $label = $validated['academic_year'].' · '.($validated['semester'] === AcademicTerm::SEMESTER_EVEN ? 'Genap' : 'Ganjil');
        $setActive = $request->boolean('is_active') || ! AcademicTerm::query()->exists();

        DB::transaction(function () use ($school, $validated, $label, $setActive): void {
            if ($setActive) {
                AcademicTerm::query()->update(['is_active' => false]);
                $school->update(['active_academic_year' => $validated['academic_year']]);
            }

            AcademicTerm::query()->create([
                'school_id' => $school->id,
                'academic_year' => $validated['academic_year'],
                'semester' => $validated['semester'],
                'label' => $label,
                'start_date' => $validated['start_date'] ?? null,
                'end_date' => $validated['end_date'] ?? null,
                'is_active' => $setActive,
            ]);
        });

        return redirect()->route('school.terms.index')->with('success', "Semester {$label} ditambahkan.");
    }

    public function activate(Request $request, AcademicTerm $academicTerm): RedirectResponse
    {
        Gate::authorize('update', $academicTerm);
        $school = $request->user()->school;

        DB::transaction(function () use ($school, $academicTerm): void {
            AcademicTerm::query()->update(['is_active' => false]);
            $academicTerm->update(['is_active' => true]);
            $school->update(['active_academic_year' => $academicTerm->academic_year]);
        });

        return redirect()->route('school.terms.index')->with('success', "Semester aktif: {$academicTerm->label}.");
    }

    public function destroy(AcademicTerm $academicTerm): RedirectResponse
    {
        Gate::authorize('delete', $academicTerm);
        $academicTerm->delete();

        return redirect()->route('school.terms.index')->with('success', 'Semester dihapus.');
    }
}
