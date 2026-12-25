<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\ClassCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ClassCategoryController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', ClassCategory::class);
        $categories = ClassCategory::query()
            ->withCount('academicClasses')
            ->orderBy('group_type')
            ->orderBy('name')
            ->get();

        $groupOptions = ClassCategory::groupOptions();

        return view('school.class-categories.index', compact('categories', 'groupOptions'));
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', ClassCategory::class);
        $school = $request->user()->school;

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:80',
                Rule::unique('class_categories', 'name')->where('school_id', $school->id),
            ],
            'group_type' => ['required', Rule::in(array_keys(ClassCategory::groupOptions()))],
            'description' => ['nullable', 'string', 'max:200'],
        ]);

        ClassCategory::query()->create([
            ...$validated,
            'school_id' => $school->id,
            'is_active' => true,
        ]);

        return redirect()->route('school.class-categories.index')->with('success', "Kategori {$validated['name']} ditambahkan.");
    }

    public function update(Request $request, ClassCategory $classCategory): RedirectResponse
    {
        Gate::authorize('update', $classCategory);
        $school = $request->user()->school;

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:80',
                Rule::unique('class_categories', 'name')->where('school_id', $school->id)->ignore($classCategory->id),
            ],
            'group_type' => ['required', Rule::in(array_keys(ClassCategory::groupOptions()))],
            'description' => ['nullable', 'string', 'max:200'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $classCategory->update([
            ...$validated,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('school.class-categories.index')->with('success', "Kategori {$classCategory->name} diperbarui.");
    }

    public function destroy(ClassCategory $classCategory): RedirectResponse
    {
        Gate::authorize('delete', $classCategory);
        $classCategory->delete();

        return redirect()->route('school.class-categories.index')->with('success', 'Kategori dihapus.');
    }
}
