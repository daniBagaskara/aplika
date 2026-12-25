<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\SchoolUnit;
use App\Models\Subject;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SubjectController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', Subject::class);
        $subjects = Subject::query()
            ->with('unit')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
        $units = SchoolUnit::query()->orderBy('name')->get();
        $categoryOptions = Subject::categoryOptions();

        return view('school.subjects.index', compact('subjects', 'units', 'categoryOptions'));
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Subject::class);
        $school = $request->user()->school;

        $validated = $request->validate([
            'unit_id' => ['nullable', Rule::exists('school_units', 'id')->where('school_id', $school->id)],
            'code' => [
                'required',
                'string',
                'max:30',
                Rule::unique('subjects', 'code')->where('school_id', $school->id),
            ],
            'name' => ['required', 'string', 'max:120'],
            'category' => ['required', Rule::in(array_keys(Subject::categoryOptions()))],
            'kkm' => ['required', 'numeric', 'min:0', 'max:100'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);

        Subject::query()->create([
            ...$validated,
            'school_id' => $school->id,
            'code' => strtoupper($validated['code']),
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_active' => true,
        ]);

        return redirect()->route('school.subjects.index')->with('success', "Mapel {$validated['name']} ditambahkan.");
    }

    public function update(Request $request, Subject $subject): RedirectResponse
    {
        Gate::authorize('update', $subject);
        $school = $request->user()->school;

        $validated = $request->validate([
            'unit_id' => ['nullable', Rule::exists('school_units', 'id')->where('school_id', $school->id)],
            'code' => [
                'required',
                'string',
                'max:30',
                Rule::unique('subjects', 'code')->where('school_id', $school->id)->ignore($subject->id),
            ],
            'name' => ['required', 'string', 'max:120'],
            'category' => ['required', Rule::in(array_keys(Subject::categoryOptions()))],
            'kkm' => ['required', 'numeric', 'min:0', 'max:100'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $subject->update([
            ...$validated,
            'code' => strtoupper($validated['code']),
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('school.subjects.index')->with('success', "Mapel {$subject->name} diperbarui.");
    }

    public function destroy(Subject $subject): RedirectResponse
    {
        Gate::authorize('delete', $subject);
        $subject->delete();

        return redirect()->route('school.subjects.index')->with('success', 'Mata pelajaran dihapus.');
    }
}
