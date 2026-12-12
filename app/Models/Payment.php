<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Enums\PaymentStatus;
use App\Enums\RefundStatus;
use App\Models\Refund;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'provider',
        'provider_payment_id',
        'status',
        'amount',
        'payment_method',
        'metadata',
        'paid_at',
        'failed_at',
        'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => PaymentStatus::class,
            'amount' => 'decimal:2',
            'metadata' => 'array',
            'paid_at' => 'datetime',
            'failed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }

    public function completedRefundAmount(): float
    {
        return round(
            (float) $this->refunds()
                ->where('status', RefundStatus::Completed->value)
                ->sum('amount'),
            2,
        );
    }

    public function pendingRefundAmount(): float
    {
        return round(
            (float) $this->refunds()
                ->where('status', RefundStatus::Pending->value)
                ->sum('amount'),
            2,
        );
    }

    public function refundableAmount(): float
    {
        return round(
            (float) $this->amount
                - $this->completedRefundAmount()
                - $this->pendingRefundAmount(),
            2,
        );
    }

    public function isFullyRefunded(): bool
    {
        return $this->refundableAmount() === 0.0;
    }
}
