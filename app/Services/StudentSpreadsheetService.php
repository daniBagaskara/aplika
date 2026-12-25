<?php

namespace App\Services;

use App\Models\AcademicClass;
use App\Models\School;
use App\Models\Student;
use DateTimeInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use OpenSpout\Writer\CSV\Writer as CsvWriter;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class StudentSpreadsheetService
{
    private const HEADERS = [
        'nis',
        'nisn',
        'full_name',
        'gender',
        'class_name',
        'birth_place',
        'birth_date',
        'parent_name',
        'parent_phone',
        'address',
        'status',
    ];

    public function __construct(
        private readonly QuotaService $quotaService
    ) {
    }

    public function export(School $school, string $format = 'xlsx'): BinaryFileResponse
    {
        $format = strtolower($format) === 'csv' ? 'csv' : 'xlsx';
        $filename = 'data-siswa-'.$school->npsn_or_code.'-'.now()->format('Ymd-His').'.'.$format;
        $tempPath = $this->tempFilePath($format);

        $writer = $format === 'csv' ? new CsvWriter() : new XlsxWriter();
        $writer->openToFile($tempPath);
        $writer->addRow(Row::fromValues(self::HEADERS));

        $students = Student::withoutSchoolScope()
            ->with('academicClass')
            ->where('school_id', $school->id)
            ->orderBy('nis')
            ->get();

        foreach ($students as $student) {
            $writer->addRow(Row::fromValues([
                $this->safeCell($student->nis),
                $this->safeCell($student->nisn ?? ''),
                $this->safeCell($student->full_name),
                $this->safeCell($student->gender),
                $this->safeCell($student->academicClass?->name ?? ''),
                $this->safeCell($student->birth_place ?? ''),
                $this->safeCell($student->birth_date?->format('Y-m-d') ?? ''),
                $this->safeCell($student->parent_name ?? ''),
                $this->safeCell($student->parent_phone ?? ''),
                $this->safeCell($student->address ?? ''),
                $this->safeCell($student->status),
            ]));
        }

        $writer->close();

        return response()->download($tempPath, $filename)->deleteFileAfterSend(true);
    }

    private function safeCell(string $value): string
    {
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }

    public function downloadTemplate(string $format = 'xlsx'): BinaryFileResponse
    {
        $format = strtolower($format) === 'csv' ? 'csv' : 'xlsx';
        $filename = 'template-impor-siswa-aplika.'.$format;
        $tempPath = $this->tempFilePath($format);

        $writer = $format === 'csv' ? new CsvWriter() : new XlsxWriter();
        $writer->openToFile($tempPath);
        $writer->addRow(Row::fromValues(self::HEADERS));
        $writer->addRow(Row::fromValues([
            '2026001',
            '0012345678',
            'Ahmad Fauzan',
            'L',
            '1A',
            'Jakarta',
            '2019-05-14',
            'Budi Santoso',
            '081234567890',
            'Jl. Merdeka No. 10',
            'active',
        ]));
        $writer->close();

        return response()->download($tempPath, $filename)->deleteFileAfterSend(true);
    }

    /**
     * @return array{created:int, updated:int, skipped:int, errors:array<int, string>}
     */
    public function import(School $school, UploadedFile $file): array
    {
        $ext = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'xlsx');
        $reader = $ext === 'csv' ? new CsvReader() : new XlsxReader();
        $reader->open($file->getRealPath());

        $rows = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $rows[] = $row->toArray();
            }
            break; // First sheet only
        }
        $reader->close();

        if (count($rows) < 2) {
            return ['created' => 0, 'updated' => 0, 'skipped' => 0, 'errors' => ['Berkas tidak berisi data siswa (minimal 1 baris header dan 1 baris data).']];
        }

        $headerMap = [];
        foreach ($rows[0] as $idx => $rawHeader) {
            $normalized = strtolower(trim((string) $rawHeader));
            $normalized = str_replace([' ', '-'], '_', $normalized);
            $headerMap[$this->mapHeaderAlias($normalized)] = $idx;
        }

        foreach (['nis', 'full_name', 'gender'] as $requiredCol) {
            if (! array_key_exists($requiredCol, $headerMap)) {
                return ['created' => 0, 'updated' => 0, 'skipped' => 0, 'errors' => ["Kolom wajib '{$requiredCol}' tidak ditemukan pada header berkas."]];
            }
        }

        $classesByName = AcademicClass::withoutSchoolScope()
            ->where('school_id', $school->id)
            ->get()
            ->keyBy(fn (AcademicClass $c) => strtolower(trim($c->name)));

        $existingStudents = Student::withoutSchoolScope()
            ->where('school_id', $school->id)
            ->get()
            ->keyBy('nis');

        $prepared = [];
        $errors = [];
        $skipped = 0;
        $newActiveDelta = 0;
        $seenNis = [];

        foreach (array_slice($rows, 1) as $rowOffset => $cells) {
            $lineNo = $rowOffset + 2;
            $nis = trim((string) ($cells[$headerMap['nis']] ?? ''));
            $fullName = trim((string) ($cells[$headerMap['full_name']] ?? ''));
            $rawGender = strtoupper(trim((string) ($cells[$headerMap['gender']] ?? '')));

            if ($nis === '' && $fullName === '') {
                continue;
            }

            if ($nis === '' || $fullName === '') {
                $errors[] = "Baris {$lineNo}: NIS dan nama lengkap wajib diisi.";
                $skipped++;
                continue;
            }

            $gender = match ($rawGender) {
                'L', 'LAKI-LAKI', 'M' => 'L',
                'P', 'PEREMPUAN', 'F' => 'P',
                default => null,
            };

            if ($gender === null) {
                $errors[] = "Baris {$lineNo}: Jenis kelamin '{$rawGender}' tidak valid (gunakan L atau P).";
                $skipped++;
                continue;
            }

            $rawStatus = strtolower(trim((string) ($cells[$headerMap['status'] ?? -1] ?? 'active')));
            $status = in_array($rawStatus, ['active', 'graduated', 'moved', 'inactive'], true) ? $rawStatus : 'active';

            $classId = null;
            if (isset($headerMap['class_name'])) {
                $className = strtolower(trim((string) ($cells[$headerMap['class_name']] ?? '')));
                if ($className !== '' && $classesByName->has($className)) {
                    $classId = $classesByName->get($className)->id;
                }
            }

            $birthDate = $this->parseBirthDate($cells[$headerMap['birth_date'] ?? -1] ?? null);

            $existing = $existingStudents->get($nis);
            if ($status === 'active' && ! isset($seenNis[$nis])) {
                if ($existing === null || $existing->status !== 'active') {
                    $newActiveDelta++;
                }
            }
            $seenNis[$nis] = true;

            $prepared[] = [
                'nis' => $nis,
                'nisn' => $this->nullableString($cells[$headerMap['nisn'] ?? -1] ?? null),
                'full_name' => $fullName,
                'gender' => $gender,
                'class_id' => $classId,
                'birth_place' => $this->nullableString($cells[$headerMap['birth_place'] ?? -1] ?? null),
                'birth_date' => $birthDate,
                'parent_name' => $this->nullableString($cells[$headerMap['parent_name'] ?? -1] ?? null),
                'parent_phone' => $this->nullableString($cells[$headerMap['parent_phone'] ?? -1] ?? null),
                'address' => $this->nullableString($cells[$headerMap['address'] ?? -1] ?? null),
                'status' => $status,
            ];
        }

        if ($newActiveDelta > 0) {
            $this->quotaService->ensureCanAddStudent($school, $newActiveDelta);
        }

        $created = 0;
        $updated = 0;

        DB::transaction(function () use ($school, $prepared, $existingStudents, &$created, &$updated): void {
            foreach ($prepared as $item) {
                $exists = $existingStudents->has($item['nis']);
                Student::withoutSchoolScope()->updateOrCreate(
                    [
                        'school_id' => $school->id,
                        'nis' => $item['nis'],
                    ],
                    $item
                );

                if ($exists) {
                    $updated++;
                } else {
                    $created++;
                }
            }
        });

        return [
            'created' => $created,
            'updated' => $updated,
            'skipped' => $skipped,
            'errors' => $errors,
        ];
    }

    private function mapHeaderAlias(string $header): string
    {
        return match ($header) {
            'nama', 'nama_lengkap' => 'full_name',
            'jk', 'jenis_kelamin', 'kelamin' => 'gender',
            'rombel', 'kelas' => 'class_name',
            'tempat_lahir' => 'birth_place',
            'tanggal_lahir', 'tgl_lahir' => 'birth_date',
            'nama_orang_tua', 'orang_tua', 'wali' => 'parent_name',
            'no_hp', 'telepon', 'hp_orang_tua' => 'parent_phone',
            'alamat' => 'address',
            default => $header,
        };
    }

    private function nullableString(mixed $value): ?string
    {
        $trimmed = trim((string) ($value ?? ''));

        return $trimmed !== '' ? $trimmed : null;
    }

    private function parseBirthDate(mixed $value): ?string
    {
        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        $str = trim((string) ($value ?? ''));
        if ($str === '') {
            return null;
        }

        try {
            return Carbon::parse($str)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }

    private function tempFilePath(string $extension): string
    {
        $dir = storage_path('app/temp');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        return $dir.DIRECTORY_SEPARATOR.'aplika_'.uniqid('', true).'.'.$extension;
    }
}
