<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Enums\TicketValidationResult;

class TicketValidation extends Model
{
    use HasFactory;

    const UPDATED_AT = null;

    protected $fillable = [
        'ticket_id',
        'validation_device_id',
        'validated_by',
        'validated_at',
        'result',
        'device_info',
        'ip_address',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'result' => TicketValidationResult::class,
            'validated_at' => 'datetime',
            'device_info' => 'array',
            'metadata' => 'array',
        ];
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    public function validationDevice(): BelongsTo
    {
        return $this->belongsTo(TicketValidationDevice::class);
    }

    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }
}