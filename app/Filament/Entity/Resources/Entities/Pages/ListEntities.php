<?php

namespace App\Filament\Entity\Resources\Entities\Pages;

use App\Filament\Entity\Resources\Entities\EntityResource;
use App\Tenancy\TenantContext;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListEntities extends ListRecords
{
    protected static string $resource = EntityResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('editEntity')
                ->label('Editar entidad')
                ->icon(Heroicon::PencilSquare)
                ->url(fn (): string => EntityResource::getUrl('edit', [
                    'record' => app(TenantContext::class)->id(),
                ]))
                ->visible(function (): bool {
                    $entity = EntityResource::getEloquentQuery()->first();

                    return $entity !== null
                        && EntityResource::canEdit($entity);
                }),
        ];
    }
}
