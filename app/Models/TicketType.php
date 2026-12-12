<?php

namespace App\Models;

use App\Enums\ActiveStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Auditable as AuditableTrait;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class TicketType extends Model implements AuditableContract
{
    use HasFactory;
    use SoftDeletes;
    use AuditableTrait;

    protected $fillable = [
        'entity_id',
        'name_es',
        'name_en',
        'description_es',
        'description_en',
        'status',
        'sort_order',
        'is_nominative',
        'is_transferable',
    ];

    protected $auditInclude = [
        'entity_id',
        'name_es',
        'name_en',
        'description_es',
        'description_en',
        'status',
        'sort_order',
        'is_nominative',
        'is_transferable',
    ];

    protected function casts(): array
    {
        return [
            'status' => ActiveStatus::class,
            'sort_order' => 'integer',
            'is_nominative' => 'boolean',
            'is_transferable' => 'boolean',
        ];
    }

    public function entity(): BelongsTo
    {
        return $this->belongsTo(Entity::class);
    }

    public function sessionTicketTypes(): HasMany
    {
        return $this->hasMany(SessionTicketType::class);
    }
}
