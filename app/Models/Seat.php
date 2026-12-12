<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Enums\ActiveStatus;

class Seat extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'venue_section_id',
        'row',
        'number',
        'label',
        'position_x',
        'position_y',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'status' => ActiveStatus::class,
            'position_x' => 'decimal:4',
            'position_y' => 'decimal:4',
        ];
    }
    
    public function venueSection(): BelongsTo
    {
        return $this->belongsTo(VenueSection::class);
    }

    public function sessionSeats(): HasMany
    {
        return $this->hasMany(SessionSeat::class);
    }
}