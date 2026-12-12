<?php

namespace App\Notifications;

use App\Enums\PreEntityStatus;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

class PreEntityReviewResult extends Notification
{
    use Queueable;

    public function __construct(
        private readonly PreEntityStatus $status,
        private readonly string $preEntityName,
        private readonly ?string $rejectionReason = null,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return match ($this->status) {
            PreEntityStatus::Approved => $this->approvedMail(),
            PreEntityStatus::Rejected => $this->rejectedMail(),
            PreEntityStatus::NeedsInformation => $this->needsInformationMail(),
            default => throw new \LogicException(
                'No se puede enviar un correo para este estado de solicitud.',
            ),
        };
    }

    private function approvedMail(): MailMessage
    {
        return (new MailMessage())
            ->subject('Tu solicitud de entidad ha sido aprobada')
            ->greeting('¡Enhorabuena!')
            ->line('Tu solicitud para registrar la entidad «' . $this->preEntityName . '» ha sido aprobada.')
            ->line('La entidad ya ha sido registrada en la plataforma.')
            ->line('Puedes acceder con tu cuenta desde el panel de entidad.')
            ->action('Acceder a la plataforma', URL::to('/entidad/login'))
            ->salutation('Equipo de plataforma');
    }

    private function rejectedMail(): MailMessage
    {
        $mail = (new MailMessage())
            ->subject('Actualización de tu solicitud de entidad')
            ->greeting('Hola,')
            ->line('Hemos revisado tu solicitud para registrar la entidad «' . $this->preEntityName . '».')
            ->line('Lamentamos informarte de que la solicitud ha sido rechazada.');

        if (filled($this->rejectionReason)) {
            $mail->line('Motivo del rechazo:')
                ->line($this->rejectionReason);
        }

        return $mail
            ->line('Si necesitas alguna aclaración, puedes contactar con el equipo de plataforma.')
            ->salutation('Equipo de plataforma');
    }

    private function needsInformationMail(): MailMessage
    {
        return (new MailMessage())
            ->subject('Tu solicitud de entidad necesita información adicional')
            ->greeting('Hola,')
            ->line('Hemos revisado tu solicitud para registrar la entidad «' . $this->preEntityName . '».')
            ->line('Para poder continuar con la revisión, necesitamos información adicional.')
            ->line('El equipo de plataforma se pondrá en contacto contigo por un canal externo para explicarte qué información necesitamos.')
            ->line('Por el momento, no es necesario que respondas a este correo.')
            ->salutation('Equipo de plataforma');
    }
}
