<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Enums\SettingType;

class EntitySetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'entity_id',
        'section',
        'key',
        'value',
        'type',
    ];

    protected function casts(): array
    {
        return [
            'type' => SettingType::class,
        ];
    }
    public function entity(): BelongsTo
    {
        return $this->belongsTo(Entity::class);
    }
}