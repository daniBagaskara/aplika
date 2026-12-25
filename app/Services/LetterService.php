<?php

namespace App\Services;

use App\Models\Letter;
use App\Models\LetterTemplate;
use App\Models\School;
use App\Models\Student;
use App\Support\IndonesianFormat;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\Output\QRMarkupSVG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class LetterService
{
    private const ROMAN_MONTHS = [
        1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV',
        5 => 'V', 6 => 'VI', 7 => 'VII', 8 => 'VIII',
        9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII',
    ];

    /**
     * @return array<string, array{label:string, subject:string, layout:string, description:string, default_purpose:string}>
     */
    public function templates(): array
    {
        return [
            'active_student' => [
                'label' => 'Surat Keterangan Siswa Aktif',
                'subject' => 'Surat Keterangan Siswa Aktif',
                'layout' => Letter::LAYOUT_CERTIFICATE,
                'description' => 'Menerangkan status peserta didik aktif untuk pengajuan beasiswa, KIP, PIP, atau administrasi resmi.',
                'default_purpose' => 'pengajuan administrasi dan/atau keperluan sebagaimana mestinya',
            ],
            'good_conduct' => [
                'label' => 'Surat Keterangan Kelakuan Baik',
                'subject' => 'Surat Keterangan Kelakuan Baik',
                'layout' => Letter::LAYOUT_CERTIFICATE,
                'description' => 'Menerangkan perilaku dan kedisiplinan siswa selama menempuh pendidikan di sekolah.',
                'default_purpose' => 'persyaratan pendaftaran lomba, beasiswa, atau kelanjutan studi',
            ],
            'graduation' => [
                'label' => 'Surat Keterangan Lulus',
                'subject' => 'Surat Keterangan Lulus',
                'layout' => Letter::LAYOUT_CERTIFICATE,
                'description' => 'Keterangan sementara kelulusan peserta didik sebelum ijazah resmi diterbitkan.',
                'default_purpose' => 'persyaratan pendaftaran jenjang pendidikan berikutnya',
            ],
            'assignment' => [
                'label' => 'Surat Tugas',
                'subject' => 'Surat Tugas',
                'layout' => Letter::LAYOUT_CERTIFICATE,
                'description' => 'Penugasan resmi guru, staf, atau perwakilan sekolah untuk kegiatan dinas.',
                'default_purpose' => 'melaksanakan tugas kedinasan dengan penuh tanggung jawab',
            ],
            'cover_letter' => [
                'label' => 'Surat Pengantar Sekolah',
                'subject' => 'Surat Pengantar',
                'layout' => Letter::LAYOUT_OFFICIAL,
                'description' => 'Surat pengantar resmi sekolah kepada instansi, dinas pendidikan, atau pihak terkait.',
                'default_purpose' => '',
            ],
            'invitation' => [
                'label' => 'Surat Undangan Resmi',
                'subject' => 'Undangan Pertemuan Wali Murid',
                'layout' => Letter::LAYOUT_OFFICIAL,
                'description' => 'Undangan rapat orang tua, kegiatan sekolah, atau acara resmi lembaga.',
                'default_purpose' => '',
            ],
            'announcement' => [
                'label' => 'Surat Pemberitahuan / Edaran',
                'subject' => 'Pemberitahuan Kegiatan Sekolah',
                'layout' => Letter::LAYOUT_OFFICIAL,
                'description' => 'Edaran resmi sekolah mengenai jadwal, ujian, libur, atau informasi akademik.',
                'default_purpose' => '',
            ],
        ];
    }

    public function layoutForTemplate(?string $templateKey): string
    {
        $templates = $this->templates();

        return $templates[$templateKey ?? '']['layout'] ?? Letter::LAYOUT_OFFICIAL;
    }

    public function generateLetterNumber(School $school, ?Carbon $date = null): string
    {
        $date = $date ?? now();
        $format = ($school->hasFeature('letter_numbering_signatory') && ! empty($school->letter_number_format))
            ? $school->letter_number_format
            : '{seq}/SK/{month_roman}/{year}';

        $seq = Letter::withoutSchoolScope()
            ->where('school_id', $school->id)
            ->whereYear('letter_date', $date->year)
            ->count() + 1;

        $monthRoman = self::ROMAN_MONTHS[$date->month] ?? (string) $date->month;

        do {
            $candidate = str_replace(
                ['{seq}', '{month_roman}', '{month}', '{year}'],
                [
                    str_pad((string) $seq, 3, '0', STR_PAD_LEFT),
                    $monthRoman,
                    str_pad((string) $date->month, 2, '0', STR_PAD_LEFT),
                    (string) $date->year,
                ],
                $format
            );

            $exists = Letter::withoutSchoolScope()
                ->where('school_id', $school->id)
                ->where('letter_number', $candidate)
                ->exists();
            $seq++;
        } while ($exists);

        return $candidate;
    }

    public function generateVerificationCode(School $school, ?Carbon $date = null): string
    {
        $year = ($date ?? now())->year;

        do {
            $candidate = sprintf('APL-%s-%s', $year, strtoupper(Str::random(6)));
            $exists = Letter::withoutSchoolScope()
                ->where('verification_code', $candidate)
                ->exists();
        } while ($exists);

        return $candidate;
    }

    public function qrCodeDataUri(string $payload): ?string
    {
        if (trim($payload) === '' || ! class_exists(QRCode::class)) {
            return null;
        }

        try {
            $useGd = extension_loaded('gd') && class_exists(QRGdImagePNG::class);
            $options = new QROptions([
                'outputInterface' => $useGd ? QRGdImagePNG::class : QRMarkupSVG::class,
                'eccLevel' => EccLevel::M,
                'scale' => 6,
                'addQuietzone' => true,
                'quietzoneSize' => 2,
                'outputBase64' => true,
            ]);

            return (new QRCode($options))->render($payload);
        } catch (\Throwable) {
            return null;
        }
    }

    public function buildDefaultBody(
        string $templateKey,
        School $school,
        ?Student $student = null,
        array $extra = []
    ): string {
        $student?->loadMissing('academicClass');
        $academicYear = trim((string) ($extra['academic_year'] ?? $school->active_academic_year));
        $semester = trim((string) ($extra['semester'] ?? (now()->month >= 7 ? 'Ganjil' : 'Genap')));
        $purpose = trim((string) ($extra['purpose'] ?? ''));

        if ($templateKey === 'active_student') {
            $purposeSentence = $purpose !== ''
                ? "Surat keterangan ini diterbitkan untuk keperluan {$purpose}."
                : 'Surat keterangan ini diterbitkan sebagai bukti status aktif peserta didik yang bersangkutan.';

            return "Adalah benar-benar tercatat sebagai peserta didik aktif pada {$school->name} Tahun Ajaran {$academicYear} Semester {$semester} dan berkelakuan baik.\n\n"
                .$purposeSentence."\n\n"
                .'Demikian surat keterangan ini dibuat dengan sebenarnya untuk dapat dipergunakan sebagaimana mestinya.';
        }

        if ($templateKey === 'good_conduct') {
            $purposeSentence = $purpose !== ''
                ? "Surat keterangan ini diterbitkan untuk keperluan {$purpose}."
                : 'Surat keterangan ini diterbitkan untuk keperluan administrasi yang sah.';

            return "Adalah benar-benar peserta didik {$school->name} Tahun Ajaran {$academicYear} Semester {$semester} yang selama mengikuti pendidikan senantiasa menunjukkan sikap sopan, tertib, mematuhi tata tertib sekolah, serta berkelakuan baik dan tidak pernah terlibat dalam tindakan yang melanggar hukum maupun norma sekolah.\n\n"
                .$purposeSentence."\n\n"
                .'Demikian surat keterangan ini dibuat dengan sebenarnya untuk dapat dipergunakan sebagaimana mestinya.';
        }

        if ($templateKey === 'graduation') {
            $purposeSentence = $purpose !== ''
                ? "Surat keterangan ini diterbitkan untuk keperluan {$purpose}."
                : 'Surat keterangan ini berlaku sebagai pengganti sementara hingga ijazah resmi diterbitkan.';

            return "Berdasarkan hasil rapat dewan guru {$school->name} Tahun Ajaran {$academicYear}, peserta didik tersebut di atas dinyatakan LULUS dari satuan pendidikan {$school->name}.\n\n"
                .$purposeSentence."\n\n"
                .'Demikian surat keterangan lulus ini dibuat dengan sebenarnya untuk dapat dipergunakan sebagaimana mestinya.';
        }

        if ($templateKey === 'assignment') {
            $detail = $purpose !== '' ? $purpose : '[Isi uraian tugas, waktu, dan lokasi pelaksanaan]';

            return "Memberikan tugas kepada nama tersebut di atas untuk melaksanakan kegiatan sebagai berikut:\n\n"
                ."{$detail}\n\n"
                .'Demikian surat tugas ini dibuat untuk dilaksanakan dengan penuh rasa tanggung jawab dan melaporkan hasilnya setelah kegiatan selesai.';
        }

        if ($templateKey === 'invitation') {
            return "Sehubungan dengan agenda kegiatan sekolah pada Tahun Ajaran {$academicYear}, kami mengundang Bapak/Ibu untuk hadir pada:\n\n"
                ."Hari / Tanggal : [Isi hari dan tanggal]\n"
                ."Waktu          : [Isi pukul]\n"
                ."Tempat         : {$school->name}\n"
                ."Acara          : [Isi agenda pertemuan]\n\n"
                .'Mengingat pentingnya acara tersebut, kami mengharapkan kehadiran Bapak/Ibu tepat pada waktunya. Atas perhatian dan kerja samanya kami ucapkan terima kasih.';
        }

        if ($templateKey === 'announcement') {
            return "Sehubungan dengan pelaksanaan kegiatan akademik pada Tahun Ajaran {$academicYear} Semester {$semester}, bersama ini kami sampaikan pemberitahuan resmi kepada seluruh orang tua/wali murid terkait:\n\n"
                ."[Isi pokok pemberitahuan atau jadwal kegiatan secara ringkas dan jelas.]\n\n"
                .'Demikian pemberitahuan ini kami sampaikan untuk diketahui dan dilaksanakan sebagaimana mestinya. Atas perhatian dan kerja samanya kami ucapkan terima kasih.';
        }

        return "Bersama surat ini, {$school->name} menyampaikan pengantar resmi terkait keperluan administrasi sekolah pada Tahun Ajaran {$academicYear}.\n\n"
            .'Mohon kiranya dapat diterima dan ditindaklanjuti sebagaimana mestinya. Atas perhatian dan bantuan Bapak/Ibu, kami sampaikan terima kasih.';
    }

    public function renderCustomTemplate(
        LetterTemplate $template,
        School $school,
        ?Student $student = null,
        array $extra = []
    ): string {
        $student?->loadMissing('academicClass');

        $replacements = [
            '{school_name}' => $school->name,
            '{academic_year}' => $school->active_academic_year,
            '{student_name}' => $student?->full_name ?? '[Nama Siswa]',
            '{student_nis}' => $student?->nis ?? '-',
            '{student_nisn}' => $student?->nisn ?? '-',
            '{student_class}' => $student?->academicClass?->name ?? '-',
            '{parent_name}' => $student?->parent_name ?? '-',
            '{recipient}' => trim((string) ($extra['recipient_or_sender'] ?? '')),
            '{date}' => IndonesianFormat::date(now()),
            '{signatory_name}' => $school->signatory_name ?: $school->name,
            '{signatory_title}' => $school->signatory_title ?: 'Kepala Sekolah',
            '{signatory_nip}' => $school->signatory_nip ?: '-',
        ];

        return str_replace(array_keys($replacements), array_values($replacements), $template->body_template);
    }
}
