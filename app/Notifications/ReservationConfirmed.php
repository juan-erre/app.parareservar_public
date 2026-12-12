<?php

namespace App\Notifications;

use App\Models\Reservation;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class ReservationConfirmed extends Notification
{
    public function __construct(
        private readonly Reservation $reservation,
    ) {
    }

    /**
     * Canales de envío.
     *
     * Los usuarios registrados reciben:
     * - Notificación interna.
     * - Correo electrónico.
     *
     * Los invitados reciben únicamente el correo.
     */
    public function via(object $notifiable): array
    {
        if ($notifiable instanceof AnonymousNotifiable) {
            return ['mail'];
        }

        return [
            'database',
            'mail',
        ];
    }

    /**
     * Datos de la notificación interna.
     */
    public function toDatabase(object $notifiable): array
    {
        $data = $this->reservationData();

        return [
            'event' => 'reservation.confirmed',
            'reservation_id' => $data['reservation_id'],
            'activity_name' => $data['activity_name'],
            'starts_at' => $data['starts_at'],
            'quantity' => $data['quantity'],
            'message' => 'Tu reserva ha sido confirmada.',
        ];
    }

    /**
     * Correo de confirmación de reserva.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $data = $this->reservationData();

        $mail = (new MailMessage())
            ->subject('Confirmación de reserva')
            ->greeting('¡Tu reserva está confirmada!')
            ->line('Hola ' . $data['buyer_name'] . ',')
            ->line('Tu reserva se ha confirmado correctamente.')
            ->line('Referencia de reserva: ' . $data['reservation_id'])
            ->line('Actividad: ' . $data['activity_name'])
            ->line('Fecha y hora: ' . $data['starts_at']);

        if ($data['ends_at'] !== null) {
            $mail->line('Hora de finalización: ' . $data['ends_at']);
        }

        if ($data['venue_name'] !== null) {
            $mail->line('Lugar: ' . $data['venue_name']);
        }

        if ($data['venue_address'] !== null) {
            $mail->line('Dirección: ' . $data['venue_address']);
        }

        return $mail
            ->line('Número de plazas: ' . $data['quantity'])
            ->line('Estado: Confirmada')
            ->line('Gracias por realizar tu reserva.');
    }

    /**
     * Prepara los datos comunes del correo y la notificación.
     */
    private function reservationData(): array
    {
        $reservation = $this->reservation;

        $reservation->loadMissing([
            'user',
            'activity',
            'activitySession.venue',
            'items',
        ]);

        $activity = $reservation->activity;
        $session = $reservation->activitySession;
        $venue = $session?->venue;

        $buyerName = null;

        if ($reservation->user !== null) {
            $buyerName = trim(
                ($reservation->user->first_name ?? '')
                . ' '
                . ($reservation->user->last_name ?? ''),
            );

            if (! filled($buyerName)) {
                $buyerName = $reservation->user->name;
            }
        } else {
            $buyerName = $reservation->guest_name;
        }

        $addressParts = array_filter([
            $venue?->address,
            $venue?->address_2,
            $venue?->postal_code,
            $venue?->city,
            $venue?->province,
            $venue?->country,
        ], fn ($value) => filled($value));

        return [
            'reservation_id' => $reservation->id,

            'buyer_name' => filled($buyerName)
                ? $buyerName
                : 'usuario',

            'activity_name' => $activity?->name_es
                ?? 'Actividad',

            'starts_at' => $session?->starts_at?->format('d/m/Y H:i')
                ?? 'No disponible',

            'ends_at' => $session?->ends_at?->format('H:i'),

            'venue_name' => $venue?->name_es,

            'venue_address' => count($addressParts) > 0
                ? implode(', ', $addressParts)
                : null,

            'quantity' => (int) $reservation->items->sum('quantity'),
        ];
    }
}
