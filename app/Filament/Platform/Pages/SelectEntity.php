<?php

namespace App\Filament\Platform\Pages;

use App\Enums\EntityStatus;
use App\Http\Middleware\SetFilamentEntityContext;
use App\Models\Entity;
use Filament\Pages\Page;
use Illuminate\Database\Eloquent\Collection;
use UnitEnum;

// Controla la vista que permite seleccionar una entidad (y pudiendo acceder asi a su backoffice)
class SelectEntity extends Page
{
    protected string $view = 'filament.platform.pages.select-entity';

    protected static ?string $title = 'Acceder a una entidad activa (Solo lectura)';

    protected static UnitEnum|string|null $navigationGroup = 'Entidades';

    protected static ?int $navigationSort = 20;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-building-office-2';

    public static function canAccess(): bool
    {
        return auth()->user()?->is_platform_admin === true;
    }

    public function getEntities(): Collection
    {
        return Entity::query()
            ->where(
                'status',
                EntityStatus::Active->value,
            )
            ->orderBy('name')
            ->get();
    }

    public function selectEntity(int $entityId): void
    {
        $entity = Entity::query()
            ->where(
                'status',
                EntityStatus::Active->value,
            )
            ->findOrFail($entityId);

        session()->put(
            SetFilamentEntityContext::SESSION_KEY,
            $entity->id,
        );

        $this->redirect(
            route('filament.entity.pages.dashboard'),
        );
    }
}