<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssetLog extends Model
{
    use BelongsToSchool, HasFactory;

    public const TYPE_MAINTENANCE = 'maintenance';
    public const TYPE_MUTATION = 'mutation';

    protected $fillable = [
        'school_id',
        'asset_id',
        'log_type',
        'log_date',
        'from_location',
        'to_location',
        'cost',
        'performed_by',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'log_date' => 'date',
            'cost' => 'decimal:2',
        ];
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    public function typeLabel(): string
    {
        return $this->log_type === self::TYPE_MUTATION ? 'Mutasi Lokasi' : 'Perawatan / Perbaikan';
    }
}
