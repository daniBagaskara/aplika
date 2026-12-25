<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\LetterTemplate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LetterTemplateController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', LetterTemplate::class);

        $school = $request->user()->school;
        $templates = LetterTemplate::query()->orderBy('name')->get();

        return view('school.letter-templates.index', compact('school', 'templates'));
    }

    public function create(): View
    {
        Gate::authorize('create', LetterTemplate::class);

        return view('school.letter-templates.form', ['template' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', LetterTemplate::class);
        $school = $request->user()->school;

        $validated = $request->validate([
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('letter_templates', 'code')->where('school_id', $school->id),
            ],
            'name' => ['required', 'string', 'max:150'],
            'default_subject' => ['required', 'string', 'max:200'],
            'layout_type' => ['nullable', Rule::in(['certificate', 'official'])],
            'body_template' => ['required', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'code.unique' => 'Kode template tersebut sudah ada di sekolah ini.',
        ]);

        LetterTemplate::query()->create([
            ...$validated,
            'school_id' => $school->id,
            'layout_type' => $validated['layout_type'] ?? 'official',
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()
            ->route('school.letter-templates.index')
            ->with('success', "Template surat {$validated['name']} berhasil dibuat.");
    }

    public function edit(LetterTemplate $letterTemplate): View
    {
        Gate::authorize('update', $letterTemplate);

        return view('school.letter-templates.form', ['template' => $letterTemplate]);
    }

    public function update(Request $request, LetterTemplate $letterTemplate): RedirectResponse
    {
        Gate::authorize('update', $letterTemplate);
        $school = $request->user()->school;

        $validated = $request->validate([
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('letter_templates', 'code')->where('school_id', $school->id)->ignore($letterTemplate->id),
            ],
            'name' => ['required', 'string', 'max:150'],
            'default_subject' => ['required', 'string', 'max:200'],
            'layout_type' => ['nullable', Rule::in(['certificate', 'official'])],
            'body_template' => ['required', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $letterTemplate->update([
            ...$validated,
            'layout_type' => $validated['layout_type'] ?? $letterTemplate->layout_type ?? 'official',
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()
            ->route('school.letter-templates.index')
            ->with('success', "Template surat {$letterTemplate->name} berhasil diperbarui.");
    }

    public function destroy(LetterTemplate $letterTemplate): RedirectResponse
    {
        Gate::authorize('delete', $letterTemplate);

        $name = $letterTemplate->name;
        $letterTemplate->delete();

        return redirect()
            ->route('school.letter-templates.index')
            ->with('success', "Template surat {$name} berhasil dihapus.");
    }
}
