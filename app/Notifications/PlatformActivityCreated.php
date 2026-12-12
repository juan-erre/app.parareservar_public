<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

// Notificación al crear una actividad
class PlatformActivityCreated extends Notification
{
    use Queueable;

    public function __construct(
        private readonly int $activityId,
        private readonly int $entityId,
        private readonly string $activityName,
        private readonly string $entityName = 'Entidad',
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'event' => 'platform.activity_created',
            'activity_id' => $this->activityId,
            'activity_name' => $this->activityName,
            'entity_id' => $this->entityId,
            'entity_name' => $this->entityName,
        ];
    }
}
