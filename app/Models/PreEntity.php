<?php

namespace App\Models;

use App\Enums\PreEntityStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PreEntity extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'legal_name',
        'tax_id',
        'email',
        'phone',
        'website',
        'logo',
        'contact_person',
        'notes',
        'timezone',
    ];

    protected function casts(): array
    {
        return [
            'status' => PreEntityStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }

    public function getFormattedPhoneAttribute(): ?string
    {
        return filled($this->phone)
            ? trim($this->phone)
            : null;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function entity(): BelongsTo
    {
        return $this->belongsTo(Entity::class);
    }
}
