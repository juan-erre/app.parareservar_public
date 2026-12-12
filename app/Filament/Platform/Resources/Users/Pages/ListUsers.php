<?php

namespace App\Filament\Platform\Resources\Users\Pages;

use App\Filament\Platform\Resources\Users\UserResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListUsers extends ListRecords
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Crear usuario'),
        ];
    }

    public function getSubheading(): ?string
    {
        return 'Nota: evitar CRUD por platform_admin, debe hacerlo el propio usuario + invitación desde un tenant. Además, crear y editar por platform_admin se salta la invitación';
    }
}