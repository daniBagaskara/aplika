<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\PpdbApplicant;
use App\Models\PpdbDocument;
use App\Models\PpdbWave;
use App\Models\School;
use App\Services\PpdbConversionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PublicPpdbController extends Controller
{
    private const ALLOWED_SERVED_MIMES = [
        'application/pdf',
        'image/jpeg',
        'image/png',
    ];

    public function showForm(string $token): View
    {
        $school = $this->resolveActivePpdbSchool($token);
        $waves = $school->hasFeature('ppdb_multi_wave_stats')
            ? PpdbWave::withoutSchoolScope()->where('school_id', $school->id)->where('is_active', true)->orderBy('id')->get()
            : collect();
        $documentTypes = PpdbDocument::typeDefinitions();

        return view('public.ppdb.form', compact('school', 'waves', 'documentTypes'));
    }

    public function store(Request $request, string $token, PpdbConversionService $ppdbService): RedirectResponse
    {
        $school = $this->resolveActivePpdbSchool($token);

        // Simple anti-bot honeypot: real users leave this hidden field blank
        if ($request->filled('website_url')) {
            return redirect()
                ->route('ppdb.public.form', $school->ppdb_token)
                ->withErrors(['full_name' => 'Permintaan pendaftaran tidak dapat diproses.']);
        }

        $hasMultiWave = $school->hasFeature('ppdb_multi_wave_stats');
        $documentTypes = PpdbDocument::typeDefinitions();

        $rules = [
            'full_name' => ['required', 'string', 'max:150'],
            'nisn' => ['nullable', 'string', 'max:20'],
            'nik' => ['nullable', 'string', 'max:25'],
            'birth_place' => ['nullable', 'string', 'max:100'],
            'birth_date' => ['nullable', 'date'],
            'gender' => ['required', Rule::in(['L', 'P'])],
            'religion' => ['nullable', 'string', 'max:30'],
            'origin_school' => ['nullable', 'string', 'max:150'],
            'father_name' => ['nullable', 'string', 'max:150'],
            'mother_name' => ['nullable', 'string', 'max:150'],
            'parent_name' => ['required', 'string', 'max:150'],
            'parent_phone' => ['required', 'string', 'max:30'],
            'parent_email' => ['nullable', 'email', 'max:150'],
            'parent_occupation' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:1000'],
            'wave_or_track' => ['nullable', 'string', 'max:100'],
            'ppdb_wave_id' => [
                'nullable',
                Rule::exists('ppdb_waves', 'id')->where('school_id', $school->id)->where('is_active', true),
            ],
        ];

        foreach (array_keys($documentTypes) as $docKey) {
            $rules["documents.{$docKey}"] = ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:3072'];
        }

        $validated = $request->validate($rules, [
            'full_name.required' => 'Nama lengkap calon siswa wajib diisi.',
            'gender.required' => 'Jenis kelamin wajib dipilih.',
            'parent_name.required' => 'Nama orang tua/wali wajib diisi.',
            'parent_phone.required' => 'Nomor telepon/WhatsApp orang tua wajib diisi.',
            'documents.*.mimes' => 'Format berkas harus PDF, JPG, JPEG, atau PNG.',
            'documents.*.max' => 'Ukuran setiap berkas maksimal 3 MB.',
        ]);

        $applicant = DB::transaction(function () use ($validated, $school, $hasMultiWave, $ppdbService): ?PpdbApplicant {
            $waveId = null;
            $waveLabel = $school->ppdb_wave_label ?: 'Gelombang Umum';

            if ($hasMultiWave && ! empty($validated['ppdb_wave_id'])) {
                $selectedWave = PpdbWave::withoutSchoolScope()
                    ->where('school_id', $school->id)
                    ->where('is_active', true)
                    ->lockForUpdate()
                    ->findOrFail((int) $validated['ppdb_wave_id']);

                if ($selectedWave->remainingQuota() <= 0) {
                    return null;
                }

                $waveId = $selectedWave->id;
                $waveLabel = $selectedWave->name;
            } elseif ($hasMultiWave && ! empty($validated['wave_or_track'])) {
                $waveLabel = $validated['wave_or_track'];
            }

            return PpdbApplicant::withoutSchoolScope()->create([
                'school_id' => $school->id,
                'registration_code' => $ppdbService->generateRegistrationCode($school),
                'full_name' => $validated['full_name'],
                'nisn' => $validated['nisn'] ?? null,
                'nik' => $validated['nik'] ?? null,
                'birth_place' => $validated['birth_place'] ?? null,
                'birth_date' => $validated['birth_date'] ?? null,
                'gender' => $validated['gender'],
                'religion' => $validated['religion'] ?? null,
                'origin_school' => $validated['origin_school'] ?? null,
                'father_name' => $validated['father_name'] ?? null,
                'mother_name' => $validated['mother_name'] ?? null,
                'parent_name' => $validated['parent_name'],
                'parent_phone' => $validated['parent_phone'],
                'parent_email' => $validated['parent_email'] ?? null,
                'parent_occupation' => $validated['parent_occupation'] ?? null,
                'address' => $validated['address'] ?? null,
                'wave_or_track' => $waveLabel,
                'ppdb_wave_id' => $waveId,
                'document_status' => PpdbApplicant::DOCUMENT_PENDING,
                'payment_status' => PpdbApplicant::PAYMENT_UNPAID,
                'admission_status' => PpdbApplicant::ADMISSION_PENDING,
            ]);
        });

        if (! $applicant) {
            return redirect()
                ->back()
                ->withInput()
                ->withErrors(['ppdb_wave_id' => 'Kuota pendaftaran untuk gelombang yang dipilih sudah penuh.']);
        }

        // Store uploaded documents privately (local disk, not public)
        $this->storeUploadedDocuments($request, $school, $applicant, array_keys($documentTypes));

        // Regenerate session & auto-verify registrant so they can immediately view receipt/status
        $request->session()->regenerate();
        $request->session()->put($this->verifiedSessionKey($school->id), $applicant->id);

        return redirect()
            ->route('ppdb.public.receipt', [$school->ppdb_token, $applicant->registration_code])
            ->with('success', 'Pendaftaran Anda berhasil dikirim. Simpan kode pendaftaran berikut untuk memantau status & melengkapi berkas.');
    }

    public function receipt(Request $request, string $token, string $registrationCode): View|RedirectResponse
    {
        $school = $this->resolveSchoolByToken($token);

        $applicant = PpdbApplicant::withoutSchoolScope()
            ->with('documents')
            ->where('school_id', $school->id)
            ->where('registration_code', strtoupper(trim($registrationCode)))
            ->first();

        $verifiedId = $request->session()->get($this->verifiedSessionKey($school->id));

        if (! $applicant || ! $verifiedId || (int) $verifiedId !== (int) $applicant->id) {
            return redirect()
                ->route('ppdb.public.status', $school->ppdb_token)
                ->withErrors(['registration_code' => 'Untuk menjaga privasi, silakan masukkan kode pendaftaran dan nomor WhatsApp terlebih dahulu untuk membuka bukti pendaftaran.']);
        }

        return view('public.ppdb.receipt', compact('school', 'applicant'));
    }

    public function statusForm(Request $request, string $token): View
    {
        $school = $this->resolveSchoolByToken($token);
        $documentTypes = PpdbDocument::typeDefinitions();
        $verifiedId = $request->session()->get($this->verifiedSessionKey($school->id));
        $applicant = null;

        if ($verifiedId) {
            $applicant = PpdbApplicant::withoutSchoolScope()
                ->with(['documents', 'convertedStudent'])
                ->where('school_id', $school->id)
                ->find($verifiedId);
        }

        return view('public.ppdb.status', compact('school', 'applicant', 'documentTypes'));
    }

    public function checkStatus(Request $request, string $token): RedirectResponse
    {
        $school = $this->resolveSchoolByToken($token);

        $validated = $request->validate([
            'registration_code' => ['required', 'string', 'max:40'],
            'parent_phone' => ['required', 'string', 'max:30'],
        ], [
            'registration_code.required' => 'Masukkan kode pendaftaran Anda.',
            'parent_phone.required' => 'Masukkan nomor telepon / WhatsApp yang didaftarkan.',
        ]);

        $applicant = PpdbApplicant::withoutSchoolScope()
            ->where('school_id', $school->id)
            ->where('registration_code', strtoupper(trim($validated['registration_code'])))
            ->first();

        $inputDigits = $this->normalizePhoneDigits($validated['parent_phone']);
        $storedDigits = $applicant ? $this->normalizePhoneDigits((string) $applicant->parent_phone) : '';

        if (! $applicant || $inputDigits === '' || ! hash_equals($storedDigits, $inputDigits)) {
            return redirect()
                ->back()
                ->withInput()
                ->withErrors(['registration_code' => 'Kombinasi kode pendaftaran dan nomor WhatsApp tidak cocok.']);
        }

        $request->session()->regenerate();
        $request->session()->put($this->verifiedSessionKey($school->id), $applicant->id);

        return redirect()
            ->route('ppdb.public.status', $school->ppdb_token)
            ->with('success', 'Data pendaftaran ditemukan.');
    }

    public function logoutStatus(Request $request, string $token): RedirectResponse
    {
        $school = $this->resolveSchoolByToken($token);
        $request->session()->forget($this->verifiedSessionKey($school->id));
        $request->session()->regenerateToken();

        return redirect()->route('ppdb.public.status', $school->ppdb_token);
    }

    public function uploadDocument(Request $request, string $token): RedirectResponse
    {
        $school = $this->resolveSchoolByToken($token);
        $applicant = $this->resolveVerifiedApplicant($request, $school);

        if (! $school->isOperationalAccessAllowed() || ! $school->ppdb_open) {
            return redirect()
                ->route('ppdb.public.status', $school->ppdb_token)
                ->withErrors(['document_file' => 'Periode PPDB sedang ditutup sehingga berkas baru tidak dapat diunggah.']);
        }

        if ($applicant->admission_status === PpdbApplicant::ADMISSION_REJECTED || $applicant->converted_student_id !== null) {
            return redirect()
                ->route('ppdb.public.status', $school->ppdb_token)
                ->withErrors(['document_file' => 'Status pendaftaran sudah final sehingga berkas tidak dapat diubah lagi.']);
        }

        $allowedTypes = array_keys(PpdbDocument::typeDefinitions());

        $validated = $request->validate([
            'document_type' => ['required', Rule::in($allowedTypes)],
            'document_file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:3072'],
        ], [
            'document_file.required' => 'Pilih berkas yang ingin diunggah.',
            'document_file.mimes' => 'Format berkas harus PDF, JPG, JPEG, atau PNG.',
            'document_file.max' => 'Ukuran berkas maksimal 3 MB.',
        ]);

        $existing = PpdbDocument::withoutSchoolScope()
            ->where('ppdb_applicant_id', $applicant->id)
            ->where('document_type', $validated['document_type'])
            ->first();

        if ($existing && $existing->status === PpdbDocument::STATUS_VERIFIED) {
            return redirect()
                ->route('ppdb.public.status', $school->ppdb_token)
                ->withErrors(['document_file' => 'Berkas yang sudah diverifikasi panitia tidak dapat ditimpa ulang.']);
        }

        $this->saveSingleDocument($school, $applicant, $validated['document_type'], $request->file('document_file'));

        // Reset overall document_status to pending if it was marked revision
        if ($applicant->document_status === PpdbApplicant::DOCUMENT_REVISION) {
            $applicant->update(['document_status' => PpdbApplicant::DOCUMENT_PENDING]);
        }

        return redirect()
            ->route('ppdb.public.status', $school->ppdb_token)
            ->with('success', 'Berkas berhasil diunggah dan menunggu pemeriksaan panitia.');
    }

    public function viewDocument(Request $request, string $token, PpdbDocument $document): StreamedResponse
    {
        $school = $this->resolveSchoolByToken($token);
        $applicant = $this->resolveVerifiedApplicant($request, $school);

        if ((int) $document->school_id !== (int) $school->id || (int) $document->ppdb_applicant_id !== (int) $applicant->id) {
            abort(404);
        }

        if (! Storage::disk('local')->exists($document->file_path)) {
            abort(404);
        }

        $safeMime = in_array($document->mime_type, self::ALLOWED_SERVED_MIMES, true)
            ? $document->mime_type
            : 'application/octet-stream';

        return Storage::disk('local')->response(
            $document->file_path,
            $this->sanitizeFilename($document->original_name),
            [
                'Content-Type' => $safeMime,
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-store',
            ]
        );
    }

    private function storeUploadedDocuments(Request $request, School $school, PpdbApplicant $applicant, array $allowedTypes): void
    {
        foreach ($allowedTypes as $docKey) {
            $file = $request->file("documents.{$docKey}");
            if ($file && $file->isValid()) {
                $this->saveSingleDocument($school, $applicant, $docKey, $file);
            }
        }
    }

    private function saveSingleDocument(School $school, PpdbApplicant $applicant, string $docType, $file): void
    {
        $existing = PpdbDocument::withoutSchoolScope()
            ->where('ppdb_applicant_id', $applicant->id)
            ->where('document_type', $docType)
            ->first();

        if ($existing && Storage::disk('local')->exists($existing->file_path)) {
            Storage::disk('local')->delete($existing->file_path);
        }

        $path = $file->store("ppdb-documents/{$school->id}/{$applicant->id}", 'local');
        $serverMime = $file->getMimeType() ?: 'application/octet-stream';

        PpdbDocument::withoutSchoolScope()->updateOrCreate(
            [
                'ppdb_applicant_id' => $applicant->id,
                'document_type' => $docType,
            ],
            [
                'school_id' => $school->id,
                'original_name' => $this->sanitizeFilename((string) $file->getClientOriginalName()),
                'file_path' => $path,
                'mime_type' => $serverMime,
                'file_size' => (int) $file->getSize(),
                'status' => PpdbDocument::STATUS_PENDING,
                'note' => null,
            ]
        );
    }

    private function resolveVerifiedApplicant(Request $request, School $school): PpdbApplicant
    {
        $verifiedId = $request->session()->get($this->verifiedSessionKey($school->id));
        if (! $verifiedId) {
            abort(403, 'Silakan verifikasi kode pendaftaran dan nomor WhatsApp terlebih dahulu.');
        }

        return PpdbApplicant::withoutSchoolScope()
            ->where('school_id', $school->id)
            ->findOrFail($verifiedId);
    }

    private function verifiedSessionKey(int $schoolId): string
    {
        return "ppdb_verified_applicant_{$schoolId}";
    }

    private function normalizePhoneDigits(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if (str_starts_with($digits, '62')) {
            return '0'.substr($digits, 2);
        }

        return $digits;
    }

    private function sanitizeFilename(string $filename): string
    {
        $base = basename(str_replace('\\', '/', $filename));
        $cleaned = preg_replace('/[^\w.\- ]+/u', '_', $base) ?? 'berkas';
        $cleaned = trim($cleaned, '. ');

        return $cleaned !== '' ? mb_substr($cleaned, 0, 120) : 'berkas';
    }

    private function resolveSchoolByToken(string $token): School
    {
        return School::query()
            ->with('plan')
            ->where('ppdb_token', $token)
            ->firstOrFail();
    }

    private function resolveActivePpdbSchool(string $token): School
    {
        $school = $this->resolveSchoolByToken($token);

        if (! $school->isOperationalAccessAllowed() || ! $school->ppdb_open) {
            abort(403, 'Pendaftaran PPDB untuk sekolah ini sedang ditutup.');
        }

        return $school;
    }
}
