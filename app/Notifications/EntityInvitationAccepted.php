<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

final class EntityInvitationAccepted extends Notification
{
    public function __construct(
        private readonly int $invitationId,
        private readonly int $entityId,
        private readonly string $entityName,
        private readonly int $userId,
        private readonly string $userName,
        private readonly string $userEmail,
        private readonly string $role,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'event' => 'entity.invitation_accepted',
            'invitation_id' => $this->invitationId,
            'entity_id' => $this->entityId,
            'entity_name' => $this->entityName,
            'user_id' => $this->userId,
            'user_name' => $this->userName,
            'user_email' => $this->userEmail,
            'role' => $this->role,
            'message' => "{$this->userName} ha aceptado la invitación para incorporarse a la entidad.",
        ];
    }
}
