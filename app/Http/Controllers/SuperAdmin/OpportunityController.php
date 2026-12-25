<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Opportunity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OpportunityController extends Controller
{
    public function index(): View
    {
        $opportunities = Opportunity::query()
            ->where('is_global', true)
            ->latest('id')
            ->get();

        return view('super-admin.opportunities.index', compact('opportunities'));
    }

    public function create(): View
    {
        return view('super-admin.opportunities.form', ['opportunity' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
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
            $posterPath = $request->file('poster')->store('opportunities/global', 'public');
        }

        Opportunity::query()->create([
            ...collect($validated)->except('poster')->all(),
            'school_id' => null,
            'is_global' => true,
            'poster_path' => $posterPath,
            'created_by' => $request->user()->id,
        ]);

        return redirect()->route('super-admin.opportunities.index')->with('success', 'Info global dipublikasikan ke semua sekolah.');
    }

    public function edit(Opportunity $opportunity): View
    {
        abort_unless($opportunity->is_global, 404);

        return view('super-admin.opportunities.form', compact('opportunity'));
    }

    public function update(Request $request, Opportunity $opportunity): RedirectResponse
    {
        abort_unless($opportunity->is_global, 404);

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
            $payload['poster_path'] = $request->file('poster')->store('opportunities/global', 'public');
        }

        $opportunity->update($payload);

        return redirect()->route('super-admin.opportunities.index')->with('success', 'Info global diperbarui.');
    }

    public function destroy(Opportunity $opportunity): RedirectResponse
    {
        abort_unless($opportunity->is_global, 404);
        if ($opportunity->poster_path) {
            Storage::disk('public')->delete($opportunity->poster_path);
        }
        $opportunity->delete();

        return redirect()->route('super-admin.opportunities.index')->with('success', 'Info global dihapus.');
    }
}
