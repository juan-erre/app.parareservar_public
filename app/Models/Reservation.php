<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use App\Enums\ReservationStatus;

class Reservation extends Model
{
    use HasFactory;

    protected $fillable = [
        'entity_id',
        'user_id',
        'guest_name',
        'guest_email',
        'guest_phone',
        'checkout_token_hash',
        'activity_id',
        'activity_session_id',
        'status',
        'expires_at',
        'subtotal',
        'discount',
        'tax',
        'fees',
        'fee_tax',
        'donation',
        'platform_commission',
        'total',
        'cancelled_at',
        'expired_at',
        'confirmation_sent_at',
    ];

    protected $hidden = [
        'checkout_token_hash',
    ];

    protected function casts(): array
    {
        return [
            'status' => ReservationStatus::class,
            'expires_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'expired_at' => 'datetime',
            'confirmation_sent_at' => 'datetime',
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'tax' => 'decimal:2',
            'fees' => 'decimal:2',
            'fee_tax' => 'decimal:2',
            'donation' => 'decimal:2',
            'platform_commission' => 'decimal:2',
            'total' => 'decimal:2',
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

    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class);
    }

    public function activitySession(): BelongsTo
    {
        return $this->belongsTo(ActivitySession::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(ReservationItem::class);
    }

    public function order(): HasOne
    {
        return $this->hasOne(Order::class);
    }
}
