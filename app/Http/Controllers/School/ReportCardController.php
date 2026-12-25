<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\AcademicClass;
use App\Models\AcademicTerm;
use App\Models\ReportCard;
use App\Models\ReportTemplate;
use App\Services\ReportCardService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class ReportCardController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', ReportCard::class);
        $school = $request->user()->school;

        $terms = AcademicTerm::query()->orderByDesc('is_active')->orderByDesc('academic_year')->get();
        $classes = AcademicClass::query()->orderBy('level')->orderBy('name')->get();
        $templates = ReportTemplate::query()->where('is_active', true)->orderByDesc('is_default')->get();

        $selectedTermId = $request->integer('term_id') ?: ($school->activeTerm()?->id);
        $selectedClassId = $request->integer('class_id') ?: null;

        $query = ReportCard::query()
            ->with(['student', 'academicClass', 'academicTerm', 'template'])
            ->latest('id');

        if ($selectedTermId) {
            $query->where('academic_term_id', $selectedTermId);
        }
        if ($selectedClassId) {
            $query->where('class_id', $selectedClassId);
        }

        $reportCards = $query->get();

        return view('school.reports.index', compact(
            'terms',
            'classes',
            'templates',
            'selectedTermId',
            'selectedClassId',
            'reportCards'
        ));
    }

    public function generate(Request $request, ReportCardService $service): RedirectResponse
    {
        Gate::authorize('create', ReportCard::class);
        $school = $request->user()->school;

        $validated = $request->validate([
            'academic_term_id' => ['required', Rule::exists('academic_terms', 'id')->where('school_id', $school->id)],
            'class_id' => ['required', Rule::exists('academic_classes', 'id')->where('school_id', $school->id)],
            'report_template_id' => ['required', Rule::exists('report_templates', 'id')->where('school_id', $school->id)],
        ]);

        $term = AcademicTerm::query()->findOrFail($validated['academic_term_id']);
        $class = AcademicClass::query()->findOrFail($validated['class_id']);
        $template = ReportTemplate::query()->findOrFail($validated['report_template_id']);

        $count = $service->generateDraftsForClass($school, $term, $class, $template);

        return redirect()
            ->route('school.reports.index', ['term_id' => $term->id, 'class_id' => $class->id])
            ->with('success', "{$count} draft raport dibuat/diperbarui.");
    }

    public function updateNote(Request $request, ReportCard $reportCard): RedirectResponse
    {
        Gate::authorize('update', $reportCard);

        $validated = $request->validate([
            'homeroom_note' => ['nullable', 'string', 'max:1000'],
            'status' => ['nullable', Rule::in([ReportCard::STATUS_DRAFT, ReportCard::STATUS_PUBLISHED])],
        ]);

        $payload = ['homeroom_note' => $validated['homeroom_note'] ?? null];
        if (! empty($validated['status'])) {
            $payload['status'] = $validated['status'];
            if ($validated['status'] === ReportCard::STATUS_PUBLISHED && ! $reportCard->published_at) {
                $payload['published_at'] = now();
                $payload['published_by'] = $request->user()->id;
            }
        }

        $reportCard->update($payload);

        return back()->with('success', "Raport {$reportCard->student->full_name} diperbarui.");
    }

    public function publishClass(Request $request): RedirectResponse
    {
        Gate::authorize('create', ReportCard::class);
        $validated = $request->validate([
            'academic_term_id' => ['required', 'integer'],
            'class_id' => ['required', 'integer'],
        ]);

        $count = ReportCard::query()
            ->where('academic_term_id', $validated['academic_term_id'])
            ->where('class_id', $validated['class_id'])
            ->update([
                'status' => ReportCard::STATUS_PUBLISHED,
                'published_at' => now(),
                'published_by' => $request->user()->id,
            ]);

        return back()->with('success', "{$count} raport diterbitkan ke portal siswa.");
    }

    public function pdf(ReportCard $reportCard, ReportCardService $service): Response
    {
        Gate::authorize('view', $reportCard);

        return $service->downloadPdf($reportCard);
    }
}
