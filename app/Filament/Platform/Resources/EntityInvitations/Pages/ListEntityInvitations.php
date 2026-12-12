<?php

namespace App\Filament\Platform\Resources\EntityInvitations\Pages;

use App\Filament\Platform\Resources\EntityInvitations\EntityInvitationResource;
use Filament\Resources\Pages\ListRecords;

class ListEntityInvitations extends ListRecords
{
    protected static string $resource = EntityInvitationResource::class;

    public function getSubheading(): ?string
    {
        return 'Nota: solo para consulta';
    }

}