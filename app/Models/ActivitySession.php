<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Enums\ActivitySessionStatus;
use App\Models\SessionTicketType;
use OwenIt\Auditing\Auditable as AuditableTrait;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class ActivitySession extends Model implements AuditableContract
{
    use HasFactory;
    use SoftDeletes;
    use AuditableTrait;

    protected $fillable = [
        'activity_id',
        'venue_id',
        'starts_at',
        'ends_at',
        'capacity',
        'status',
        'sales_start_at',
        'sales_end_at',
    ];

    protected $auditInclude = [
        'activity_id',
        'venue_id',
        'starts_at',
        'ends_at',
        'capacity',
        'status',
        'sales_start_at',
        'sales_end_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => ActivitySessionStatus::class,
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'sales_start_at' => 'datetime',
            'sales_end_at' => 'datetime',
            'capacity' => 'integer',
        ];
    }
    
    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class);
    }

    public function venue(): BelongsTo
    {
        return $this->belongsTo(Venue::class);
    }

    public function sessionTicketTypes(): HasMany
    {
        return $this->hasMany(SessionTicketType::class);
    }

    public function sessionSeats(): HasMany
    {
        return $this->hasMany(SessionSeat::class);
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }
}