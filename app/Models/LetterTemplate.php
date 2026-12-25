<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LetterTemplate extends Model
{
    use BelongsToSchool, HasFactory;

    protected $fillable = [
        'school_id',
        'code',
        'name',
        'default_subject',
        'layout_type',
        'body_template',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function isCertificateLayout(): bool
    {
        return $this->layout_type === Letter::LAYOUT_CERTIFICATE;
    }
}
