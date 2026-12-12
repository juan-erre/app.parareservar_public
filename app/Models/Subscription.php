<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Enums\BillingPeriod;
use App\Enums\SubscriptionStatus;
use App\Models\SubscriptionMonthlyPayment;

class Subscription extends Model
{
    use HasFactory;

    protected $fillable = [
        'entity_id',
        'plan_id',
        'status',
        'provider',
        'provider_subscription_id',
        'billing_period',
        'starts_at',
        'ends_at',
        'trial_ends_at',
        'cancelled_at',
        'annual_payment_until',
        'annual_payment_started_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => SubscriptionStatus::class,
            'billing_period' => BillingPeriod::class,
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'trial_ends_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'annual_payment_until' => 'date',
            'annual_payment_started_at' => 'date',
        ];
    }
    
    public function entity(): BelongsTo
    {
        return $this->belongsTo(Entity::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(SubscriptionItem::class);
    }

    public function monthlyPayments(): HasMany
    {
        return $this->hasMany(SubscriptionMonthlyPayment::class);
    }
}