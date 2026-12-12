<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Enums\ActiveStatus;
use App\Enums\SessionSeatStatus;

class SessionSeat extends Model
{
    use HasFactory;

    protected $fillable = [
        'activity_session_id',
        'seat_id',
        'status',
        'session_ticket_type_id',
    ];

    protected function casts(): array
    {
        return [
            'status' => SessionSeatStatus::class,
        ];
    }

    public function activitySession(): BelongsTo
    {
        return $this->belongsTo(ActivitySession::class);
    }

    public function seat(): BelongsTo
    {
        return $this->belongsTo(Seat::class);
    }

    public function sessionTicketType(): BelongsTo
    {
        return $this->belongsTo(SessionTicketType::class);
    }

    public function reservationItems(): HasMany
    {
        return $this->hasMany(ReservationItemSeat::class);
    }
}
