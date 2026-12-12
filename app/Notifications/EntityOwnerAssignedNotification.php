<?php

namespace App\Notifications;

use App\Models\Entity;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

// Aviso al usuario de que se creó una entidad (por el platform_admin) y él es el propietario
class EntityOwnerAssignedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public Entity $entity,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $loginUrl = url('/entidad/login');

        return (new MailMessage())
            ->subject('Tu entidad ya está registrada en Parareservar.es')
            ->greeting('Hola, '.$notifiable->first_name)
            ->line(
                'Se ha creado una entidad en Parareservar.es y has sido asignado como su propietario.',
            )
            ->line('Entidad: '.$this->entity->name)
            ->line(
                'Podrás acceder al panel de gestión de tu entidad una vez que esta se encuentre habilitada.',
            )
            ->action('Acceder a mi entidad', $loginUrl)
            ->line(
                'Accede utilizando tu dirección de correo electrónico y tu contraseña habituales.',
            )
            ->line(
                'Si no esperabas recibir esta notificación, ponte en contacto con el equipo de soporte.',
            );
    }
}
