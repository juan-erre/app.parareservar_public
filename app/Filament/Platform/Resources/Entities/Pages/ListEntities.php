<?php

namespace App\Filament\Platform\Resources\Entities\Pages;

use App\Filament\Platform\Resources\Entities\EntityResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListEntities extends ListRecords
{
    protected static string $resource = EntityResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    public function getSubheading(): ?string
    {
        return 'Nota: operaciones CRUD solo para platform_admin, los usuarios de la propia entidad solo puede consultar y editar algún dato. Cualquier usuario puede enviar una pre-entidad para registrar pero platform_admin debe aceptarla. Único plan seleccionable "Free" (sin cobros) en v1.0 y solo por el platform_admin.';
    }
}