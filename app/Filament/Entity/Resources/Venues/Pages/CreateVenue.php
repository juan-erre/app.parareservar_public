<?php

namespace App\Filament\Entity\Resources\Venues\Pages;

use App\Filament\Entity\Resources\Venues\VenueResource;
use App\Services\VenueService;
use App\Tenancy\TenantContext;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateVenue extends CreateRecord
{
    protected static string $resource = VenueResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $entity = app(TenantContext::class)->entity();

        return app(VenueService::class)->create($entity, $data);
    }
}
