<?php

namespace App\Notifications;

use App\Filament\Platform\Resources\PreEntities\PreEntityResource;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PlatformPreEntitySubmitted extends Notification
{
    use Queueable;

    public function __construct(
        private readonly int $preEntityId,
        private readonly string $preEntityName,
        private readonly string $applicantName,
        private readonly string $applicantEmail,
    ) {
    }

    public function via(object $notifiable): array
    {
        return [
            'database',
            'mail',
        ];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'event' => 'platform.pre_entity_submitted',
            'pre_entity_id' => $this->preEntityId,
            'pre_entity_name' => $this->preEntityName,
            'applicant_name' => $this->applicantName,
            'applicant_email' => $this->applicantEmail,
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = PreEntityResource::getUrl(
            'view',
            ['record' => $this->preEntityId],
            panel: 'platform',
        );

        return (new MailMessage())
            ->subject('Nueva solicitud de entidad pendiente de revisión')
            ->greeting('Hola,')
            ->line('Se ha recibido una nueva solicitud de registro de entidad.')
            ->line('Entidad: ' . $this->preEntityName)
            ->line('Solicitante: ' . $this->applicantName)
            ->line('Email del solicitante: ' . $this->applicantEmail)
            ->line('La solicitud está pendiente de revisión y aprobación.')
            ->action('Revisar solicitud', $url)
            ->salutation('Equipo de plataforma');
    }
}
