<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\Opportunity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OpportunityController extends Controller
{
    public function index(Request $request): View
    {
        $school = $request->user()->school;
        $type = $request->string('type')->trim()->toString() ?: null;

        $query = Opportunity::query()
            ->visibleToSchool($school->id)
            ->orderByDesc('is_global')
            ->latest('deadline_date');

        if ($type && in_array($type, [Opportunity::TYPE_COMPETITION, Opportunity::TYPE_SCHOLARSHIP], true)) {
            $query->where('type', $type);
        }

        $opportunities = $query->get();

        return view('school.opportunities.index', compact('opportunities', 'type'));
    }

    public function create(): View
    {
        return view('school.opportunities.form', ['opportunity' => null, 'isSuperAdmin' => false]);
    }

    public function store(Request $request): RedirectResponse
    {
        $school = $request->user()->school;

        $validated = $request->validate([
            'type' => ['required', Rule::in([Opportunity::TYPE_COMPETITION, Opportunity::TYPE_SCHOLARSHIP])],
            'title' => ['required', 'string', 'max:180'],
            'organizer' => ['nullable', 'string', 'max:150'],
            'level' => ['required', Rule::in(['sekolah', 'kota', 'provinsi', 'nasional', 'internasional'])],
            'target_levels' => ['nullable', 'string', 'max:120'],
            'deadline_date' => ['nullable', 'date'],
            'registration_url' => ['nullable', 'url', 'max:500'],
            'summary' => ['nullable', 'string', 'max:2000'],
            'status' => ['required', Rule::in([Opportunity::STATUS_DRAFT, Opportunity::STATUS_PUBLISHED, Opportunity::STATUS_CLOSED])],
            'poster' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $posterPath = null;
        if ($request->hasFile('poster')) {
            $posterPath = $request->file('poster')->store("opportunities/{$school->id}", 'public');
        }

        Opportunity::query()->create([
            'school_id' => $school->id,
            'is_global' => false,
            'type' => $validated['type'],
            'title' => $validated['title'],
            'organizer' => $validated['organizer'] ?? null,
            'level' => $validated['level'],
            'target_levels' => $validated['target_levels'] ?? null,
            'deadline_date' => $validated['deadline_date'] ?? null,
            'registration_url' => $validated['registration_url'] ?? null,
            'poster_path' => $posterPath,
            'summary' => $validated['summary'] ?? null,
            'status' => $validated['status'],
            'created_by' => $request->user()->id,
        ]);

        return redirect()->route('school.opportunities.index')->with('success', 'Informasi berhasil ditambahkan.');
    }

    public function edit(Request $request, Opportunity $opportunity): View
    {
        $this->ensureSchoolOwns($request, $opportunity);

        return view('school.opportunities.form', ['opportunity' => $opportunity, 'isSuperAdmin' => false]);
    }

    public function update(Request $request, Opportunity $opportunity): RedirectResponse
    {
        $this->ensureSchoolOwns($request, $opportunity);
        $school = $request->user()->school;

        $validated = $request->validate([
            'type' => ['required', Rule::in([Opportunity::TYPE_COMPETITION, Opportunity::TYPE_SCHOLARSHIP])],
            'title' => ['required', 'string', 'max:180'],
            'organizer' => ['nullable', 'string', 'max:150'],
            'level' => ['required', Rule::in(['sekolah', 'kota', 'provinsi', 'nasional', 'internasional'])],
            'target_levels' => ['nullable', 'string', 'max:120'],
            'deadline_date' => ['nullable', 'date'],
            'registration_url' => ['nullable', 'url', 'max:500'],
            'summary' => ['nullable', 'string', 'max:2000'],
            'status' => ['required', Rule::in([Opportunity::STATUS_DRAFT, Opportunity::STATUS_PUBLISHED, Opportunity::STATUS_CLOSED])],
            'poster' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $payload = collect($validated)->except('poster')->all();
        if ($request->hasFile('poster')) {
            if ($opportunity->poster_path) {
                Storage::disk('public')->delete($opportunity->poster_path);
            }
            $payload['poster_path'] = $request->file('poster')->store("opportunities/{$school->id}", 'public');
        }

        $opportunity->update($payload);

        return redirect()->route('school.opportunities.index')->with('success', 'Informasi diperbarui.');
    }

    public function destroy(Request $request, Opportunity $opportunity): RedirectResponse
    {
        $this->ensureSchoolOwns($request, $opportunity);

        if ($opportunity->poster_path) {
            Storage::disk('public')->delete($opportunity->poster_path);
        }
        $opportunity->delete();

        return redirect()->route('school.opportunities.index')->with('success', 'Informasi dihapus.');
    }

    public function poster(Request $request, Opportunity $opportunity): StreamedResponse
    {
        $user = $request->user();
        if (! $opportunity->is_global && ! $user?->isSuperAdmin() && (int) $opportunity->school_id !== (int) $user?->school_id) {
            abort(403);
        }

        if (empty($opportunity->poster_path) || ! Storage::disk('public')->exists($opportunity->poster_path)) {
            abort(404);
        }

        return Storage::disk('public')->response($opportunity->poster_path, null, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function ensureSchoolOwns(Request $request, Opportunity $opportunity): void
    {
        if ($opportunity->is_global || (int) $opportunity->school_id !== (int) $request->user()->school_id) {
            abort(403, 'Hanya admin pusat yang dapat mengubah informasi global.');
        }
    }
}
