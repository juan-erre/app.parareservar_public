<?php

namespace App\Filament\Entity\Resources\EntityMembers\Pages;

use App\Filament\Entity\Resources\EntityMembers\EntityMemberResource;
use Filament\Resources\Pages\ListRecords;

class ListEntityMembers extends ListRecords
{
    protected static string $resource = EntityMemberResource::class;
}