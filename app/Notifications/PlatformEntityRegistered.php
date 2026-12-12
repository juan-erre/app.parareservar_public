<?php

namespace App\Notifications;

use App\Models\Entity;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

// Notificación al crear una entidad
class PlatformEntityRegistered extends Notification
{
    use Queueable;

    public function __construct(
        private readonly int $entityId,
        private readonly string $entityName,
        private readonly string $entitySlug,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'event' => 'platform.entity_registered',
            'entity_id' => $this->entityId,
            'entity_name' => $this->entityName,
            'entity_slug' => $this->entitySlug,
        ];
    }
}