<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\PpdbApplicant;
use App\Models\PpdbWave;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PpdbWaveController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', PpdbWave::class);

        $school = $request->user()->school;
        $waves = PpdbWave::query()
            ->withCount([
                'applicants',
                'applicants as accepted_count' => fn ($q) => $q->where('admission_status', PpdbApplicant::ADMISSION_ACCEPTED),
            ])
            ->orderBy('id')
            ->get();

        $chartLabels = $waves->pluck('name')->values();
        $chartTotal = $waves->pluck('applicants_count')->values();
        $chartAccepted = $waves->pluck('accepted_count')->values();

        return view('school.ppdb.waves.index', compact(
            'school',
            'waves',
            'chartLabels',
            'chartTotal',
            'chartAccepted'
        ));
    }

    public function create(): View
    {
        Gate::authorize('create', PpdbWave::class);

        return view('school.ppdb.waves.form', ['wave' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', PpdbWave::class);
        $school = $request->user()->school;

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('ppdb_waves', 'name')->where('school_id', $school->id),
            ],
            'track' => ['required', 'string', 'max:80'],
            'quota' => ['required', 'integer', 'min:1'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'name.unique' => 'Nama gelombang tersebut sudah terdaftar.',
        ]);

        PpdbWave::query()->create([
            ...$validated,
            'school_id' => $school->id,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()
            ->route('school.ppdb.waves.index')
            ->with('success', "Gelombang {$validated['name']} berhasil ditambahkan.");
    }

    public function edit(PpdbWave $ppdbWave): View
    {
        Gate::authorize('update', $ppdbWave);

        return view('school.ppdb.waves.form', ['wave' => $ppdbWave]);
    }

    public function update(Request $request, PpdbWave $ppdbWave): RedirectResponse
    {
        Gate::authorize('update', $ppdbWave);
        $school = $request->user()->school;

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('ppdb_waves', 'name')->where('school_id', $school->id)->ignore($ppdbWave->id),
            ],
            'track' => ['required', 'string', 'max:80'],
            'quota' => ['required', 'integer', 'min:1'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $ppdbWave->update([
            ...$validated,
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()
            ->route('school.ppdb.waves.index')
            ->with('success', "Gelombang {$ppdbWave->name} berhasil diperbarui.");
    }

    public function destroy(PpdbWave $ppdbWave): RedirectResponse
    {
        Gate::authorize('delete', $ppdbWave);

        $name = $ppdbWave->name;
        $ppdbWave->delete();

        return redirect()
            ->route('school.ppdb.waves.index')
            ->with('success', "Gelombang {$name} berhasil dihapus.");
    }
}
