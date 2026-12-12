<?php

namespace App\Notifications;

use App\Enums\RoleName;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class EntityRoleAssignedNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly string $entityName,
        private readonly string $role,
        private readonly ?string $previousRole = null,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $roleLabel = $this->getRoleLabel($this->role);

        $mail = (new MailMessage())
            ->subject(
                $this->previousRole === null
                    ? 'Se te ha asignado un rol en una entidad'
                    : 'Tu rol en una entidad ha sido actualizado',
            )
            ->greeting('Hola, ' . $notifiable->first_name);

        if ($this->previousRole === null) {
            $mail
                ->line('Se te ha asignado acceso a una entidad en nuestra plataforma.')
                ->line('**Rol asignado:** ' . $roleLabel);
        } else {
            $mail
                ->line('El rol que tienes asignado en una entidad ha sido modificado.')
                ->line(
                    '**Rol anterior:** '
                    . $this->getRoleLabel($this->previousRole),
                )
                ->line('**Nuevo rol:** ' . $roleLabel);
        }

        return $mail
            ->line('**Entidad:** ' . $this->entityName)
            ->line('Puedes acceder a la plataforma utilizando tu cuenta.')
            ->action(
                'Acceder a la plataforma',
                url('/entidad/login'),
            )
            ->line(
                'Si tienes alguna duda, ponte en contacto con el administrador de la entidad.',
            );
    }

    private function getRoleLabel(string $role): string
    {
        return match ($role) {
            RoleName::Admin->value => 'Administrador',
            RoleName::Manager->value => 'Gestor',
            RoleName::Staff->value => 'Personal',
            default => $role,
        };
    }
}
