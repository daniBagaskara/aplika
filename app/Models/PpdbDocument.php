<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PpdbDocument extends Model
{
    use BelongsToSchool, HasFactory;

    public const TYPE_KK = 'kk';
    public const TYPE_BIRTH_CERTIFICATE = 'birth_certificate';
    public const TYPE_PHOTO = 'photo';
    public const TYPE_DIPLOMA_SKL = 'diploma_skl';
    public const TYPE_SCHOLARSHIP_CARD = 'scholarship_card';
    public const TYPE_ACHIEVEMENT = 'achievement';
    public const TYPE_PAYMENT_PROOF = 'payment_proof';

    public const STATUS_PENDING = 'pending';
    public const STATUS_VERIFIED = 'verified';
    public const STATUS_REVISION = 'revision';

    protected $fillable = [
        'school_id',
        'ppdb_applicant_id',
        'document_type',
        'original_name',
        'file_path',
        'mime_type',
        'file_size',
        'status',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'file_size' => 'integer',
        ];
    }

    public function applicant(): BelongsTo
    {
        return $this->belongsTo(PpdbApplicant::class, 'ppdb_applicant_id');
    }

    /**
     * @return array<string, array{label:string, description:string, required_hint:bool}>
     */
    public static function typeDefinitions(): array
    {
        return [
            self::TYPE_KK => [
                'label' => 'Kartu Keluarga (KK)',
                'description' => 'Scan atau foto KK asli yang terbaca jelas.',
                'required_hint' => true,
            ],
            self::TYPE_BIRTH_CERTIFICATE => [
                'label' => 'Akta Kelahiran',
                'description' => 'Scan atau foto akta kelahiran calon siswa.',
                'required_hint' => true,
            ],
            self::TYPE_PHOTO => [
                'label' => 'Pas Foto 3×4',
                'description' => 'Foto resmi terbaru (latar biru/merah).',
                'required_hint' => true,
            ],
            self::TYPE_DIPLOMA_SKL => [
                'label' => 'Ijazah / SKL / Rapor',
                'description' => 'Ijazah terakhir, SKL, atau nilai rapor semester akhir.',
                'required_hint' => true,
            ],
            self::TYPE_SCHOLARSHIP_CARD => [
                'label' => 'KIP / PIP / SKTM',
                'description' => 'Opsional bagi calon penerima bantuan pendidikan.',
                'required_hint' => false,
            ],
            self::TYPE_ACHIEVEMENT => [
                'label' => 'Sertifikat Prestasi',
                'description' => 'Opsional khusus jalur prestasi (piagam lomba/tahfidz).',
                'required_hint' => false,
            ],
            self::TYPE_PAYMENT_PROOF => [
                'label' => 'Bukti Pembayaran',
                'description' => 'Opsional jika ada biaya pendaftaran via transfer.',
                'required_hint' => false,
            ],
        ];
    }

    public function typeLabel(): string
    {
        return self::typeDefinitions()[$this->document_type]['label'] ?? ucfirst($this->document_type);
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_VERIFIED => 'Terverifikasi',
            self::STATUS_REVISION => 'Perlu Perbaikan',
            default => 'Menunggu Cek',
        };
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            self::STATUS_VERIFIED => 'status-active',
            self::STATUS_REVISION => 'status-danger',
            default => 'status-warning',
        };
    }

    public function formattedSize(): string
    {
        if ($this->file_size < 1024) {
            return $this->file_size.' B';
        }

        if ($this->file_size < 1048576) {
            return number_format($this->file_size / 1024, 1).' KB';
        }

        return number_format($this->file_size / 1048576, 2).' MB';
    }
}
