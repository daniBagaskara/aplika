@php
    use App\Support\IndonesianFormat;
    $student = $letter->student;
    $signatoryName = $letter->signatory_name ?: ($school->signatory_name ?: $school->name);
    $signatoryTitle = $letter->signatory_title ?: ($school->signatory_title ?: 'Kepala Sekolah');
    $signatoryNip = $letter->signatory_nip ?: $school->signatory_nip;
    $academicYear = $letter->academic_year ?: $school->active_academic_year;
    $semester = $letter->resolvedSemester();
    $isStudentCertificate = in_array($letter->template_key, ['active_student', 'good_conduct', 'graduation'], true) && $student !== null;
    $headingTitle = strtoupper(trim((string) $letter->subject));
    $birthInfo = $student
        ? trim(($student->birth_place ?? '').($student->birth_date ? ', '.IndonesianFormat::date($student->birth_date) : ''), ', ')
        : '-';
    $genderLabel = $student ? ($student->gender === 'L' ? 'Laki-laki' : 'Perempuan') : '-';
    $bodyParagraphs = preg_split("/\r?\n\s*\r?\n/", trim((string) $letter->body_or_file)) ?: [];
@endphp

<div class="cert-heading" style="text-align: center; margin: 14px 0 20px;">
    <div class="cert-title" style="font-size: 13.5pt; font-weight: bold; text-transform: uppercase; text-decoration: underline; letter-spacing: 0.4px; margin-bottom: 2px;">
        {{ $headingTitle }}
    </div>
    <div class="cert-number" style="font-size: 11pt;">
        Nomor: {{ $letter->letter_number }}
    </div>
</div>

@if($isStudentCertificate)
    <p class="letter-para" style="text-align: justify; margin: 0 0 6px;">
        Yang bertanda tangan di bawah ini:
    </p>
    <table class="letter-bio-table" style="width: 100%; border-collapse: collapse; margin: 4px 0 14px 20px;">
        <tr>
            <td class="bio-lbl" style="width: 155px; padding: 2px 0; vertical-align: top;">Nama</td>
            <td class="bio-sep" style="width: 14px; text-align: center; padding: 2px 0; vertical-align: top;">:</td>
            <td style="padding: 2px 0; vertical-align: top;"><strong>{{ $signatoryName }}</strong></td>
        </tr>
        @if(! empty($signatoryNip))
            <tr>
                <td class="bio-lbl" style="width: 155px; padding: 2px 0; vertical-align: top;">NIP / NUPTK</td>
                <td class="bio-sep" style="width: 14px; text-align: center; padding: 2px 0; vertical-align: top;">:</td>
                <td style="padding: 2px 0; vertical-align: top;">{{ $signatoryNip }}</td>
            </tr>
        @endif
        <tr>
            <td class="bio-lbl" style="width: 155px; padding: 2px 0; vertical-align: top;">Jabatan</td>
            <td class="bio-sep" style="width: 14px; text-align: center; padding: 2px 0; vertical-align: top;">:</td>
            <td style="padding: 2px 0; vertical-align: top;">{{ $signatoryTitle }}</td>
        </tr>
        <tr>
            <td class="bio-lbl" style="width: 155px; padding: 2px 0; vertical-align: top;">Unit Kerja</td>
            <td class="bio-sep" style="width: 14px; text-align: center; padding: 2px 0; vertical-align: top;">:</td>
            <td style="padding: 2px 0; vertical-align: top;">{{ $school->name }}</td>
        </tr>
    </table>

    <p class="letter-para" style="text-align: justify; margin: 0 0 6px;">
        Dengan ini menerangkan dengan sesungguhnya bahwa:
    </p>
    <table class="letter-bio-table" style="width: 100%; border-collapse: collapse; margin: 4px 0 16px 20px;">
        <tr>
            <td class="bio-lbl" style="width: 155px; padding: 2px 0; vertical-align: top;">Nama Lengkap</td>
            <td class="bio-sep" style="width: 14px; text-align: center; padding: 2px 0; vertical-align: top;">:</td>
            <td style="padding: 2px 0; vertical-align: top;"><strong>{{ $student->full_name }}</strong></td>
        </tr>
        <tr>
            <td class="bio-lbl" style="width: 155px; padding: 2px 0; vertical-align: top;">NIS / NISN</td>
            <td class="bio-sep" style="width: 14px; text-align: center; padding: 2px 0; vertical-align: top;">:</td>
            <td style="padding: 2px 0; vertical-align: top;">{{ $student->nis }} / {{ $student->nisn ?: '-' }}</td>
        </tr>
        <tr>
            <td class="bio-lbl" style="width: 155px; padding: 2px 0; vertical-align: top;">Tempat, Tanggal Lahir</td>
            <td class="bio-sep" style="width: 14px; text-align: center; padding: 2px 0; vertical-align: top;">:</td>
            <td style="padding: 2px 0; vertical-align: top;">{{ $birthInfo !== '' ? $birthInfo : '-' }}</td>
        </tr>
        <tr>
            <td class="bio-lbl" style="width: 155px; padding: 2px 0; vertical-align: top;">Jenis Kelamin</td>
            <td class="bio-sep" style="width: 14px; text-align: center; padding: 2px 0; vertical-align: top;">:</td>
            <td style="padding: 2px 0; vertical-align: top;">{{ $genderLabel }}</td>
        </tr>
        <tr>
            <td class="bio-lbl" style="width: 155px; padding: 2px 0; vertical-align: top;">Kelas / Rombel</td>
            <td class="bio-sep" style="width: 14px; text-align: center; padding: 2px 0; vertical-align: top;">:</td>
            <td style="padding: 2px 0; vertical-align: top;">{{ $student->academicClass?->name ?? '-' }}</td>
        </tr>
        @if(! empty($student->parent_name))
            <tr>
                <td class="bio-lbl" style="width: 155px; padding: 2px 0; vertical-align: top;">Nama Orang Tua / Wali</td>
                <td class="bio-sep" style="width: 14px; text-align: center; padding: 2px 0; vertical-align: top;">:</td>
                <td style="padding: 2px 0; vertical-align: top;">{{ $student->parent_name }}</td>
            </tr>
        @endif
        @if(! empty($student->address))
            <tr>
                <td class="bio-lbl" style="width: 155px; padding: 2px 0; vertical-align: top;">Alamat</td>
                <td class="bio-sep" style="width: 14px; text-align: center; padding: 2px 0; vertical-align: top;">:</td>
                <td style="padding: 2px 0; vertical-align: top;">{{ $student->address }}</td>
            </tr>
        @endif
    </table>

    @if(count($bodyParagraphs) > 0 && trim((string) $letter->body_or_file) !== '')
        @foreach($bodyParagraphs as $para)
            @if(trim($para) !== '')
                <p class="letter-para letter-para-indent" style="text-align: justify; text-indent: 1cm; margin: 0 0 11px; white-space: pre-line;">{{ trim($para) }}</p>
            @endif
        @endforeach
    @else
        <p class="letter-para letter-para-indent" style="text-align: justify; text-indent: 1cm; margin: 0 0 11px;">
            Adalah benar-benar tercatat sebagai peserta didik aktif pada <strong>{{ $school->name }}</strong> Tahun Ajaran {{ $academicYear }} Semester {{ $semester }} dan berkelakuan baik.
        </p>
        @if(! empty($letter->purpose))
            <p class="letter-para letter-para-indent" style="text-align: justify; text-indent: 1cm; margin: 0 0 11px;">
                Surat keterangan ini diterbitkan untuk keperluan {{ $letter->purpose }}.
            </p>
        @endif
        <p class="letter-para letter-para-indent" style="text-align: justify; text-indent: 1cm; margin: 0 0 11px;">
            Demikian surat keterangan ini dibuat dengan sebenarnya untuk dapat dipergunakan sebagaimana mestinya.
        </p>
    @endif
@else
    <div style="text-align: justify; white-space: pre-line; margin: 0 0 16px; line-height: 1.5;">{{ trim((string) $letter->body_or_file) }}</div>
@endif

@include('pdf.partials.letter-signature', [
    'school' => $school,
    'letter' => $letter,
    'signatureDataUri' => $signatureDataUri ?? null,
    'stampDataUri' => $stampDataUri ?? null,
    'qrDataUri' => $qrDataUri ?? null,
    'showDateInSign' => true,
])
