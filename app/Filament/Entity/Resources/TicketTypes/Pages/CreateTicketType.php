<?php

namespace App\Filament\Entity\Resources\TicketTypes\Pages;

use App\Filament\Entity\Resources\TicketTypes\TicketTypeResource;
use App\Services\TicketTypeService;
use App\Tenancy\TenantContext;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateTicketType extends CreateRecord
{
    protected static string $resource = TicketTypeResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return app(TicketTypeService::class)->createForEntity(
            app(TenantContext::class)->entity(),
            $data,
        );
    }
}