<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\School;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SettingController extends Controller
{
    public function edit(Request $request): View
    {
        /** @var School $school */
        $school = $request->user()->school->load('plan');
        $canLetterAdvanced = $school->hasFeature('letter_numbering_signatory');

        return view('school.settings.edit', compact('school', 'canLetterAdvanced'));
    }

    public function update(Request $request): RedirectResponse
    {
        /** @var School $school */
        $school = $request->user()->school->load('plan');
        $canLetterAdvanced = $school->hasFeature('letter_numbering_signatory');

        $rules = [
            'name' => ['required', 'string', 'max:150'],
            'npsn_or_code' => ['required', 'string', 'max:50', Rule::unique('schools', 'npsn_or_code')->ignore($school->id)],
            'email' => ['nullable', 'email', 'max:150'],
            'website' => ['nullable', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:1000'],
            'city' => ['nullable', 'string', 'max:100'],
            'active_academic_year' => ['required', 'string', 'max:20'],
            'parent_institution' => ['nullable', 'string', 'max:180'],
            'letterhead_title' => ['nullable', 'string', 'max:180'],
            'letterhead_subtitle' => ['nullable', 'string', 'max:255'],
            'accreditation' => ['nullable', 'string', 'max:60'],
            'nss' => ['nullable', 'string', 'max:50'],
            'ppdb_open' => ['nullable', 'boolean'],
            'require_paid_for_exam_card' => ['nullable', 'boolean'],
            'attendance_student_in' => ['nullable', 'date_format:H:i'],
            'attendance_student_out' => ['nullable', 'date_format:H:i'],
            'attendance_teacher_in' => ['nullable', 'date_format:H:i'],
            'attendance_teacher_out' => ['nullable', 'date_format:H:i'],
            'attendance_qr_ttl_seconds' => ['nullable', 'integer', 'min:15', 'max:300'],
            'student_school_days' => ['nullable', 'array'],
            'student_school_days.*' => ['integer', 'between:1,7'],
            'teacher_school_days' => ['nullable', 'array'],
            'teacher_school_days.*' => ['integer', 'between:1,7'],
            'attendance_device_lock' => ['nullable', 'boolean'],
            'attendance_geofence_enabled' => ['nullable', 'boolean'],
            'attendance_latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'attendance_longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'attendance_radius_meters' => ['nullable', 'integer', 'min:30', 'max:5000'],
            'ppdb_wave_label' => ['required', 'string', 'max:100'],
            'bank_name' => ['nullable', 'string', 'max:80'],
            'bank_account_number' => ['nullable', 'string', 'max:60'],
            'bank_account_holder' => ['nullable', 'string', 'max:150'],
            'payment_instructions' => ['nullable', 'string', 'max:500'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'remove_logo' => ['nullable', 'boolean'],
            'logo_secondary' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'remove_logo_secondary' => ['nullable', 'boolean'],
            'signature' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'remove_signature' => ['nullable', 'boolean'],
            'stamp' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'remove_stamp' => ['nullable', 'boolean'],
        ];

        if ($canLetterAdvanced) {
            $rules['letter_number_format'] = ['required', 'string', 'max:100'];
            $rules['signatory_name'] = ['nullable', 'string', 'max:150'];
            $rules['signatory_title'] = ['required', 'string', 'max:100'];
            $rules['signatory_nip'] = ['nullable', 'string', 'max:50'];
        }

        $validated = $request->validate($rules);

        $payload = [
            'name' => $validated['name'],
            'npsn_or_code' => $validated['npsn_or_code'],
            'email' => $validated['email'] ?? null,
            'website' => $validated['website'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'address' => $validated['address'] ?? null,
            'city' => $validated['city'] ?? null,
            'active_academic_year' => $validated['active_academic_year'],
            'parent_institution' => $validated['parent_institution'] ?? null,
            'letterhead_title' => $validated['letterhead_title'] ?? null,
            'letterhead_subtitle' => $validated['letterhead_subtitle'] ?? null,
            'accreditation' => $validated['accreditation'] ?? null,
            'nss' => $validated['nss'] ?? null,
            'ppdb_open' => $request->boolean('ppdb_open'),
            'require_paid_for_exam_card' => $request->boolean('require_paid_for_exam_card'),
            'attendance_student_in' => ($validated['attendance_student_in'] ?? $school->attendanceInCutoff('student')).':00',
            'attendance_student_out' => ($validated['attendance_student_out'] ?? $school->attendanceOutTime('student')).':00',
            'attendance_teacher_in' => ($validated['attendance_teacher_in'] ?? $school->attendanceInCutoff('teacher')).':00',
            'attendance_teacher_out' => ($validated['attendance_teacher_out'] ?? $school->attendanceOutTime('teacher')).':00',
            'attendance_qr_ttl_seconds' => (int) ($validated['attendance_qr_ttl_seconds'] ?? $school->attendanceQrTtl()),
            'student_school_days' => $request->has('attendance_settings_present')
                ? array_values(array_map('intval', $validated['student_school_days'] ?? [1, 2, 3, 4, 5]))
                : $school->effectiveSchoolDays('student'),
            'teacher_school_days' => $request->has('attendance_settings_present')
                ? array_values(array_map('intval', $validated['teacher_school_days'] ?? [1, 2, 3, 4, 5]))
                : $school->effectiveSchoolDays('teacher'),
            'attendance_device_lock' => $request->has('attendance_settings_present')
                ? $request->boolean('attendance_device_lock')
                : (bool) $school->attendance_device_lock,
            'attendance_geofence_enabled' => $request->has('attendance_settings_present')
                ? $request->boolean('attendance_geofence_enabled')
                : (bool) $school->attendance_geofence_enabled,
            'attendance_latitude' => $request->has('attendance_settings_present')
                ? ($validated['attendance_latitude'] ?? null)
                : $school->attendance_latitude,
            'attendance_longitude' => $request->has('attendance_settings_present')
                ? ($validated['attendance_longitude'] ?? null)
                : $school->attendance_longitude,
            'attendance_radius_meters' => (int) ($validated['attendance_radius_meters'] ?? $school->attendanceRadiusMeters()),
            'ppdb_wave_label' => $validated['ppdb_wave_label'],
            'bank_name' => $validated['bank_name'] ?? null,
            'bank_account_number' => $validated['bank_account_number'] ?? null,
            'bank_account_holder' => $validated['bank_account_holder'] ?? null,
            'payment_instructions' => $validated['payment_instructions'] ?? null,
        ];

        if ($canLetterAdvanced) {
            $payload['letter_number_format'] = $validated['letter_number_format'];
            $payload['signatory_name'] = $validated['signatory_name'] ?? null;
            $payload['signatory_title'] = $validated['signatory_title'];
            $payload['signatory_nip'] = $validated['signatory_nip'] ?? null;
        }

        $mediaMap = [
            'logo' => ['col' => 'logo_path', 'remove' => 'remove_logo', 'dir' => "school-logos/{$school->id}", 'disk' => 'public'],
            'logo_secondary' => ['col' => 'logo_secondary_path', 'remove' => 'remove_logo_secondary', 'dir' => "school-logos/{$school->id}", 'disk' => 'public'],
            'signature' => ['col' => 'signature_path', 'remove' => 'remove_signature', 'dir' => "school-signatures/{$school->id}", 'disk' => 'local'],
            'stamp' => ['col' => 'stamp_path', 'remove' => 'remove_stamp', 'dir' => "school-stamps/{$school->id}", 'disk' => 'local'],
        ];

        foreach ($mediaMap as $input => $meta) {
            $col = $meta['col'];
            $existingDisk = $school->mediaDiskFor($school->{$col});
            if ($request->boolean($meta['remove']) && $existingDisk !== null) {
                Storage::disk($existingDisk)->delete($school->{$col});
                $payload[$col] = null;
            }
            if ($request->hasFile($input)) {
                if ($existingDisk !== null) {
                    Storage::disk($existingDisk)->delete($school->{$col});
                }
                $payload[$col] = $request->file($input)->store($meta['dir'], $meta['disk']);
            }
        }

        $school->update($payload);

        return redirect()
            ->route('school.settings.edit')
            ->with('success', 'Profil sekolah dan pengaturan kop surat berhasil disimpan.');
    }

    public function regeneratePpdbToken(Request $request): RedirectResponse
    {
        /** @var School $school */
        $school = $request->user()->school;
        $school->regeneratePpdbToken();

        return redirect()
            ->route('school.settings.edit')
            ->with('success', 'Link PPDB publik berhasil diperbarui. Bagikan tautan terbaru kepada calon pendaftar (tautan lama tidak lagi berlaku).');
    }

    public function logo(School $school): StreamedResponse
    {
        if (empty($school->logo_path) || ! Storage::disk('public')->exists($school->logo_path)) {
            abort(404);
        }

        return Storage::disk('public')->response($school->logo_path, null, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function media(Request $request, School $school, string $type): StreamedResponse
    {
        $col = match ($type) {
            'logo_secondary' => 'logo_secondary_path',
            'signature' => 'signature_path',
            'stamp' => 'stamp_path',
            default => abort(404),
        };

        $isSensitive = in_array($type, ['signature', 'stamp'], true);
        if ($isSensitive) {
            $user = $request->user();
            if (! $user || ! $user->is_active) {
                abort(403, 'Akses tanda tangan dan stempel hanya untuk staf sekolah yang login.');
            }

            $allowedSameSchool = in_array($user->role->value, ['school_admin', 'principal'], true)
                && (int) $user->school_id === (int) $school->id;

            if (! $user->isSuperAdmin() && ! $allowedSameSchool) {
                abort(403, 'Anda tidak memiliki izin mengakses aset ini.');
            }
        }

        $path = $school->{$col};
        $disk = $school->mediaDiskFor($path);
        if ($disk === null) {
            abort(404);
        }

        $headers = ['X-Content-Type-Options' => 'nosniff'];
        if ($isSensitive) {
            $headers['Cache-Control'] = 'private, no-store';
        }

        return Storage::disk($disk)->response($path, null, $headers);
    }
}
