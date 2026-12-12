<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Enums\LegalDocumentStatus;
use App\Enums\LegalDocumentType;

class LegalDocument extends Model
{
    use HasFactory;

    protected $fillable = [
        'entity_id',
        'type',
        'version',
        'title_es',
        'title_en',
        'url',
        'content_hash',
        'status',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => LegalDocumentStatus::class,
            'published_at' => 'datetime',
        ];
    }
    
    public function entity(): BelongsTo
    {
        return $this->belongsTo(Entity::class);
    }

    public function consents(): HasMany
    {
        return $this->hasMany(UserConsent::class);
    }
    
    // Este método solo devuelve documentos globales publicados cuya fecha de publicación ya ha llegado. Si no existe ninguno, devuelve null.
    public static function findLatestPublishedGlobal(
        LegalDocumentType $type,
    ): ?self {
        return static::query()
            ->whereNull('entity_id')
            ->where('type', $type->value)
            ->where('status', LegalDocumentStatus::Published)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->first();
    }
}
