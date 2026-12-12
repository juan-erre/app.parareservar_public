<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlanCommissionTier extends Model
{
    use HasFactory;

    protected $fillable = [
        'plan_id',
        'min_pvp',
        'max_pvp',
        'percentage',
    ];

    protected function casts(): array
    {
        return [
            'min_pvp' => 'decimal:2',
            'max_pvp' => 'decimal:2',
            'percentage' => 'decimal:2',
        ];
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }
}