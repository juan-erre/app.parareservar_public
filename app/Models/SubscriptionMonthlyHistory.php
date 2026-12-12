<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubscriptionMonthlyHistory extends Model
{
    protected $table = 'subscription_monthly_history';

    protected $fillable = [
        'entity_id',
        'year',
        'month',
        'status',
        'subscription_id',
        'plan_id',
        'plan_name',
        'price_monthly',
        'price_yearly',
        'billing_period',
        'recorded_at',
        'recorded_by',
        'annual_payment',
        'archived_at',
    ];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'month' => 'integer',
            'price_monthly' => 'decimal:2',
            'price_yearly' => 'decimal:2',
            'recorded_at' => 'datetime',
            'recorded_by' => 'integer',
            'annual_payment' => 'boolean',
            'archived_at' => 'datetime',
        ];
    }

    public function entity(): BelongsTo
    {
        return $this->belongsTo(Entity::class);
    }
}
