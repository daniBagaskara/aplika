<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Exceptions\QuotaExceededException;
use App\Models\School;
use App\Models\Student;
use App\Models\User;

class QuotaService
{
    public function activeStudentsCount(School $school): int
    {
        return Student::withoutSchoolScope()
            ->where('school_id', $school->id)
            ->where('status', 'active')
            ->count();
    }

    public function archivedStudentsCount(School $school): int
    {
        return Student::withoutSchoolScope()
            ->where('school_id', $school->id)
            ->where('status', '!=', 'active')
            ->count();
    }

    /**
     * Counts staff/admin/teacher/principal/treasurer accounts (excludes student portal accounts).
     */
    public function usersCount(School $school): int
    {
        return User::withoutSchoolScope()
            ->where('school_id', $school->id)
            ->where('role', '!=', UserRole::Student->value)
            ->count();
    }

    /**
     * Counts active student portal login accounts.
     * Deactivated/graduated student accounts free up slots for new cohorts.
     */
    public function studentAccountsCount(School $school): int
    {
        return User::withoutSchoolScope()
            ->where('school_id', $school->id)
            ->where('role', UserRole::Student->value)
            ->where('is_active', true)
            ->count();
    }

    public function canAddStudent(School $school, int $adding = 1): bool
    {
        $school->loadMissing('plan');
        $max = $school->plan?->max_students;

        if ($max === null) {
            return true;
        }

        return ($this->activeStudentsCount($school) + $adding) <= $max;
    }

    public function ensureCanAddStudent(School $school, int $adding = 1): void
    {
        if ($this->canAddStudent($school, $adding)) {
            return;
        }

        $planName = $school->plan?->name ?? 'Aktif';
        $max = $school->plan?->max_students ?? 0;

        throw new QuotaExceededException(
            "Kuota siswa aktif penuh: paket {$planName} maksimal {$max} siswa aktif."
        );
    }

    public function canAddUser(School $school, int $adding = 1): bool
    {
        $school->loadMissing('plan');
        $max = $school->plan?->max_users;

        if ($max === null) {
            return true;
        }

        return ($this->usersCount($school) + $adding) <= $max;
    }

    public function ensureCanAddUser(School $school, int $adding = 1): void
    {
        if ($this->canAddUser($school, $adding)) {
            return;
        }

        $planName = $school->plan?->name ?? 'Aktif';
        $max = $school->plan?->max_users ?? 0;

        throw new QuotaExceededException(
            "Kuota akun staf penuh: paket {$planName} maksimal {$max} akun staf."
        );
    }

    public function canAddStudentAccount(School $school, int $adding = 1): bool
    {
        $school->loadMissing('plan');
        $plan = $school->plan;

        if ($plan === null || ! $plan->hasFeature('student_portal')) {
            return false;
        }

        $max = $plan->max_student_accounts;

        if ($max === null) {
            return true;
        }

        if ($max <= 0) {
            return false;
        }

        return ($this->studentAccountsCount($school) + $adding) <= $max;
    }

    public function ensureCanAddStudentAccount(School $school, int $adding = 1): void
    {
        $school->loadMissing('plan');
        $plan = $school->plan;

        if ($plan === null || ! $plan->hasFeature('student_portal') || ($plan->max_student_accounts !== null && $plan->max_student_accounts <= 0)) {
            $planName = $plan?->name ?? 'Aktif';
            throw new QuotaExceededException(
                "Portal siswa tidak tersedia pada paket {$planName}. Upgrade ke Pro (1.000 akun) atau Premium (5.000 akun)."
            );
        }

        if ($this->canAddStudentAccount($school, $adding)) {
            return;
        }

        $planName = $plan->name;
        $max = (int) $plan->max_student_accounts;
        $used = $this->studentAccountsCount($school);
        $remaining = max(0, $max - $used);

        throw new QuotaExceededException(
            "Kuota akun siswa penuh ({$used}/{$max}, sisa {$remaining} slot) pada paket {$planName}."
        );
    }

    /**
     * @return array{
     *   students_used:int,
     *   students_archived:int,
     *   students_max:int|null,
     *   users_used:int,
     *   users_max:int|null,
     *   student_accounts_used:int,
     *   student_accounts_max:int|null,
     *   student_portal_enabled:bool
     * }
     */
    public function usageSummary(School $school): array
    {
        $school->loadMissing('plan');
        $plan = $school->plan;

        return [
            'students_used' => $this->activeStudentsCount($school),
            'students_archived' => $this->archivedStudentsCount($school),
            'students_max' => $plan?->max_students,
            'users_used' => $this->usersCount($school),
            'users_max' => $plan?->max_users,
            'student_accounts_used' => $this->studentAccountsCount($school),
            'student_accounts_max' => $plan?->max_student_accounts ?? 0,
            'student_portal_enabled' => $plan?->allowsStudentPortal() ?? false,
        ];
    }
}
