<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Ticket;

class OrderItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'reservation_item_id',
        'session_ticket_type_id',
        'description',
        'quantity',
        'unit_price',
        'tax_rate',
        'tax',
        'fees',
        'fee_tax',
        'donation',
        'platform_commission',
        'subtotal',
        'total',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_price' => 'decimal:2',
            'tax_rate' => 'decimal:2',
            'tax' => 'decimal:2',
            'fees' => 'decimal:2',
            'fee_tax' => 'decimal:2',
            'donation' => 'decimal:2',
            'platform_commission' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function reservationItem(): BelongsTo
    {
        return $this->belongsTo(ReservationItem::class);
    }

    public function sessionTicketType(): BelongsTo
    {
        return $this->belongsTo(SessionTicketType::class);
    }

    public function fees(): HasMany
    {
        return $this->hasMany(OrderItemFee::class);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    public function feeItems(): HasMany
    {
        return $this->hasMany(OrderItemFee::class);
    }
}
