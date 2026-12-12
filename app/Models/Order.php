<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Enums\OrderStatus;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'entity_id',
        'user_id',
        'guest_name',
        'guest_email',
        'guest_phone',
        'checkout_token_hash',
        'reservation_id',
        'number',
        'status',
        'subtotal',
        'discount',
        'tax',
        'fees',
        'fee_tax',
        'donation',
        'platform_commission',
        'total',
        'paid_at',
        'cancelled_at',
    ];

    protected $hidden = [
        'checkout_token_hash',
    ];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'tax' => 'decimal:2',
            'fees' => 'decimal:2',
            'fee_tax' => 'decimal:2',
            'donation' => 'decimal:2',
            'platform_commission' => 'decimal:2',
            'total' => 'decimal:2',
            'paid_at' => 'datetime',
            'cancelled_at' => 'datetime',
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

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function fees(): HasMany
    {
        return $this->hasMany(OrderFee::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    public function feeItems(): HasMany
    {
        return $this->hasMany(OrderFee::class);
    }
}
