<?php

namespace App\Filament\Platform\Resources\Notifications\Pages;

use App\Filament\Platform\Resources\Notifications\NotificationResource;
use App\Services\NotificationCleanupService;
use Filament\Resources\Pages\ListRecords;

class ListNotifications extends ListRecords
{
    protected static string $resource = NotificationResource::class;

    public function mount(): void
    {
        parent::mount();

        app(NotificationCleanupService::class)
            ->deleteExpiredReadNotifications();
    }

    public function getSubheading(): ?string
    {
        return 'Nota: Las notificaciones leídas serán borradas tras 90 días (al acceder al resource).';
    }
}
