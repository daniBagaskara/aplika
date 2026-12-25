<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\Letter;
use App\Models\LetterTemplate;
use App\Models\School;
use App\Models\Student;
use App\Services\LetterService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LetterController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Letter::class);

        $school = $request->user()->school->load('plan');
        $canArchive = $school->hasFeature('letters_archive');
        $canCustomTemplates = $school->hasFeature('letters_custom_template');

        $query = Letter::query()->with('student')->latest('letter_date')->latest('id');

        if ($canArchive && $request->filled('letter_type')) {
            $query->where('letter_type', (string) $request->input('letter_type'));
        } elseif (! $canArchive) {
            $query->where('letter_type', Letter::TYPE_TEMPLATE_BASED);
        }

        $letters = $query->get();

        return view('school.letters.index', compact('school', 'letters', 'canArchive', 'canCustomTemplates'));
    }

    public function create(Request $request, LetterService $letterService): View
    {
        Gate::authorize('create', Letter::class);

        $school = $request->user()->school->load('plan');
        $canArchive = $school->hasFeature('letters_archive');
        $canCustomSignatory = $school->hasFeature('letter_numbering_signatory');
        $canCustomTemplates = $school->hasFeature('letters_custom_template');

        $templates = $letterService->templates();
        $customTemplates = $canCustomTemplates
            ? LetterTemplate::query()->where('is_active', true)->orderBy('name')->get()
            : collect();

        $selectedTemplate = (string) $request->query('template', 'active_student');
        if (! array_key_exists($selectedTemplate, $templates)) {
            $selectedTemplate = 'active_student';
        }

        $selectedStudent = $request->filled('student_id')
            ? Student::query()->with('academicClass')->find($request->integer('student_id'))
            : null;

        $selectedCustomTemplate = ($canCustomTemplates && $request->filled('custom_template_id'))
            ? LetterTemplate::query()->find($request->integer('custom_template_id'))
            : null;

        $students = Student::query()->with('academicClass')->orderBy('full_name')->get();
        $suggestedNumber = $letterService->generateLetterNumber($school);
        $defaultSubject = $selectedCustomTemplate
            ? $selectedCustomTemplate->default_subject
            : ($templates[$selectedTemplate]['subject'] ?? '');
        $defaultLayout = $selectedCustomTemplate
            ? ($selectedCustomTemplate->layout_type ?: Letter::LAYOUT_OFFICIAL)
            : ($templates[$selectedTemplate]['layout'] ?? Letter::LAYOUT_CERTIFICATE);
        $defaultPurpose = $templates[$selectedTemplate]['default_purpose'] ?? '';
        $defaultSemester = $school->activeTerm()?->semester === 'genap'
            ? 'Genap'
            : (now()->month >= 7 ? 'Ganjil' : 'Genap');
        $defaultBody = $selectedCustomTemplate
            ? $letterService->renderCustomTemplate($selectedCustomTemplate, $school, $selectedStudent)
            : $letterService->buildDefaultBody($selectedTemplate, $school, $selectedStudent, [
                'academic_year' => $school->active_academic_year,
                'semester' => $defaultSemester,
                'purpose' => $defaultPurpose,
            ]);

        return view('school.letters.create', compact(
            'school',
            'canArchive',
            'canCustomSignatory',
            'canCustomTemplates',
            'templates',
            'customTemplates',
            'selectedTemplate',
            'selectedCustomTemplate',
            'selectedStudent',
            'students',
            'suggestedNumber',
            'defaultSubject',
            'defaultLayout',
            'defaultPurpose',
            'defaultSemester',
            'defaultBody'
        ));
    }

    public function preview(Request $request, LetterService $letterService): View
    {
        Gate::authorize('create', Letter::class);

        $school = $request->user()->school->load('plan');
        $student = $request->filled('student_id')
            ? Student::query()->with('academicClass')->where('school_id', $school->id)->find($request->integer('student_id'))
            : null;

        $templateKey = (string) $request->input('template_key', 'active_student');
        $layoutType = $request->input('layout_type') ?: $letterService->layoutForTemplate($templateKey);
        if (! in_array($layoutType, [Letter::LAYOUT_CERTIFICATE, Letter::LAYOUT_OFFICIAL], true)) {
            $layoutType = Letter::LAYOUT_CERTIFICATE;
        }

        $letterDate = $request->filled('letter_date') ? Carbon::parse((string) $request->input('letter_date')) : now();
        $previewCode = 'PRATINJAU-'.$letterDate->year;

        $letter = new Letter([
            'school_id' => $school->id,
            'letter_type' => (string) $request->input('letter_type', Letter::TYPE_TEMPLATE_BASED),
            'layout_type' => $layoutType,
            'paper_size' => strtoupper((string) $request->input('paper_size', Letter::PAPER_A4)) === Letter::PAPER_F4 ? Letter::PAPER_F4 : Letter::PAPER_A4,
            'template_key' => $templateKey,
            'letter_number' => (string) $request->input('letter_number', '001/SK/XII/'.$letterDate->year),
            'letter_date' => $letterDate,
            'subject' => (string) $request->input('subject', 'Surat Keterangan'),
            'attachment_label' => (string) $request->input('attachment_label', '-'),
            'recipient_or_sender' => (string) $request->input('recipient_or_sender', $student?->full_name ?? 'Pihak Terkait'),
            'body_or_file' => (string) $request->input('body_or_file', ''),
            'purpose' => (string) $request->input('purpose', ''),
            'academic_year' => (string) $request->input('academic_year', $school->active_academic_year),
            'semester' => (string) $request->input('semester', now()->month >= 7 ? 'Ganjil' : 'Genap'),
            'signatory_name' => $request->input('signatory_name') ?: $school->signatory_name,
            'signatory_title' => $request->input('signatory_title') ?: ($school->signatory_title ?: 'Kepala Sekolah'),
            'signatory_nip' => $request->input('signatory_nip') ?: $school->signatory_nip,
            'show_photo_box' => $request->boolean('show_photo_box'),
            'show_digital_signature' => $request->boolean('show_digital_signature'),
            'show_cc' => $request->boolean('show_cc'),
            'cc_text' => (string) $request->input('cc_text', ''),
            'show_qr' => $request->boolean('show_qr'),
            'verification_code' => $previewCode,
        ]);
        $letter->setRelation('student', $student);

        $qrDataUri = $letter->show_qr
            ? $letterService->qrCodeDataUri(route('letters.verify', $previewCode))
            : null;

        return view('school.letters.show', [
            'school' => $school,
            'letter' => $letter,
            'isPreview' => true,
            'qrDataUri' => $qrDataUri,
            'logoDataUri' => $school->logoBase64DataUri(),
            'secondaryLogoDataUri' => $school->secondaryLogoBase64DataUri(),
            'signatureDataUri' => $school->signatureBase64DataUri(),
            'stampDataUri' => $school->stampBase64DataUri(),
            'studentPhotoDataUri' => $student?->photoBase64DataUri(),
        ]);
    }

    public function store(Request $request, LetterService $letterService): RedirectResponse
    {
        Gate::authorize('create', Letter::class);

        $school = $request->user()->school->load('plan');
        $canArchive = $school->hasFeature('letters_archive');
        $canCustomSignatory = $school->hasFeature('letter_numbering_signatory');

        $requestedType = (string) $request->input('letter_type', Letter::TYPE_TEMPLATE_BASED);

        if (in_array($requestedType, [Letter::TYPE_INCOMING, Letter::TYPE_OUTGOING], true) && ! $canArchive) {
            abort(403, 'Fitur arsip surat masuk dan surat keluar tersedia mulai Paket Pro.');
        }

        $validated = $request->validate([
            'letter_type' => ['required', Rule::in([
                Letter::TYPE_TEMPLATE_BASED,
                Letter::TYPE_INCOMING,
                Letter::TYPE_OUTGOING,
            ])],
            'layout_type' => ['nullable', Rule::in([Letter::LAYOUT_CERTIFICATE, Letter::LAYOUT_OFFICIAL])],
            'paper_size' => ['nullable', Rule::in([Letter::PAPER_A4, Letter::PAPER_F4])],
            'template_key' => ['nullable', 'string', Rule::in(array_keys($letterService->templates()))],
            'letter_number' => [
                'required',
                'string',
                'max:80',
                Rule::unique('letters', 'letter_number')->where('school_id', $school->id),
            ],
            'letter_date' => ['required', 'date'],
            'subject' => ['required', 'string', 'max:200'],
            'attachment_label' => ['nullable', 'string', 'max:120'],
            'recipient_or_sender' => ['required', 'string', 'max:180'],
            'student_id' => [
                'nullable',
                Rule::exists('students', 'id')->where('school_id', $school->id),
            ],
            'body_or_file' => ['required_if:letter_type,template_based', 'nullable', 'string'],
            'purpose' => ['nullable', 'string', 'max:500'],
            'academic_year' => ['nullable', 'string', 'max:25'],
            'semester' => ['nullable', 'string', 'max:20'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:4096'],
            'signatory_name' => ['nullable', 'string', 'max:150'],
            'signatory_title' => ['nullable', 'string', 'max:100'],
            'signatory_nip' => ['nullable', 'string', 'max:50'],
            'show_photo_box' => ['nullable', 'boolean'],
            'show_digital_signature' => ['nullable', 'boolean'],
            'show_cc' => ['nullable', 'boolean'],
            'cc_text' => ['nullable', 'string', 'max:1000'],
            'show_qr' => ['nullable', 'boolean'],
        ], [
            'letter_number.required' => 'Nomor surat wajib diisi.',
            'letter_number.unique' => 'Nomor surat tersebut sudah digunakan di sekolah ini.',
            'letter_date.required' => 'Tanggal surat wajib diisi.',
            'subject.required' => 'Perihal surat wajib diisi.',
            'recipient_or_sender.required' => 'Tujuan atau pengirim surat wajib diisi.',
            'body_or_file.required_if' => 'Isi surat wajib diisi untuk surat berbasis template.',
        ]);

        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $attachmentPath = $request->file('attachment')->store("letter-attachments/{$school->id}", 'local');
        }

        $templateKey = $validated['letter_type'] === Letter::TYPE_TEMPLATE_BASED
            ? ($validated['template_key'] ?? 'active_student')
            : null;
        $layoutType = $validated['layout_type']
            ?? ($templateKey ? $letterService->layoutForTemplate($templateKey) : Letter::LAYOUT_OFFICIAL);

        $letter = Letter::query()->create([
            'school_id' => $school->id,
            'letter_type' => $validated['letter_type'],
            'layout_type' => $layoutType,
            'paper_size' => $validated['paper_size'] ?? Letter::PAPER_A4,
            'template_key' => $templateKey,
            'letter_number' => $validated['letter_number'],
            'letter_date' => $validated['letter_date'],
            'subject' => $validated['subject'],
            'attachment_label' => $validated['attachment_label'] ?? null,
            'recipient_or_sender' => $validated['recipient_or_sender'],
            'student_id' => $validated['student_id'] ?? null,
            'body_or_file' => $validated['body_or_file'] ?? null,
            'purpose' => $validated['purpose'] ?? null,
            'academic_year' => $validated['academic_year'] ?? $school->active_academic_year,
            'semester' => $validated['semester'] ?? null,
            'attachment_path' => $attachmentPath,
            'signatory_name' => $canCustomSignatory
                ? ($validated['signatory_name'] ?? $school->signatory_name)
                : $school->signatory_name,
            'signatory_title' => $canCustomSignatory
                ? ($validated['signatory_title'] ?? $school->signatory_title)
                : ($school->signatory_title ?? 'Kepala Sekolah'),
            'signatory_nip' => $canCustomSignatory
                ? ($validated['signatory_nip'] ?? $school->signatory_nip)
                : $school->signatory_nip,
            'show_photo_box' => $request->boolean('show_photo_box'),
            'show_digital_signature' => $request->has('show_digital_signature')
                ? $request->boolean('show_digital_signature')
                : true,
            'show_cc' => $request->boolean('show_cc'),
            'cc_text' => $validated['cc_text'] ?? null,
            'show_qr' => $request->boolean('show_qr'),
            'verification_code' => $letterService->generateVerificationCode($school, Carbon::parse($validated['letter_date'])),
        ]);

        return redirect()
            ->route('school.letters.show', $letter)
            ->with('success', "Surat {$letter->letter_number} berhasil disimpan.");
    }

    public function show(Request $request, Letter $letter, LetterService $letterService): View
    {
        Gate::authorize('view', $letter);

        $school = $request->user()->school->load('plan');
        $letter->load('student.academicClass');

        if (empty($letter->verification_code)) {
            $letter->update([
                'verification_code' => $letterService->generateVerificationCode($school, $letter->letter_date),
            ]);
        }

        $qrDataUri = $letter->show_qr && $letter->verification_code
            ? $letterService->qrCodeDataUri(route('letters.verify', $letter->verification_code))
            : null;

        return view('school.letters.show', [
            'school' => $school,
            'letter' => $letter,
            'isPreview' => false,
            'qrDataUri' => $qrDataUri,
            'logoDataUri' => $school->logoBase64DataUri(),
            'secondaryLogoDataUri' => $school->secondaryLogoBase64DataUri(),
            'signatureDataUri' => $school->signatureBase64DataUri(),
            'stampDataUri' => $school->stampBase64DataUri(),
            'studentPhotoDataUri' => $letter->student?->photoBase64DataUri(),
        ]);
    }

    public function pdf(Request $request, Letter $letter, LetterService $letterService): Response
    {
        Gate::authorize('view', $letter);

        /** @var School $school */
        $school = $request->user()->school->load('plan');
        $letter->load('student.academicClass');

        if (empty($letter->verification_code)) {
            $letter->update([
                'verification_code' => $letterService->generateVerificationCode($school, $letter->letter_date),
            ]);
        }

        $paper = $letter->resolvedPaperSize() === Letter::PAPER_F4
            ? [0, 0, 609.45, 935.43] // 215mm x 330mm (F4 / Folio)
            : 'a4';

        $qrDataUri = $letter->show_qr && $letter->verification_code
            ? $letterService->qrCodeDataUri(route('letters.verify', $letter->verification_code))
            : null;

        $pdf = Pdf::loadView('school.letters.pdf', [
            'school' => $school,
            'letter' => $letter,
            'logoDataUri' => $school->logoBase64DataUri(),
            'secondaryLogoDataUri' => $school->secondaryLogoBase64DataUri(),
            'signatureDataUri' => $school->signatureBase64DataUri(),
            'stampDataUri' => $school->stampBase64DataUri(),
            'qrDataUri' => $qrDataUri,
            'studentPhotoDataUri' => $letter->student?->photoBase64DataUri(),
        ])->setPaper($paper, 'portrait');

        $safeFilename = preg_replace('/[^A-Za-z0-9\-_]+/', '-', $letter->letter_number);
        $filename = "surat-{$safeFilename}.pdf";

        if ($request->boolean('download')) {
            return $pdf->download($filename);
        }

        return $pdf->stream($filename);
    }

    public function verify(string $code): View
    {
        $letter = Letter::withoutSchoolScope()
            ->with(['school', 'student.academicClass'])
            ->where('verification_code', $code)
            ->first();

        return view('public.letters.verify', compact('code', 'letter'));
    }

    public function destroy(Letter $letter): RedirectResponse
    {
        Gate::authorize('delete', $letter);

        if (! empty($letter->attachment_path)) {
            if (Storage::disk('local')->exists($letter->attachment_path)) {
                Storage::disk('local')->delete($letter->attachment_path);
            } elseif (Storage::disk('public')->exists($letter->attachment_path)) {
                Storage::disk('public')->delete($letter->attachment_path);
            }
        }

        $number = $letter->letter_number;
        $letter->delete();

        return redirect()
            ->route('school.letters.index')
            ->with('success', "Surat {$number} berhasil dihapus.");
    }
}
