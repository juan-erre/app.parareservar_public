<?php

namespace App\Models;

use App\Enums\TicketRefundRequestStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TicketRefundRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'entity_id',
        'ticket_id',
        'user_id',
        'refund_id',
        'reviewed_by',
        'status',
        'refund_percentage',
        'requested_amount',
        'approved_amount',
        'reason',
        'review_note',
        'reviewed_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => TicketRefundRequestStatus::class,
            'refund_percentage' => 'decimal:2',
            'requested_amount' => 'decimal:2',
            'approved_amount' => 'decimal:2',
            'reviewed_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function entity(): BelongsTo
    {
        return $this->belongsTo(Entity::class);
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function refund(): BelongsTo
    {
        return $this->belongsTo(Refund::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'reviewed_by',
        );
    }
}