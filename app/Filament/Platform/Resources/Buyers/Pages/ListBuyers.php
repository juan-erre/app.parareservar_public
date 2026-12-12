<?php

namespace App\Filament\Platform\Resources\Buyers\Pages;

use App\Filament\Platform\Resources\Buyers\BuyerResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListBuyers extends ListRecords
{
    protected static string $resource = BuyerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Crear usuario'),
        ];
    }

    public function getSubheading(): ?string
    {
        return 'Nota: evitar CRUD por platform_admin, debe hacerlo el propio usuario. El registro requiere siempre confirmación de email por el usuario';
    }
}