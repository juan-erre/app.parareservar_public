<?php

namespace App\Filament\Entity\Resources\Notifications\Pages;

use App\Filament\Entity\Resources\Notifications\NotificationResource;
use Filament\Resources\Pages\ListRecords;

class ListNotifications extends ListRecords
{
    protected static string $resource = NotificationResource::class;
}
