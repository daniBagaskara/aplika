<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Enums\SchoolStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\School;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SchoolController extends Controller
{
    public function index(Request $request): View
    {
        $query = School::query()
            ->with('plan')
            ->withCount([
                'users' => fn ($q) => $q->withoutSchoolScope(),
                'students as active_students_count' => fn ($q) => $q->withoutSchoolScope()->where('status', 'active'),
            ]);

        if ($request->filled('q')) {
            $keyword = trim((string) $request->input('q'));
            $query->where(function ($sub) use ($keyword) {
                $sub->where('name', 'like', "%{$keyword}%")
                    ->orWhere('npsn_or_code', 'like', "%{$keyword}%")
                    ->orWhere('email', 'like', "%{$keyword}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', (string) $request->input('status'));
        }

        if ($request->filled('plan_id')) {
            $query->where('plan_id', (int) $request->input('plan_id'));
        }

        $schools = $query->latest()->paginate(12)->withQueryString();
        $plans = Plan::query()->orderBy('monthly_price')->get();

        return view('super-admin.schools.index', compact('schools', 'plans'));
    }

    public function create(): View
    {
        $plans = Plan::query()->where('is_active', true)->orderBy('monthly_price')->get();
        $defaultTrialDays = (int) config('aplika.default_trial_days', 14);
        $defaultAcademicYear = (string) config('aplika.default_academic_year', '2026/2027');

        return view('super-admin.schools.create', compact('plans', 'defaultTrialDays', 'defaultAcademicYear'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'npsn_or_code' => ['required', 'string', 'max:50', 'unique:schools,npsn_or_code'],
            'email' => ['nullable', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:1000'],
            'active_academic_year' => ['required', 'string', 'max:20'],
            'plan_id' => ['required', 'exists:plans,id'],
            'status' => ['required', Rule::enum(SchoolStatus::class)],
            'trial_ends_at' => ['nullable', 'date'],
            'subscription_ends_at' => ['nullable', 'date'],
            'admin_name' => ['required', 'string', 'max:150'],
            'admin_email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'admin_password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'npsn_or_code.unique' => 'Kode sekolah / NPSN sudah terdaftar.',
            'admin_email.unique' => 'Email Admin Sekolah sudah digunakan oleh akun lain.',
            'admin_password.min' => 'Kata sandi Admin Sekolah minimal 8 karakter.',
            'admin_password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $status = SchoolStatus::from($validated['status']);

        $trialEndsAt = ! empty($validated['trial_ends_at'])
            ? Carbon::parse($validated['trial_ends_at'])->endOfDay()
            : ($status === SchoolStatus::Trial ? now()->addDays((int) config('aplika.default_trial_days', 14))->endOfDay() : null);

        $subscriptionEndsAt = ! empty($validated['subscription_ends_at'])
            ? Carbon::parse($validated['subscription_ends_at'])->endOfDay()
            : ($status === SchoolStatus::Active ? now()->addMonth()->endOfDay() : null);

        $school = DB::transaction(function () use ($validated, $status, $trialEndsAt, $subscriptionEndsAt): School {
            $school = School::query()->create([
                'name' => $validated['name'],
                'npsn_or_code' => $validated['npsn_or_code'],
                'email' => $validated['email'] ?? null,
                'phone' => $validated['phone'] ?? null,
                'address' => $validated['address'] ?? null,
                'active_academic_year' => $validated['active_academic_year'],
                'plan_id' => $validated['plan_id'],
                'status' => $status,
                'trial_ends_at' => $trialEndsAt,
                'subscription_ends_at' => $subscriptionEndsAt,
            ]);

            User::withoutSchoolScope()->create([
                'school_id' => $school->id,
                'name' => $validated['admin_name'],
                'email' => $validated['admin_email'],
                'password' => $validated['admin_password'],
                'role' => UserRole::SchoolAdmin,
                'is_active' => true,
                'must_change_password' => true,
            ]);

            return $school;
        });

        return redirect()
            ->route('super-admin.schools.show', $school)
            ->with('success', "Sekolah {$school->name} beserta akun Admin Sekolah awal berhasil dibuat.");
    }

    public function show(School $school): View
    {
        $school->load('plan');

        $users = User::withoutSchoolScope()
            ->where('school_id', $school->id)
            ->orderBy('name')
            ->get();

        $invoices = $school->invoices()
            ->withoutSchoolScope()
            ->with('plan')
            ->latest()
            ->limit(15)
            ->get();

        $activeStudentsCount = $school->students()
            ->withoutSchoolScope()
            ->where('status', 'active')
            ->count();

        return view('super-admin.schools.show', compact('school', 'users', 'invoices', 'activeStudentsCount'));
    }

    public function edit(School $school): View
    {
        $plans = Plan::query()->orderBy('monthly_price')->get();

        return view('super-admin.schools.edit', compact('school', 'plans'));
    }

    public function update(Request $request, School $school): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'npsn_or_code' => ['required', 'string', 'max:50', Rule::unique('schools', 'npsn_or_code')->ignore($school->id)],
            'email' => ['nullable', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:1000'],
            'active_academic_year' => ['required', 'string', 'max:20'],
            'plan_id' => ['required', 'exists:plans,id'],
            'status' => ['required', Rule::enum(SchoolStatus::class)],
            'trial_ends_at' => ['nullable', 'date'],
            'subscription_ends_at' => ['nullable', 'date'],
        ]);

        $school->update([
            'name' => $validated['name'],
            'npsn_or_code' => $validated['npsn_or_code'],
            'email' => $validated['email'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'address' => $validated['address'] ?? null,
            'active_academic_year' => $validated['active_academic_year'],
            'plan_id' => $validated['plan_id'],
            'status' => SchoolStatus::from($validated['status']),
            'trial_ends_at' => ! empty($validated['trial_ends_at'])
                ? Carbon::parse($validated['trial_ends_at'])->endOfDay()
                : null,
            'subscription_ends_at' => ! empty($validated['subscription_ends_at'])
                ? Carbon::parse($validated['subscription_ends_at'])->endOfDay()
                : null,
        ]);

        return redirect()
            ->route('super-admin.schools.show', $school)
            ->with('success', "Pengaturan sekolah {$school->name} berhasil diperbarui.");
    }

    public function resetUserPassword(School $school, User $user): RedirectResponse
    {
        if ((int) $user->school_id !== (int) $school->id || $user->isSuperAdmin()) {
            abort(404);
        }

        $tempPassword = 'apk-'.Str::lower(Str::random(8));

        $user->update([
            'password' => $tempPassword,
            'must_change_password' => true,
        ]);

        return back()
            ->with('success', "Kata sandi {$user->name} berhasil direset. Pengguna wajib menggantinya saat login berikutnya.")
            ->with('reset_credential', [
                'name' => $user->name,
                'email' => $user->email,
                'password' => $tempPassword,
            ]);
    }
}
