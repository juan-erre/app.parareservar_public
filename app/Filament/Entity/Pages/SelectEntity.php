<?php

namespace App\Filament\Entity\Pages;

use App\Http\Middleware\SetFilamentEntityContext;
use App\Models\Entity;
use App\Services\AccessibleEntityService;
use Filament\Pages\Page;
use Illuminate\Database\Eloquent\Collection;

class SelectEntity extends Page
{
    protected string $view = 'filament.entity.pages.select-entity';

    protected static ?string $title = 'Seleccionar entidad';

    protected static bool $shouldRegisterNavigation = false;

    public static function canAccess(): bool
    {
        return app(
            AccessibleEntityService::class,
        )->queryFor(auth()->user())->count() > 1;
    }

    public function getEntities(): Collection
    {
        return app(AccessibleEntityService::class)
            ->queryFor(auth()->user())
            ->get();
    }

    public function selectEntity(int $entityId): void
    {
        $entity = app(AccessibleEntityService::class)
            ->queryFor(auth()->user())
            ->findOrFail($entityId);

        session()->put(
            SetFilamentEntityContext::SESSION_KEY,
            $entity->getKey(),
        );

        $this->redirect(
            route('filament.entity.pages.dashboard'),
        );
    }
}
