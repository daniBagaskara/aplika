<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PlanController extends Controller
{
    public function index(): View
    {
        $plans = Plan::query()
            ->withCount('schools')
            ->orderBy('monthly_price')
            ->get();

        $featureCatalog = config('aplika.features', []);

        return view('super-admin.plans.index', compact('plans', 'featureCatalog'));
    }

    public function edit(Plan $plan): View
    {
        $featureCatalog = config('aplika.features', []);

        return view('super-admin.plans.edit', compact('plan', 'featureCatalog'));
    }

    public function update(Request $request, Plan $plan): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
            'max_students' => ['nullable', 'integer', 'min:1'],
            'max_users' => ['nullable', 'integer', 'min:1'],
            'max_student_accounts' => ['nullable', 'integer', 'min:0'],
            'monthly_price' => ['required', 'numeric', 'min:0'],
            'semester_price' => ['required', 'numeric', 'min:0'],
            'annual_price' => ['required', 'numeric', 'min:0'],
            'features' => ['nullable', 'array'],
            'features.*' => ['string'],
        ]);

        $catalogKeys = array_keys(config('aplika.features', []));
        $selectedKeys = $validated['features'] ?? [];

        $featuresJson = [];
        foreach ($catalogKeys as $key) {
            $featuresJson[$key] = in_array($key, $selectedKeys, true);
        }

        $plan->update([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'max_students' => $validated['max_students'] ?? null,
            'max_users' => $validated['max_users'] ?? null,
            'max_student_accounts' => array_key_exists('max_student_accounts', $validated) ? $validated['max_student_accounts'] : null,
            'monthly_price' => $validated['monthly_price'],
            'semester_price' => $validated['semester_price'],
            'annual_price' => $validated['annual_price'],
            'features_json' => $featuresJson,
        ]);

        return redirect()
            ->route('super-admin.plans.index')
            ->with('success', "Konfigurasi paket {$plan->name} beserta feature flag berhasil disimpan.");
    }
}
