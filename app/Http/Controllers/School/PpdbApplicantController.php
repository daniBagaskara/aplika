<?php

namespace App\Http\Controllers\School;

use App\Exceptions\QuotaExceededException;
use App\Http\Controllers\Controller;
use App\Models\AcademicClass;
use App\Models\PpdbApplicant;
use App\Models\PpdbDocument;
use App\Services\PpdbConversionService;
use Barryvdh\DomPDF\Facade\Pdf;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PpdbApplicantController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', PpdbApplicant::class);

        $school = $request->user()->school->load('plan');
        $canVerification = $school->hasFeature('ppdb_verification_receipt');

        $query = PpdbApplicant::query()
            ->with('convertedStudent')
            ->latest();

        if ($request->filled('admission_status')) {
            $query->where('admission_status', (string) $request->input('admission_status'));
        }

        $applicants = $query->get();

        $summary = [
            'total' => PpdbApplicant::query()->count(),
            'pending' => PpdbApplicant::query()->where('admission_status', PpdbApplicant::ADMISSION_PENDING)->count(),
            'accepted' => PpdbApplicant::query()->where('admission_status', PpdbApplicant::ADMISSION_ACCEPTED)->count(),
            'converted' => PpdbApplicant::query()->whereNotNull('converted_student_id')->count(),
        ];

        return view('school.ppdb.index', compact('school', 'applicants', 'canVerification', 'summary'));
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', PpdbApplicant::class);
        $school = $request->user()->school->load('plan');

        return view('school.ppdb.create', compact('school'));
    }

    public function store(Request $request, PpdbConversionService $ppdbService): RedirectResponse
    {
        Gate::authorize('create', PpdbApplicant::class);
        $school = $request->user()->school->load('plan');

        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:150'],
            'birth_date' => ['nullable', 'date'],
            'gender' => ['required', Rule::in(['L', 'P'])],
            'parent_name' => ['required', 'string', 'max:150'],
            'parent_phone' => ['required', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:1000'],
            'wave_or_track' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $applicant = PpdbApplicant::query()->create([
            ...$validated,
            'school_id' => $school->id,
            'registration_code' => $ppdbService->generateRegistrationCode($school),
            'wave_or_track' => $validated['wave_or_track'] ?? ($school->ppdb_wave_label ?: 'Gelombang Umum'),
            'document_status' => PpdbApplicant::DOCUMENT_PENDING,
            'payment_status' => PpdbApplicant::PAYMENT_UNPAID,
            'admission_status' => PpdbApplicant::ADMISSION_PENDING,
        ]);

        return redirect()
            ->route('school.ppdb.show', $applicant)
            ->with('success', "Pendaftar {$applicant->full_name} berhasil dicatat dengan kode {$applicant->registration_code}.");
    }

    public function show(Request $request, PpdbApplicant $ppdbApplicant): View
    {
        Gate::authorize('view', $ppdbApplicant);

        $school = $request->user()->school->load('plan');
        $canVerification = $school->hasFeature('ppdb_verification_receipt');
        $classes = AcademicClass::query()->orderBy('level')->orderBy('name')->get();
        $ppdbApplicant->load(['convertedStudent.academicClass', 'documents']);
        $documentTypes = PpdbDocument::typeDefinitions();

        return view('school.ppdb.show', [
            'school' => $school,
            'applicant' => $ppdbApplicant,
            'canVerification' => $canVerification,
            'classes' => $classes,
            'documentTypes' => $documentTypes,
        ]);
    }

    public function viewDocument(PpdbApplicant $ppdbApplicant, PpdbDocument $document): StreamedResponse
    {
        Gate::authorize('view', $ppdbApplicant);

        if ((int) $document->ppdb_applicant_id !== (int) $ppdbApplicant->id || (int) $document->school_id !== (int) $ppdbApplicant->school_id) {
            abort(404);
        }

        if (! Storage::disk('local')->exists($document->file_path)) {
            abort(404);
        }

        $safeMime = in_array($document->mime_type, ['application/pdf', 'image/jpeg', 'image/png'], true)
            ? $document->mime_type
            : 'application/octet-stream';

        $safeName = trim(preg_replace('/[^\w.\- ]+/u', '_', basename(str_replace('\\', '/', $document->original_name))) ?? 'berkas', '. ');

        return Storage::disk('local')->response($document->file_path, $safeName !== '' ? $safeName : 'berkas', [
            'Content-Type' => $safeMime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function verifyDocument(Request $request, PpdbApplicant $ppdbApplicant, PpdbDocument $document): RedirectResponse
    {
        Gate::authorize('update', $ppdbApplicant);

        if ((int) $document->ppdb_applicant_id !== (int) $ppdbApplicant->id || (int) $document->school_id !== (int) $ppdbApplicant->school_id) {
            abort(404);
        }

        $validated = $request->validate([
            'status' => ['required', Rule::in([
                PpdbDocument::STATUS_PENDING,
                PpdbDocument::STATUS_VERIFIED,
                PpdbDocument::STATUS_REVISION,
            ])],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $document->update($validated);

        return redirect()
            ->route('school.ppdb.show', $ppdbApplicant)
            ->with('success', "Status berkas {$document->typeLabel()} diperbarui menjadi {$document->statusLabel()}.");
    }

    public function edit(Request $request, PpdbApplicant $ppdbApplicant): View
    {
        Gate::authorize('update', $ppdbApplicant);

        $school = $request->user()->school->load('plan');
        $canVerification = $school->hasFeature('ppdb_verification_receipt');

        return view('school.ppdb.edit', [
            'school' => $school,
            'applicant' => $ppdbApplicant,
            'canVerification' => $canVerification,
        ]);
    }

    public function update(Request $request, PpdbApplicant $ppdbApplicant): RedirectResponse
    {
        Gate::authorize('update', $ppdbApplicant);

        $school = $request->user()->school->load('plan');
        $canVerification = $school->hasFeature('ppdb_verification_receipt');

        $rules = [
            'full_name' => ['required', 'string', 'max:150'],
            'birth_date' => ['nullable', 'date'],
            'gender' => ['required', Rule::in(['L', 'P'])],
            'parent_name' => ['required', 'string', 'max:150'],
            'parent_phone' => ['required', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:1000'],
            'wave_or_track' => ['nullable', 'string', 'max:100'],
            'admission_status' => ['required', Rule::in([
                PpdbApplicant::ADMISSION_PENDING,
                PpdbApplicant::ADMISSION_ACCEPTED,
                PpdbApplicant::ADMISSION_REJECTED,
            ])],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];

        if ($canVerification) {
            $rules['document_status'] = ['required', Rule::in([
                PpdbApplicant::DOCUMENT_PENDING,
                PpdbApplicant::DOCUMENT_VERIFIED,
                PpdbApplicant::DOCUMENT_REVISION,
            ])];
            $rules['payment_status'] = ['required', Rule::in([
                PpdbApplicant::PAYMENT_UNPAID,
                PpdbApplicant::PAYMENT_PAID,
            ])];
        }

        $validated = $request->validate($rules);

        if (! $canVerification) {
            unset($validated['document_status'], $validated['payment_status']);
        }

        $ppdbApplicant->update($validated);

        return redirect()
            ->route('school.ppdb.show', $ppdbApplicant)
            ->with('success', "Data pendaftar {$ppdbApplicant->full_name} berhasil diperbarui.");
    }

    public function convert(
        Request $request,
        PpdbApplicant $ppdbApplicant,
        PpdbConversionService $ppdbService
    ): RedirectResponse {
        Gate::authorize('update', $ppdbApplicant);
        $school = $request->user()->school;

        $validated = $request->validate([
            'class_id' => [
                'nullable',
                Rule::exists('academic_classes', 'id')->where('school_id', $school->id),
            ],
            'nis' => [
                'nullable',
                'string',
                'max:40',
                Rule::unique('students', 'nis')->where('school_id', $school->id),
            ],
        ], [
            'nis.unique' => 'NIS tersebut sudah digunakan siswa lain di sekolah ini.',
        ]);

        try {
            $student = $ppdbService->convertToStudent(
                applicant: $ppdbApplicant,
                classId: ! empty($validated['class_id']) ? (int) $validated['class_id'] : null,
                customNis: $validated['nis'] ?? null
            );
        } catch (QuotaExceededException $e) {
            throw $e;
        } catch (DomainException $e) {
            return redirect()
                ->back()
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('school.ppdb.show', $ppdbApplicant)
            ->with('success', "Pendaftar {$ppdbApplicant->full_name} berhasil dikonversi menjadi siswa aktif (NIS: {$student->nis}).");
    }

    public function receiptPdf(Request $request, PpdbApplicant $ppdbApplicant): Response
    {
        Gate::authorize('view', $ppdbApplicant);

        $school = $request->user()->school->load('plan');
        $ppdbApplicant->load('documents');
        $photoDoc = $ppdbApplicant->documents->firstWhere('document_type', PpdbDocument::TYPE_PHOTO);
        $photoDataUri = null;
        if ($photoDoc && in_array($photoDoc->mime_type, ['image/jpeg', 'image/png', 'image/webp'], true) && Storage::disk('local')->exists($photoDoc->file_path)) {
            $photoDataUri = 'data:'.$photoDoc->mime_type.';base64,'.base64_encode(Storage::disk('local')->get($photoDoc->file_path));
        }

        $pdf = Pdf::loadView('school.ppdb.receipt-pdf', [
            'school' => $school,
            'applicant' => $ppdbApplicant,
            'logoDataUri' => $school->logoBase64DataUri(),
            'photoDataUri' => $photoDataUri,
        ])->setPaper('a4', 'portrait');

        return $pdf->stream("bukti-ppdb-{$ppdbApplicant->registration_code}.pdf");
    }

    public function destroy(PpdbApplicant $ppdbApplicant): RedirectResponse
    {
        Gate::authorize('delete', $ppdbApplicant);

        $name = $ppdbApplicant->full_name;
        $folder = "ppdb-documents/{$ppdbApplicant->school_id}/{$ppdbApplicant->id}";

        $ppdbApplicant->delete();

        if (Storage::disk('local')->exists($folder)) {
            Storage::disk('local')->deleteDirectory($folder);
        }

        return redirect()
            ->route('school.ppdb.index')
            ->with('success', "Data pendaftar {$name} dan berkas terkait berhasil dihapus.");
    }
}
