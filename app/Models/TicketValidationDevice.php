<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Enums\ValidationDeviceStatus;

class TicketValidationDevice extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'entity_id',
        'name',
        'identifier',
        'user_id',
        'status',
        'last_used_at',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'status' => ValidationDeviceStatus::class,
            'last_used_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function entity(): BelongsTo
    {
        return $this->belongsTo(Entity::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function validations(): HasMany
    {
        return $this->hasMany(TicketValidation::class);
    }
    
}