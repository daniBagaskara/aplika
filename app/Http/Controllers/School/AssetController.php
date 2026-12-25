<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\AssetLog;
use App\Models\SchoolUnit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AssetController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Asset::class);

        $school = $request->user()->school->load('plan');
        $query = Asset::query()->with('unit')->orderBy('asset_code');

        if ($request->filled('condition')) {
            $query->where('condition', (string) $request->input('condition'));
        }
        if ($school->hasFeature('multi_unit') && $request->filled('unit_id')) {
            $query->where('unit_id', $request->integer('unit_id'));
        }

        $assets = $query->get();

        $summary = [
            'total_items' => Asset::query()->count(),
            'total_units' => (int) Asset::query()->sum('quantity'),
            'good' => Asset::query()->where('condition', Asset::CONDITION_GOOD)->count(),
            'damaged' => Asset::query()->whereIn('condition', [Asset::CONDITION_MINOR_DAMAGE, Asset::CONDITION_MAJOR_DAMAGE])->count(),
        ];

        $conditions = Asset::conditionOptions();
        $canLogs = $school->hasFeature('inventory_maintenance_stock');
        $units = $school->hasFeature('multi_unit') ? SchoolUnit::query()->orderBy('name')->get() : collect();

        return view('school.inventory.index', compact('school', 'assets', 'summary', 'conditions', 'canLogs', 'units'));
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Asset::class);
        $school = $request->user()->school->load('plan');
        $conditions = Asset::conditionOptions();
        $units = $school->hasFeature('multi_unit') ? SchoolUnit::query()->orderBy('name')->get() : collect();

        return view('school.inventory.create', compact('conditions', 'units'));
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Asset::class);
        $school = $request->user()->school->load('plan');

        $validated = $request->validate([
            'unit_id' => ['nullable', Rule::exists('school_units', 'id')->where('school_id', $school->id)],
            'asset_code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('assets', 'asset_code')->where('school_id', $school->id),
            ],
            'name' => ['required', 'string', 'max:150'],
            'category' => ['nullable', 'string', 'max:80'],
            'location' => ['required', 'string', 'max:120'],
            'condition' => ['required', Rule::in(array_keys(Asset::conditionOptions()))],
            'quantity' => ['required', 'integer', 'min:1'],
            'person_in_charge' => ['nullable', 'string', 'max:120'],
            'acquired_at' => ['nullable', 'date'],
            'acquisition_cost' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'asset_code.unique' => 'Kode barang tersebut sudah terdaftar di sekolah ini.',
        ]);

        if (! $school->hasFeature('multi_unit')) {
            unset($validated['unit_id']);
        }

        Asset::query()->create([
            ...$validated,
            'school_id' => $school->id,
        ]);

        return redirect()
            ->route('school.inventory.index')
            ->with('success', "Aset {$validated['name']} ({$validated['asset_code']}) berhasil ditambahkan.");
    }

    public function show(Request $request, Asset $asset): View
    {
        Gate::authorize('view', $asset);

        $school = $request->user()->school->load('plan');
        $asset->load(['unit', 'logs']);

        return view('school.inventory.show', compact('school', 'asset'));
    }

    public function storeLog(Request $request, Asset $asset): RedirectResponse
    {
        Gate::authorize('update', $asset);
        $school = $request->user()->school;

        $validated = $request->validate([
            'log_type' => ['required', Rule::in([AssetLog::TYPE_MAINTENANCE, AssetLog::TYPE_MUTATION])],
            'log_date' => ['required', 'date'],
            'to_location' => ['nullable', 'required_if:log_type,mutation', 'string', 'max:120'],
            'cost' => ['nullable', 'numeric', 'min:0'],
            'performed_by' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'to_location.required_if' => 'Lokasi tujuan baru wajib diisi untuk mutasi aset.',
        ]);

        DB::transaction(function () use ($school, $asset, $validated): void {
            AssetLog::query()->create([
                'school_id' => $school->id,
                'asset_id' => $asset->id,
                'log_type' => $validated['log_type'],
                'log_date' => $validated['log_date'],
                'from_location' => $asset->location,
                'to_location' => $validated['log_type'] === AssetLog::TYPE_MUTATION ? $validated['to_location'] : null,
                'cost' => $validated['cost'] ?? 0,
                'performed_by' => $validated['performed_by'] ?? null,
                'notes' => $validated['notes'] ?? null,
            ]);

            if ($validated['log_type'] === AssetLog::TYPE_MUTATION && ! empty($validated['to_location'])) {
                $asset->update(['location' => $validated['to_location']]);
            }
        });

        return redirect()
            ->route('school.inventory.show', $asset)
            ->with('success', 'Riwayat aset berhasil dicatat.');
    }

    public function edit(Request $request, Asset $asset): View
    {
        Gate::authorize('update', $asset);
        $school = $request->user()->school->load('plan');
        $conditions = Asset::conditionOptions();
        $units = $school->hasFeature('multi_unit') ? SchoolUnit::query()->orderBy('name')->get() : collect();

        return view('school.inventory.edit', compact('asset', 'conditions', 'units'));
    }

    public function update(Request $request, Asset $asset): RedirectResponse
    {
        Gate::authorize('update', $asset);
        $school = $request->user()->school->load('plan');

        $validated = $request->validate([
            'unit_id' => ['nullable', Rule::exists('school_units', 'id')->where('school_id', $school->id)],
            'asset_code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('assets', 'asset_code')->where('school_id', $school->id)->ignore($asset->id),
            ],
            'name' => ['required', 'string', 'max:150'],
            'category' => ['nullable', 'string', 'max:80'],
            'location' => ['required', 'string', 'max:120'],
            'condition' => ['required', Rule::in(array_keys(Asset::conditionOptions()))],
            'quantity' => ['required', 'integer', 'min:1'],
            'person_in_charge' => ['nullable', 'string', 'max:120'],
            'acquired_at' => ['nullable', 'date'],
            'acquisition_cost' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        if (! $school->hasFeature('multi_unit')) {
            unset($validated['unit_id']);
        }

        $asset->update($validated);

        return redirect()
            ->route('school.inventory.index')
            ->with('success', "Data aset {$asset->name} berhasil diperbarui.");
    }

    public function destroy(Asset $asset): RedirectResponse
    {
        Gate::authorize('delete', $asset);

        $name = $asset->name;
        $asset->delete();

        return redirect()
            ->route('school.inventory.index')
            ->with('success', "Aset {$name} berhasil dihapus.");
    }
}
