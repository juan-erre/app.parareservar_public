<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Enums\TicketStatus;

class Ticket extends Model
{
    use HasFactory;

    protected $fillable = [
        'entity_id',
        'user_id',
        'order_id',
        'order_item_id',
        'activity_id',
        'activity_session_id',
        'session_ticket_type_id',
        'session_seat_id',
        'uuid',
        'code',
        'validation_token',
        'status',
        'holder_name',
        'holder_email',
        'holder_phone',
        'issued_at',
        'used_at',
        'cancelled_at',
        'refunded_at',
    ];

    protected $hidden = [
        'validation_token',
    ];

    protected function casts(): array
    {
        return [
            'status' => TicketStatus::class,
            'issued_at' => 'datetime',
            'used_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'refunded_at' => 'datetime',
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

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class);
    }

    public function activitySession(): BelongsTo
    {
        return $this->belongsTo(ActivitySession::class);
    }

    public function sessionTicketType(): BelongsTo
    {
        return $this->belongsTo(SessionTicketType::class);
    }

    public function sessionSeat(): BelongsTo
    {
        return $this->belongsTo(SessionSeat::class);
    }

    public function transfers(): HasMany
    {
        return $this->hasMany(TicketTransfer::class);
    }

    public function validations(): HasMany
    {
        return $this->hasMany(TicketValidation::class);
    }

    public function refundRequests(): HasMany
    {
        return $this->hasMany(TicketRefundRequest::class);
    }
}