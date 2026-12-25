<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\AcademicTerm;
use App\Services\SchoolOnboardingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class QuickSetupController extends Controller
{
    public function index(Request $request, SchoolOnboardingService $onboarding): View
    {
        $school = $request->user()->school->load('plan');
        $progress = $onboarding->progress($school);
        $presets = $onboarding->presetLevels();
        $defaultYear = $school->active_academic_year ?: (now()->month >= 7
            ? now()->year.'/'.(now()->year + 1)
            : (now()->year - 1).'/'.now()->year);

        return view('school.setup.index', compact(
            'school',
            'progress',
            'presets',
            'defaultYear'
        ));
    }

    public function apply(Request $request, SchoolOnboardingService $onboarding): RedirectResponse
    {
        $school = $request->user()->school;
        $presets = $onboarding->presetLevels();

        $validated = $request->validate([
            'level' => ['required', Rule::in(array_keys($presets))],
            'academic_year' => ['required', 'string', 'max:20', 'regex:/^\d{4}\/\d{4}$/'],
            'active_semester' => ['required', Rule::in([AcademicTerm::SEMESTER_ODD, AcademicTerm::SEMESTER_EVEN])],
            'classes_per_level' => ['required', 'integer', 'min:1', 'max:8'],
            'school_days_mode' => ['required', Rule::in(['5days', '6days'])],
        ], [
            'academic_year.regex' => 'Format tahun ajaran harus YYYY/YYYY, contoh 2026/2027.',
        ]);

        $counts = $onboarding->applyQuickSetup($school, [
            ...$validated,
            'create_terms' => $request->boolean('create_terms'),
            'create_holidays' => $request->boolean('create_holidays'),
            'create_subjects' => $request->boolean('create_subjects'),
            'create_classes' => $request->boolean('create_classes'),
            'create_fee_types' => $request->boolean('create_fee_types'),
            'create_report_template' => $request->boolean('create_report_template'),
        ]);

        $parts = [];
        if ($counts['terms'] > 0) {
            $parts[] = "{$counts['terms']} semester";
        }
        if ($counts['holidays'] > 0) {
            $parts[] = "{$counts['holidays']} libur kalender";
        }
        if ($counts['subjects'] > 0) {
            $parts[] = "{$counts['subjects']} mapel";
        }
        if ($counts['classes'] > 0) {
            $parts[] = "{$counts['classes']} kelas";
        }
        if ($counts['fee_types'] > 0) {
            $parts[] = "{$counts['fee_types']} jenis SPP";
        }
        if ($counts['report_templates'] > 0) {
            $parts[] = "{$counts['report_templates']} template raport";
        }

        $summary = $parts !== []
            ? 'Setup cepat berhasil dibuat: '.implode(', ', $parts).'.'
            : 'Setup cepat selesai diterapkan (seluruh data paket awal sudah tersedia sebelumnya).';

        return redirect()
            ->route('school.setup.index')
            ->with('success', $summary);
    }

    public function help(Request $request, SchoolOnboardingService $onboarding): View
    {
        $user = $request->user();
        $school = $user->school->load('plan');
        $progress = $user->isSchoolAdmin() ? $onboarding->progress($school) : null;

        return view('school.help.index', compact('user', 'school', 'progress'));
    }
}
