<?php

namespace App\Filament\Entity\Resources\EntityInvitations\Pages;

use App\Filament\Entity\Resources\EntityInvitations\EntityInvitationResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListEntityInvitations extends ListRecords
{
    protected static string $resource = EntityInvitationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Enviar invitación'),
        ];
    }
}
