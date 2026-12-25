<?php

namespace App\Services;

use App\Models\AcademicClass;
use App\Models\PpdbApplicant;
use App\Models\PpdbDocument;
use App\Models\School;
use App\Models\Student;
use DomainException;
use Illuminate\Support\Facades\DB;

class PpdbConversionService
{
    public function __construct(
        private readonly QuotaService $quotaService,
        private readonly ProfilePhotoService $photoService
    ) {
    }

    public function generateRegistrationCode(School $school): string
    {
        $prefix = 'PPDB-'.now()->format('Y').'-';
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $maxIndex = strlen($alphabet) - 1;

        do {
            $random = '';
            for ($i = 0; $i < 8; $i++) {
                $random .= $alphabet[random_int(0, $maxIndex)];
            }
            $candidate = $prefix.$random;
            $exists = PpdbApplicant::withoutSchoolScope()
                ->where('school_id', $school->id)
                ->where('registration_code', $candidate)
                ->exists();
        } while ($exists);

        return $candidate;
    }

    public function generateStudentNis(School $school): string
    {
        $prefix = now()->format('Y');
        $seq = Student::withoutSchoolScope()
            ->where('school_id', $school->id)
            ->count() + 1;

        do {
            $candidate = $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
            $exists = Student::withoutSchoolScope()
                ->where('school_id', $school->id)
                ->where('nis', $candidate)
                ->exists();
            $seq++;
        } while ($exists);

        return $candidate;
    }

    public function convertToStudent(
        PpdbApplicant $applicant,
        ?int $classId = null,
        ?string $customNis = null
    ): Student {
        if ($applicant->admission_status !== PpdbApplicant::ADMISSION_ACCEPTED) {
            throw new DomainException('Hanya pendaftar dengan status Diterima yang dapat dikonversi menjadi siswa aktif.');
        }

        if ($applicant->converted_student_id !== null) {
            throw new DomainException('Pendaftar ini sudah pernah dikonversi menjadi siswa aktif.');
        }

        /** @var School $school */
        $school = School::query()->with('plan')->findOrFail($applicant->school_id);

        if ($classId !== null) {
            $validClass = AcademicClass::withoutSchoolScope()
                ->where('school_id', $school->id)
                ->where('id', $classId)
                ->exists();

            if (! $validClass) {
                throw new DomainException('Rombel tujuan tidak valid untuk sekolah ini.');
            }
        }

        $this->quotaService->ensureCanAddStudent($school);

        $nis = trim((string) $customNis) !== ''
            ? trim((string) $customNis)
            : $this->generateStudentNis($school);

        return DB::transaction(function () use ($applicant, $school, $classId, $nis): Student {
            $copiedPhotoPath = null;
            $ppdbPhoto = PpdbDocument::withoutSchoolScope()
                ->where('ppdb_applicant_id', $applicant->id)
                ->where('document_type', PpdbDocument::TYPE_PHOTO)
                ->first();

            if ($ppdbPhoto && in_array($ppdbPhoto->mime_type, ['image/jpeg', 'image/png', 'image/webp'], true)) {
                $copiedPhotoPath = $this->photoService->storeFromLocalPath(
                    $ppdbPhoto->file_path,
                    "student-photos/{$school->id}"
                );
            }

            $student = Student::withoutSchoolScope()->create([
                'school_id' => $school->id,
                'class_id' => $classId,
                'nis' => $nis,
                'nisn' => $applicant->nisn ?: null,
                'full_name' => $applicant->full_name,
                'gender' => $applicant->gender,
                'birth_place' => $applicant->birth_place ?: null,
                'birth_date' => $applicant->birth_date?->toDateString(),
                'parent_name' => $applicant->parent_name,
                'parent_phone' => $applicant->parent_phone,
                'address' => $applicant->address,
                'photo_path' => $copiedPhotoPath,
                'status' => 'active',
            ]);

            $applicant->update([
                'converted_student_id' => $student->id,
            ]);

            return $student;
        });
    }
}
