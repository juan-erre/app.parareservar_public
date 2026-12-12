<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReservationItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'reservation_id',
        'session_ticket_type_id',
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

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }

    public function sessionTicketType(): BelongsTo
    {
        return $this->belongsTo(SessionTicketType::class);
    }

    public function fees(): HasMany
    {
        return $this->hasMany(ReservationItemFee::class);
    }

    public function seats(): HasMany
    {
        return $this->hasMany(ReservationItemSeat::class);
    }

    public function feeItems(): HasMany
    {
        return $this->hasMany(ReservationItemFee::class);
    }
    
}