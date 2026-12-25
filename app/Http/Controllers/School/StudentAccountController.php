<?php

namespace App\Http\Controllers\School;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\AcademicClass;
use App\Models\Student;
use App\Models\User;
use App\Services\QuotaService;
use App\Services\StudentAccountService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class StudentAccountController extends Controller
{
    public function index(Request $request, QuotaService $quotaService): View
    {
        $school = $request->user()->school->load('plan');
        $usage = $quotaService->usageSummary($school);

        $classId = $request->integer('class_id') ?: null;
        $cohortYear = $request->string('cohort_year')->trim()->toString() ?: null;
        $accountState = $request->string('account_state')->trim()->toString() ?: null;

        $query = Student::query()
            ->with(['academicClass', 'user'])
            ->where('status', 'active')
            ->orderBy('full_name');

        if ($classId) {
            $query->where('class_id', $classId);
        }
        if ($cohortYear) {
            $query->where('cohort_year', $cohortYear);
        }
        if ($accountState === 'with_account') {
            $query->whereNotNull('user_id');
        } elseif ($accountState === 'without_account') {
            $query->whereNull('user_id');
        }

        $students = $query->get();
        $classes = AcademicClass::query()->orderBy('level')->orderBy('name')->get();
        $cohorts = Student::query()
            ->whereNotNull('cohort_year')
            ->distinct()
            ->orderByDesc('cohort_year')
            ->pluck('cohort_year');

        return view('school.student-accounts.index', compact(
            'school',
            'usage',
            'students',
            'classes',
            'cohorts',
            'classId',
            'cohortYear',
            'accountState'
        ));
    }

    public function generateBulk(Request $request, StudentAccountService $service): RedirectResponse
    {
        $school = $request->user()->school->load('plan');

        $validated = $request->validate([
            'scope' => ['required', 'in:selected,class,cohort,all'],
            'student_ids' => ['nullable', 'array'],
            'student_ids.*' => ['integer'],
            'class_id' => ['nullable', 'integer'],
            'cohort_year' => ['nullable', 'string', 'max:10'],
            'default_password' => ['nullable', 'string', 'min:6', 'max:40'],
        ]);

        $query = Student::query()->where('status', 'active')->whereNull('user_id');

        match ($validated['scope']) {
            'selected' => $query->whereIn('id', $validated['student_ids'] ?? []),
            'class' => $query->where('class_id', (int) ($validated['class_id'] ?? 0)),
            'cohort' => $query->where('cohort_year', (string) ($validated['cohort_year'] ?? '')),
            'all' => null,
        };

        $targets = $query->get();

        if ($targets->isEmpty()) {
            return back()->with('error', 'Tidak ada siswa aktif tanpa akun pada filter yang dipilih.');
        }

        $result = $service->generateAccounts($school, $targets, $validated['default_password'] ?? null);

        return redirect()
            ->route('school.student-accounts.index')
            ->with('success', "{$result['created']} akun portal siswa berhasil dibuat.")
            ->with('generated_credentials', $result['credentials']);
    }

    public function resetPassword(Request $request, Student $student): RedirectResponse
    {
        Gate::authorize('update', $student);

        if (! $student->user_id) {
            return back()->with('error', 'Siswa ini belum memiliki akun portal.');
        }

        $validated = $request->validate([
            'password' => ['nullable', 'string', 'min:8', 'max:64'],
        ], [
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
        ]);

        $newPassword = ! empty($validated['password'])
            ? $validated['password']
            : 'sis-'.Str::lower(Str::random(8));

        User::withoutSchoolScope()
            ->where('id', $student->user_id)
            ->where('school_id', $student->school_id)
            ->where('role', UserRole::Student->value)
            ->update([
                'password' => bcrypt($newPassword),
                'must_change_password' => true,
            ]);

        return back()
            ->with('success', "Kata sandi {$student->full_name} direset.")
            ->with('generated_credentials', [[
                'nis' => $student->nis,
                'name' => $student->full_name,
                'email' => $student->user?->email ?? '-',
                'password' => $newPassword,
            ]]);
    }

    public function toggleActive(Student $student, QuotaService $quotaService): RedirectResponse
    {
        Gate::authorize('update', $student);

        if (! $student->user_id) {
            return back()->with('error', 'Siswa belum memiliki akun portal.');
        }

        $user = User::withoutSchoolScope()
            ->where('id', $student->user_id)
            ->where('school_id', $student->school_id)
            ->where('role', UserRole::Student->value)
            ->firstOrFail();

        $nextActive = ! $user->is_active;

        if ($nextActive) {
            $quotaService->ensureCanAddStudentAccount($student->school, 1);
        }

        $user->update(['is_active' => $nextActive]);

        $label = $nextActive ? 'diaktifkan' : 'dinonaktifkan (slot kuota dibebaskan)';

        return back()->with('success', "Akun {$student->full_name} {$label}.");
    }

    public function resetDevice(Student $student): RedirectResponse
    {
        Gate::authorize('update', $student);

        if (! $student->user_id) {
            return back()->with('error', 'Siswa belum memiliki akun portal.');
        }

        $user = User::withoutSchoolScope()
            ->where('id', $student->user_id)
            ->where('school_id', $student->school_id)
            ->where('role', UserRole::Student->value)
            ->firstOrFail();

        $user->resetBoundDevice();

        return back()->with('success', "Ikatan perangkat HP {$student->full_name} berhasil direset. Siswa dapat mendaftarkan HP baru saat membuka QR Absensi.");
    }
}
