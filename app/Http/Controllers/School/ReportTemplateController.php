<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\ReportTemplate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ReportTemplateController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', ReportTemplate::class);
        $templates = ReportTemplate::query()
            ->withCount('reportCards')
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get();

        return view('school.report-templates.index', compact('templates'));
    }

    public function create(): View
    {
        Gate::authorize('create', ReportTemplate::class);

        return view('school.report-templates.form', [
            'template' => null,
            'curriculumOptions' => ReportTemplate::curriculumOptions(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', ReportTemplate::class);
        $school = $request->user()->school;

        $validated = $request->validate([
            'code' => [
                'required',
                'string',
                'max:40',
                Rule::unique('report_templates', 'code')->where('school_id', $school->id),
            ],
            'name' => ['required', 'string', 'max:120'],
            'curriculum' => ['required', Rule::in(array_keys(ReportTemplate::curriculumOptions()))],
            'paper_size' => ['required', Rule::in(['A4', 'F4'])],
            'layout_style' => ['required', Rule::in(['modern', 'classic', 'minimal'])],
            'weight_assignment' => ['required', 'integer', 'min:0', 'max:100'],
            'weight_midterm' => ['required', 'integer', 'min:0', 'max:100'],
            'weight_final' => ['required', 'integer', 'min:0', 'max:100'],
            'header_text' => ['nullable', 'string', 'max:200'],
            'footer_text' => ['nullable', 'string', 'max:1000'],
            'grading_scale' => ['nullable', 'array'],
        ]);

        $scale = $this->normalizeScale($request->input('grading_scale'));
        $isDefault = $request->boolean('is_default') || ! ReportTemplate::query()->exists();

        DB::transaction(function () use ($school, $validated, $request, $scale, $isDefault): void {
            if ($isDefault) {
                ReportTemplate::query()->update(['is_default' => false]);
            }

            ReportTemplate::query()->create([
                ...$validated,
                'school_id' => $school->id,
                'code' => strtoupper($validated['code']),
                'show_school_logo' => $request->boolean('show_school_logo'),
                'show_ranking' => $request->boolean('show_ranking'),
                'show_attendance' => $request->boolean('show_attendance'),
                'show_extracurricular' => $request->boolean('show_extracurricular'),
                'show_notes' => $request->boolean('show_notes'),
                'grading_scale_json' => $scale,
                'is_default' => $isDefault,
                'is_active' => $request->boolean('is_active', true),
            ]);
        });

        return redirect()->route('school.report-templates.index')->with('success', "Template {$validated['name']} dibuat.");
    }

    public function edit(ReportTemplate $reportTemplate): View
    {
        Gate::authorize('update', $reportTemplate);

        return view('school.report-templates.form', [
            'template' => $reportTemplate,
            'curriculumOptions' => ReportTemplate::curriculumOptions(),
        ]);
    }

    public function update(Request $request, ReportTemplate $reportTemplate): RedirectResponse
    {
        Gate::authorize('update', $reportTemplate);
        $school = $request->user()->school;

        $validated = $request->validate([
            'code' => [
                'required',
                'string',
                'max:40',
                Rule::unique('report_templates', 'code')->where('school_id', $school->id)->ignore($reportTemplate->id),
            ],
            'name' => ['required', 'string', 'max:120'],
            'curriculum' => ['required', Rule::in(array_keys(ReportTemplate::curriculumOptions()))],
            'paper_size' => ['required', Rule::in(['A4', 'F4'])],
            'layout_style' => ['required', Rule::in(['modern', 'classic', 'minimal'])],
            'weight_assignment' => ['required', 'integer', 'min:0', 'max:100'],
            'weight_midterm' => ['required', 'integer', 'min:0', 'max:100'],
            'weight_final' => ['required', 'integer', 'min:0', 'max:100'],
            'header_text' => ['nullable', 'string', 'max:200'],
            'footer_text' => ['nullable', 'string', 'max:1000'],
            'grading_scale' => ['nullable', 'array'],
        ]);

        $scale = $this->normalizeScale($request->input('grading_scale'));
        $isDefault = $request->boolean('is_default');

        DB::transaction(function () use ($reportTemplate, $validated, $request, $scale, $isDefault): void {
            if ($isDefault) {
                ReportTemplate::query()->where('id', '!=', $reportTemplate->id)->update(['is_default' => false]);
            }

            $reportTemplate->update([
                ...$validated,
                'code' => strtoupper($validated['code']),
                'show_school_logo' => $request->boolean('show_school_logo'),
                'show_ranking' => $request->boolean('show_ranking'),
                'show_attendance' => $request->boolean('show_attendance'),
                'show_extracurricular' => $request->boolean('show_extracurricular'),
                'show_notes' => $request->boolean('show_notes'),
                'grading_scale_json' => $scale,
                'is_default' => $isDefault,
                'is_active' => $request->boolean('is_active', true),
            ]);
        });

        return redirect()->route('school.report-templates.index')->with('success', "Template {$reportTemplate->name} diperbarui.");
    }

    public function destroy(ReportTemplate $reportTemplate): RedirectResponse
    {
        Gate::authorize('delete', $reportTemplate);
        $reportTemplate->delete();

        return redirect()->route('school.report-templates.index')->with('success', 'Template dihapus.');
    }

    /**
     * @return array<int, array{grade:string, min:int, max:int, desc:string}>
     */
    private function normalizeScale(mixed $input): array
    {
        if (! is_array($input)) {
            return (new ReportTemplate())->gradingScale();
        }

        $rows = [];
        foreach ($input as $row) {
            if (! is_array($row) || empty($row['grade'])) {
                continue;
            }
            $rows[] = [
                'grade' => strtoupper((string) $row['grade']),
                'min' => (int) ($row['min'] ?? 0),
                'max' => (int) ($row['max'] ?? 100),
                'desc' => (string) ($row['desc'] ?? ''),
            ];
        }

        usort($rows, fn ($a, $b) => $b['min'] <=> $a['min']);

        return count($rows) > 0 ? $rows : (new ReportTemplate())->gradingScale();
    }
}
