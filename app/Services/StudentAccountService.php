<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class StudentAccountService
{
    public function __construct(private readonly QuotaService $quotaService)
    {
    }

    public function defaultEmailForStudent(School $school, Student $student): string
    {
        $slug = Str::slug($school->npsn_or_code ?: 'sekolah');
        $nisSlug = Str::slug($student->nis ?: (string) $student->id, '');

        return strtolower("{$nisSlug}.{$slug}@siswa.aplika.id");
    }

    /**
     * @param  Collection<int, Student>  $students
     * @return array{created:int, skipped:int, credentials:array<int, array{nis:string, name:string, email:string, password:string}>}
     */
    public function generateAccounts(School $school, Collection $students, ?string $defaultPassword = null): array
    {
        $eligible = $students
            ->where('status', 'active')
            ->filter(fn (Student $s) => $s->user_id === null)
            ->values();

        if ($eligible->isEmpty()) {
            return ['created' => 0, 'skipped' => $students->count(), 'credentials' => []];
        }

        $this->quotaService->ensureCanAddStudentAccount($school, $eligible->count());

        $credentials = [];
        $created = 0;

        DB::transaction(function () use ($school, $eligible, $defaultPassword, &$credentials, &$created): void {
            foreach ($eligible as $student) {
                $baseEmail = $this->defaultEmailForStudent($school, $student);
                $email = $baseEmail;
                $counter = 1;
                while (User::withoutSchoolScope()->where('email', $email)->exists()) {
                    $email = str_replace('@', ".{$counter}@", $baseEmail);
                    $counter++;
                }

                $plainPassword = filled($defaultPassword) ? (string) $defaultPassword : 'sis-'.Str::lower(Str::random(6));

                $user = User::withoutSchoolScope()->create([
                    'school_id' => $school->id,
                    'name' => $student->full_name,
                    'email' => $email,
                    'password' => $plainPassword,
                    'role' => UserRole::Student,
                    'is_active' => true,
                    'must_change_password' => true,
                ]);

                $student->update(['user_id' => $user->id]);

                $credentials[] = [
                    'nis' => $student->nis,
                    'name' => $student->full_name,
                    'email' => $email,
                    'password' => $plainPassword,
                ];
                $created++;
            }
        });

        return [
            'created' => $created,
            'skipped' => $students->count() - $created,
            'credentials' => $credentials,
        ];
    }

    /**
     * Automatically deactivate linked student portal account when student leaves/graduates,
     * freeing up quota slot for new cohorts while preserving all archives.
     */
    public function syncAccountWithStudentStatus(Student $student): void
    {
        if (! $student->user_id) {
            return;
        }

        $user = User::withoutSchoolScope()->find($student->user_id);
        if ($user === null || $user->role !== UserRole::Student) {
            return;
        }

        if ($student->status !== 'active' && $user->is_active) {
            $user->update(['is_active' => false]);
        }
    }
}
