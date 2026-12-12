<?php

namespace App\Filament\Platform\Resources\Notifications\Pages;

use App\Filament\Platform\Resources\Notifications\NotificationResource;
use Filament\Resources\Pages\ViewRecord;

class ViewNotification extends ViewRecord
{
    protected static string $resource = NotificationResource::class;

    // marcar una notificación como leída automáticamente cuando el usuario abre su página de detalle.
    public function mount(int|string $record): void
    {
        parent::mount($record);

        if ($this->record->read_at === null) {
            $this->record->markAsRead();
            $this->record->refresh();
        }
    }
}