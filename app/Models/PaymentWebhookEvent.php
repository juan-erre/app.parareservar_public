<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Enums\PaymentWebhookEventStatus;

class PaymentWebhookEvent extends Model
{
    use HasFactory;

    protected $fillable = [
        'provider',
        'event_id',
        'event_type',
        'payload',
        'status',
        'processed_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => PaymentWebhookEventStatus::class,
            'payload' => 'array',
            'processed_at' => 'datetime',
        ];
    }
}