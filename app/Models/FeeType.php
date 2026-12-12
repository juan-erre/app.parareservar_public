<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Enums\ActiveStatus;
use App\Enums\FeeApplication;
use App\Enums\FeeCalculationType;
use App\Enums\FeeKind;
use OwenIt\Auditing\Auditable as AuditableTrait;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class FeeType extends Model implements AuditableContract
{
    use HasFactory;
    use SoftDeletes;
    use AuditableTrait;

    protected $fillable = [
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
            'type' => FeeKind::class,
            'calculation_type' => FeeCalculationType::class,
            'application' => FeeApplication::class,
            'status' => ActiveStatus::class,
            'value' => 'decimal:2',
            'tax_rate' => 'decimal:2',
            'is_optional' => 'boolean',
        ];
    }

    public function entity(): BelongsTo
    {
        return $this->belongsTo(Entity::class);
    }
}
