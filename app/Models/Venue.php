<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Enums\ActiveStatus;
use OwenIt\Auditing\Auditable as AuditableTrait;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class Venue extends Model implements AuditableContract
{
    use HasFactory;
    use SoftDeletes;
    use AuditableTrait;

    protected $fillable = [
        'entity_id',
        'name_es',
        'name_en',
        'slug',
        'description_es',
        'description_en',
        'address',
        'address_2',
        'city',
        'postal_code',
        'province',
        'country',
        'latitude',
        'longitude',
        'capacity',
        'status',
    ];

    protected $auditInclude = [
        'entity_id',
        'name_es',
        'name_en',
        'code',
        'type',
        'calculation_type',
        'value',
        'tax_rate',
        'application',
        'is_optional',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'status' => ActiveStatus::class,
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'capacity' => 'integer',
        ];
    }

    public function entity(): BelongsTo
    {
        return $this->belongsTo(Entity::class);
    }

    public function sections(): HasMany
    {
        return $this->hasMany(VenueSection::class);
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(ActivitySession::class);
    }
}