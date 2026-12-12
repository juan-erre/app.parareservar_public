<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Enums\ActiveStatus;
use OwenIt\Auditing\Auditable as AuditableTrait;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class SessionTicketType extends Model implements AuditableContract
{
    use HasFactory;
    use SoftDeletes;
    use AuditableTrait;

    protected $fillable = [
        'activity_session_id',
        'ticket_type_id',
        'price',
        'tax_rate',
        'capacity',
        'min_quantity',
        'max_quantity',
        'sales_start_at',
        'sales_end_at',
        'status',
    ];

    protected $auditInclude = [
        'activity_session_id',
        'ticket_type_id',
        'price',
        'tax_rate',
        'capacity',
        'min_quantity',
        'max_quantity',
        'sales_start_at',
        'sales_end_at',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'status' => ActiveStatus::class,
            'price' => 'decimal:2',
            'tax_rate' => 'decimal:2',
            'capacity' => 'integer',
            'min_quantity' => 'integer',
            'max_quantity' => 'integer',
            'sales_start_at' => 'datetime',
            'sales_end_at' => 'datetime',
        ];
    }

    public function activitySession(): BelongsTo
    {
        return $this->belongsTo(ActivitySession::class);
    }

    public function ticketType(): BelongsTo
    {
        return $this->belongsTo(TicketType::class);
    }

    public function reservationItems(): HasMany
    {
        return $this->hasMany(ReservationItem::class);
    }

    public function sessionSeats(): HasMany
    {
        return $this->hasMany(SessionSeat::class);
    }
}