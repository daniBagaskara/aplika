<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Letter extends Model
{
    use BelongsToSchool, HasFactory;

    public const TYPE_TEMPLATE_BASED = 'template_based';
    public const TYPE_INCOMING = 'incoming';
    public const TYPE_OUTGOING = 'outgoing';

    public const LAYOUT_CERTIFICATE = 'certificate';
    public const LAYOUT_OFFICIAL = 'official';

    public const PAPER_A4 = 'A4';
    public const PAPER_F4 = 'F4';

    protected $fillable = [
        'school_id',
        'letter_type',
        'layout_type',
        'paper_size',
        'letter_number',
        'letter_date',
        'subject',
        'attachment_label',
        'recipient_or_sender',
        'student_id',
        'body_or_file',
        'purpose',
        'academic_year',
        'semester',
        'attachment_path',
        'template_key',
        'signatory_name',
        'signatory_title',
        'signatory_nip',
        'show_photo_box',
        'show_digital_signature',
        'show_cc',
        'cc_text',
        'show_qr',
        'verification_code',
    ];

    protected function casts(): array
    {
        return [
            'letter_date' => 'date',
            'show_photo_box' => 'boolean',
            'show_digital_signature' => 'boolean',
            'show_cc' => 'boolean',
            'show_qr' => 'boolean',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function typeLabel(): string
    {
        return match ($this->letter_type) {
            self::TYPE_INCOMING => 'Surat Masuk',
            self::TYPE_OUTGOING => 'Surat Keluar',
            default => $this->isCertificateLayout() ? 'Surat Keterangan' : 'Surat Dinas',
        };
    }

    public function layoutLabel(): string
    {
        return $this->isCertificateLayout() ? 'Keterangan / Tugas' : 'Dinas / Undangan';
    }

    public function isCertificateLayout(): bool
    {
        if ($this->layout_type === self::LAYOUT_CERTIFICATE) {
            return true;
        }

        if ($this->layout_type === self::LAYOUT_OFFICIAL) {
            return false;
        }

        return in_array($this->template_key, ['active_student', 'good_conduct', 'graduation', 'assignment'], true);
    }

    public function resolvedPaperSize(): string
    {
        return strtoupper((string) ($this->paper_size ?: self::PAPER_A4)) === self::PAPER_F4
            ? self::PAPER_F4
            : self::PAPER_A4;
    }

    public function resolvedSemester(): string
    {
        if (! empty($this->semester)) {
            return $this->semester;
        }

        return ((int) ($this->letter_date?->month ?? now()->month)) >= 7 ? 'Ganjil' : 'Genap';
    }
}
