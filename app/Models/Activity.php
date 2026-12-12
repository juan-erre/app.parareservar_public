<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Enums\ActivityStatus;
use App\Enums\ActivityVisibility;
use App\Enums\BookingType;
use OwenIt\Auditing\Auditable as AuditableTrait;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class Activity extends Model implements AuditableContract
{
    use HasFactory;
    use SoftDeletes;
    use AuditableTrait;

    protected $fillable = [
        'entity_id',
        'name_es',
        'name_en',
        'slug',
        'short_description_es',
        'short_description_en',
        'description_es',
        'description_en',
        'image',
        'publication_url',
        'performer',
        'booking_type',
        'status',
        'visibility',
        'published_at',
    ];

    protected $auditInclude = [
        'entity_id',
        'name_es',
        'name_en',
        'slug',
        'short_description_es',
        'short_description_en',
        'description_es',
        'description_en',
        'image',
        'publication_url',
        'performer',
        'booking_type',
        'status',
        'visibility',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'booking_type' => BookingType::class,
            'status' => ActivityStatus::class,
            'visibility' => ActivityVisibility::class,
            'published_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Activity $activity): void {
            if (blank($activity->image)) {
                $activity->image =
                    'imagenes/entidades/carteles/cartel_default.webp';
            }
        });
    }

    public function entity(): BelongsTo
    {
        return $this->belongsTo(Entity::class);
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(
            ActivityCategory::class,
            'activity_category',
            'activity_id',
            'category_id'
        );
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(ActivitySession::class);
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    public function consents(): HasMany
    {
        return $this->hasMany(UserConsent::class);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }
}
