<?php

namespace App\Notifications;

use App\Models\EntityInvitation;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class EntityInvitationNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly EntityInvitation $invitation,
        private readonly string $plainToken,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $this->invitation->loadMissing(['entity', 'inviter']);

        $url = route('invitations.accept').'#token='.urlencode($this->plainToken);

        $inviterName = $this->invitation->inviter?->getFilamentName()
            ?: 'El equipo de la plataforma';

        return (new MailMessage())
            ->subject('Invitación para unirte a una entidad')
            ->greeting('Hola')
            ->line(
                $inviterName
                . ' te ha invitado a unirte a '
                . $this->invitation->entity->name
                . '.',
            )
            ->line(
                'Rol propuesto: '
                . $this->invitation->role->value
                . '.',
            )
            ->line(
                'La invitación caduca el '
                . $this->invitation->expires_at->format('d/m/Y H:i')
                . '.',
            )
            ->action('Consultar invitación', $url)
            ->line(
                'La membresía no se creará hasta que aceptes la invitación '
                . 'con una cuenta cuyo correo coincida con el destinatario.',
            )
            ->line(
                'Si no esperabas esta invitación, puedes ignorar este correo.',
            );
    }
}
