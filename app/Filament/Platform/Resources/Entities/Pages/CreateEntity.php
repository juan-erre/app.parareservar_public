<?php

namespace App\Filament\Platform\Resources\Entities\Pages;

use App\Filament\Platform\Resources\Entities\EntityResource;
use App\Models\Entity;
use App\Services\PlatformEntityService;
use Filament\Resources\Pages\CreateRecord;

class CreateEntity extends CreateRecord
{
    protected static string $resource = EntityResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (! filled($data['logo'] ?? null)) {
            $data['logo'] = 'imagenes/entidades/logos/logo_default.webp';
        }

        return $data;
    }

    protected function handleRecordCreation(array $data): Entity
    {
        return app(PlatformEntityService::class)->create($data);
    }
}
