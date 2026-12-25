<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\AcademicTerm;
use App\Models\SchoolHoliday;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AcademicCalendarController extends Controller
{
    public function index(Request $request): View
    {
        $school = $request->user()->school->load('plan');
        $terms = AcademicTerm::query()
            ->orderByDesc('is_active')
            ->orderByDesc('academic_year')
            ->orderByDesc('semester')
            ->get();

        $selectedTermId = $request->filled('term_id') ? $request->integer('term_id') : null;
        $selectedYear = max(2020, min(2035, $request->integer('year') ?: (int) now()->year));

        $query = SchoolHoliday::query()
            ->with('academicTerm')
            ->orderBy('start_date');

        if ($selectedTermId) {
            $query->where('academic_term_id', $selectedTermId);
        } else {
            $yearStart = "{$selectedYear}-01-01";
            $yearEnd = "{$selectedYear}-12-31";
            $query->where('start_date', '<=', $yearEnd)
                ->where('end_date', '>=', $yearStart);
        }

        $holidays = $query->get();
        $typeOptions = SchoolHoliday::typeOptions();
        $scopeOptions = SchoolHoliday::scopeOptions();
        $activeTerm = $school->activeTerm();

        return view('school.calendar.index', compact(
            'school',
            'terms',
            'activeTerm',
            'selectedTermId',
            'selectedYear',
            'holidays',
            'typeOptions',
            'scopeOptions'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $school = $request->user()->school;

        $validated = $request->validate([
            'academic_term_id' => ['nullable', Rule::exists('academic_terms', 'id')->where('school_id', $school->id)],
            'title' => ['required', 'string', 'max:150'],
            'type' => ['required', Rule::in(array_keys(SchoolHoliday::typeOptions()))],
            'target_scope' => ['required', Rule::in(array_keys(SchoolHoliday::scopeOptions()))],
            'is_day_off' => ['nullable', 'boolean'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        if (Carbon::parse($validated['start_date'])->diffInDays(Carbon::parse($validated['end_date'])) > 366) {
            return back()
                ->withErrors(['end_date' => 'Rentang agenda kalender maksimal 1 tahun (366 hari).'])
                ->withInput();
        }

        SchoolHoliday::query()->create([
            'school_id' => $school->id,
            'academic_term_id' => $validated['academic_term_id'] ?? $school->activeTerm()?->id,
            'title' => $validated['title'],
            'type' => $validated['type'],
            'target_scope' => $validated['target_scope'],
            'is_day_off' => $request->boolean('is_day_off'),
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'notes' => $validated['notes'] ?? null,
        ]);

        return redirect()
            ->route('school.calendar.index')
            ->with('success', "Agenda kalender \"{$validated['title']}\" berhasil ditambahkan.");
    }

    public function destroy(Request $request, SchoolHoliday $schoolHoliday): RedirectResponse
    {
        if ((int) $schoolHoliday->school_id !== (int) $request->user()->school_id) {
            abort(403);
        }

        $title = $schoolHoliday->title;
        $schoolHoliday->delete();

        return redirect()
            ->route('school.calendar.index')
            ->with('success', "Agenda \"{$title}\" dihapus dari kalender pendidikan.");
    }
}
