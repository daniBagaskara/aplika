<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StudentBill extends Model
{
    use BelongsToSchool, HasFactory;

    public const STATUS_UNPAID = 'unpaid';
    public const STATUS_PARTIAL = 'partial';
    public const STATUS_PAID = 'paid';

    protected $fillable = [
        'school_id',
        'student_id',
        'fee_type_id',
        'bill_number',
        'period_month',
        'period_year',
        'period_label',
        'due_date',
        'amount',
        'discount_amount',
        'discount_note',
        'paid_amount',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'period_month' => 'integer',
            'period_year' => 'integer',
            'due_date' => 'date',
            'amount' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function feeType(): BelongsTo
    {
        return $this->belongsTo(FeeType::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function netAmount(): float
    {
        return max(0.0, (float) $this->amount - (float) $this->discount_amount);
    }

    public function remainingAmount(): float
    {
        return max(0.0, round($this->netAmount() - (float) $this->paid_amount, 2));
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_PAID => 'Lunas',
            self::STATUS_PARTIAL => 'Sebagian',
            default => 'Belum Lunas',
        };
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            self::STATUS_PAID => 'status-active',
            self::STATUS_PARTIAL => 'status-warning',
            default => 'status-danger',
        };
    }
}
