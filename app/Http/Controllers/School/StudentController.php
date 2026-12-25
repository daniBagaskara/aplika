<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\AcademicClass;
use App\Models\SchoolUnit;
use App\Models\Student;
use App\Services\ProfilePhotoService;
use App\Services\QuotaService;
use App\Services\StudentAccountService;
use App\Services\StudentSpreadsheetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StudentController extends Controller
{
    public function index(Request $request, QuotaService $quotaService): View
    {
        $school = $request->user()->school->load('plan');
        $cohortYear = $request->string('cohort_year')->trim()->toString() ?: null;
        $classId = $request->integer('class_id') ?: null;
        $statusFilter = $request->string('status')->trim()->toString() ?: null;

        $query = Student::query()
            ->with(['academicClass', 'user'])
            ->latest();

        if ($cohortYear) {
            $query->where('cohort_year', $cohortYear);
        }
        if ($classId) {
            $query->where('class_id', $classId);
        }
        if ($statusFilter) {
            $query->where('status', $statusFilter);
        }

        $students = $query->get();
        $classes = AcademicClass::query()->orderBy('level')->orderBy('name')->get();
        $cohorts = Student::query()->whereNotNull('cohort_year')->distinct()->orderByDesc('cohort_year')->pluck('cohort_year');
        $usage = $quotaService->usageSummary($school);

        return view('school.students.index', compact(
            'school',
            'students',
            'classes',
            'cohorts',
            'usage',
            'cohortYear',
            'classId',
            'statusFilter'
        ));
    }

    public function create(Request $request, QuotaService $quotaService): View
    {
        Gate::authorize('create', Student::class);

        $school = $request->user()->school->load('plan');
        $classes = AcademicClass::query()->orderBy('level')->orderBy('name')->get();
        $units = SchoolUnit::query()->orderBy('name')->get();
        $usage = $quotaService->usageSummary($school);

        return view('school.students.create', compact('school', 'classes', 'units', 'usage'));
    }

    public function show(Student $student): View
    {
        Gate::authorize('view', $student);
        $student->load(['academicClass', 'unit', 'user']);

        return view('school.students.show', compact('student'));
    }

    public function store(Request $request, QuotaService $quotaService, ProfilePhotoService $photos): RedirectResponse
    {
        Gate::authorize('create', Student::class);

        $school = $request->user()->school->load('plan');
        $status = (string) $request->input('status', 'active');

        if ($status === 'active') {
            $quotaService->ensureCanAddStudent($school);
        }

        $validated = $request->validate([
            'unit_id' => [
                'nullable',
                Rule::exists('school_units', 'id')->where('school_id', $school->id),
            ],
            'class_id' => [
                'nullable',
                Rule::exists('academic_classes', 'id')->where('school_id', $school->id),
            ],
            'cohort_year' => ['nullable', 'string', 'max:10'],
            'nis' => [
                'required',
                'string',
                'max:40',
                Rule::unique('students', 'nis')->where('school_id', $school->id),
            ],
            'nisn' => ['nullable', 'string', 'max:30'],
            'exam_number' => ['nullable', 'string', 'max:40'],
            'full_name' => ['required', 'string', 'max:150'],
            'gender' => ['required', Rule::in(['L', 'P'])],
            'birth_place' => ['nullable', 'string', 'max:100'],
            'birth_date' => ['nullable', 'date'],
            'parent_name' => ['nullable', 'string', 'max:150'],
            'parent_phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:1000'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'status' => ['nullable', Rule::in(['active', 'graduated', 'moved', 'inactive'])],
        ]);

        if (empty($validated['cohort_year']) && ! empty($validated['class_id'])) {
            $validated['cohort_year'] = AcademicClass::query()->find($validated['class_id'])?->cohort_year;
        }

        $payload = collect($validated)->except('photo')->all();
        if ($request->hasFile('photo')) {
            $payload['photo_path'] = $photos->storeUploadedPhoto($request->file('photo'), "student-photos/{$school->id}");
        }

        Student::query()->create([
            ...$payload,
            'school_id' => $school->id,
            'status' => $validated['status'] ?? 'active',
        ]);

        return redirect()
            ->route('school.students.index')
            ->with('success', "Siswa {$validated['full_name']} disimpan.");
    }

    public function edit(Request $request, Student $student): View
    {
        Gate::authorize('update', $student);

        $school = $request->user()->school->load('plan');
        $classes = AcademicClass::query()->orderBy('level')->orderBy('name')->get();
        $units = SchoolUnit::query()->orderBy('name')->get();

        return view('school.students.edit', compact('school', 'student', 'classes', 'units'));
    }

    public function update(
        Request $request,
        Student $student,
        QuotaService $quotaService,
        StudentAccountService $accountService,
        ProfilePhotoService $photos
    ): RedirectResponse {
        Gate::authorize('update', $student);

        $school = $request->user()->school->load('plan');
        $newStatus = (string) $request->input('status', $student->status);

        if ($student->status !== 'active' && $newStatus === 'active') {
            $quotaService->ensureCanAddStudent($school);
        }

        $validated = $request->validate([
            'unit_id' => [
                'nullable',
                Rule::exists('school_units', 'id')->where('school_id', $school->id),
            ],
            'class_id' => [
                'nullable',
                Rule::exists('academic_classes', 'id')->where('school_id', $school->id),
            ],
            'cohort_year' => ['nullable', 'string', 'max:10'],
            'nis' => [
                'required',
                'string',
                'max:40',
                Rule::unique('students', 'nis')->where('school_id', $school->id)->ignore($student->id),
            ],
            'nisn' => ['nullable', 'string', 'max:30'],
            'exam_number' => ['nullable', 'string', 'max:40'],
            'full_name' => ['required', 'string', 'max:150'],
            'gender' => ['required', Rule::in(['L', 'P'])],
            'birth_place' => ['nullable', 'string', 'max:100'],
            'birth_date' => ['nullable', 'date'],
            'parent_name' => ['nullable', 'string', 'max:150'],
            'parent_phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:1000'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_photo' => ['nullable', 'boolean'],
            'status' => ['required', Rule::in(['active', 'graduated', 'moved', 'inactive'])],
        ]);

        $payload = collect($validated)->except(['photo', 'remove_photo'])->all();
        if ($request->boolean('remove_photo') && ! empty($student->photo_path)) {
            $photos->delete($student->photo_path);
            $payload['photo_path'] = null;
        }
        if ($request->hasFile('photo')) {
            $photos->delete($student->photo_path);
            $payload['photo_path'] = $photos->storeUploadedPhoto($request->file('photo'), "student-photos/{$school->id}");
        }

        $student->update($payload);
        $accountService->syncAccountWithStudentStatus($student->fresh());

        return redirect()
            ->route('school.students.index')
            ->with('success', "Siswa {$student->full_name} diperbarui.");
    }

    public function photo(Student $student, ProfilePhotoService $photos): StreamedResponse
    {
        Gate::authorize('view', $student);

        return $photos->response($student->photo_path);
    }

    public function destroy(Student $student, ProfilePhotoService $photos): RedirectResponse
    {
        Gate::authorize('delete', $student);

        $name = $student->full_name;
        $photos->delete($student->photo_path);
        $student->delete();

        return redirect()
            ->route('school.students.index')
            ->with('success', "Siswa {$name} dihapus.");
    }

    public function export(Request $request, StudentSpreadsheetService $spreadsheet): BinaryFileResponse
    {
        Gate::authorize('viewAny', Student::class);

        $school = $request->user()->school;
        $format = (string) $request->query('format', 'xlsx');

        return $spreadsheet->export($school, $format);
    }

    public function downloadTemplate(Request $request, StudentSpreadsheetService $spreadsheet): BinaryFileResponse
    {
        Gate::authorize('create', Student::class);

        $format = (string) $request->query('format', 'xlsx');

        return $spreadsheet->downloadTemplate($format);
    }

    public function importForm(Request $request, QuotaService $quotaService): View
    {
        Gate::authorize('create', Student::class);

        $school = $request->user()->school->load('plan');
        $usage = $quotaService->usageSummary($school);

        return view('school.students.import', compact('school', 'usage'));
    }

    public function import(Request $request, StudentSpreadsheetService $spreadsheet): RedirectResponse
    {
        Gate::authorize('create', Student::class);

        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,csv,txt', 'max:5120'],
        ], [
            'file.required' => 'Pilih berkas Excel (.xlsx) atau CSV untuk diimpor.',
            'file.mimes' => 'Format berkas harus .xlsx atau .csv.',
        ]);

        $school = $request->user()->school->load('plan');
        $result = $spreadsheet->import($school, $request->file('file'));

        $message = "Impor selesai: {$result['created']} ditambah, {$result['updated']} diperbarui";
        if ($result['skipped'] > 0) {
            $message .= ", {$result['skipped']} dilewati";
        }
        $message .= '.';

        return redirect()
            ->route('school.students.import.form')
            ->with('success', $message)
            ->with('import_errors', $result['errors']);
    }

    public function promotionForm(Request $request): View
    {
        Gate::authorize('create', Student::class);

        $school = $request->user()->school;
        $classes = AcademicClass::query()->orderBy('level')->orderBy('name')->get();
        $sourceClassId = $request->integer('source_class_id') ?: null;

        $studentsQuery = Student::query()
            ->with('academicClass')
            ->where('status', 'active')
            ->orderBy('full_name');

        if ($sourceClassId !== null) {
            $studentsQuery->where('class_id', $sourceClassId);
        }

        $students = $studentsQuery->get();

        return view('school.students.promotion', compact('school', 'classes', 'students', 'sourceClassId'));
    }

    public function promote(Request $request, StudentAccountService $accountService): RedirectResponse
    {
        Gate::authorize('create', Student::class);

        $school = $request->user()->school;

        $validated = $request->validate([
            'action' => ['required', Rule::in(['move_class', 'graduate'])],
            'target_class_id' => [
                'nullable',
                'required_if:action,move_class',
                Rule::exists('academic_classes', 'id')->where('school_id', $school->id),
            ],
            'student_ids' => ['required', 'array', 'min:1'],
            'student_ids.*' => [
                'integer',
                Rule::exists('students', 'id')->where('school_id', $school->id),
            ],
        ], [
            'student_ids.required' => 'Pilih minimal satu siswa.',
            'target_class_id.required_if' => 'Pilih rombel tujuan.',
        ]);

        $count = DB::transaction(function () use ($validated, $accountService): int {
            $students = Student::query()->whereIn('id', $validated['student_ids'])->get();

            if ($validated['action'] === 'graduate') {
                foreach ($students as $student) {
                    $student->update(['status' => 'graduated']);
                    $accountService->syncAccountWithStudentStatus($student);
                }

                return $students->count();
            }

            return Student::query()
                ->whereIn('id', $validated['student_ids'])
                ->update(['class_id' => $validated['target_class_id']]);
        });

        $label = $validated['action'] === 'graduate'
            ? "{$count} siswa diluluskan & akun portal dinonaktifkan (arsip tetap aman)."
            : "{$count} siswa dipindahkan ke rombel tujuan.";

        return redirect()
            ->route('school.students.promotion.form')
            ->with('success', $label);
    }
}
