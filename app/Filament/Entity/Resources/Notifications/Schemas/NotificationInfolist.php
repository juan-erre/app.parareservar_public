<?php

namespace App\Filament\Entity\Resources\Notifications\Schemas;

use Filament\Infolists\Components\KeyValueEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class NotificationInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('data.event')
                    ->label('Proceso:')
                    ->badge()
                    ->color('info')
                    ->formatStateUsing(
                        fn (?string $state): string => match ($state) {
                            'entity.ticket_payment_received' =>
                                'Pago de entradas recibido',
                            'entity.subscription_payment_pending' =>
                                'Pago de suscripción pendiente',
                            'entity.subscription_expired' =>
                                'Suscripción caducada',
                            'entity.invitation_accepted' =>
                                'Invitación aceptada',
                            'entity.reservation_completed' =>
                                'Reserva completada',
                            default => $state ?? 'Sin especificar',
                        },
                    ),

                TextEntry::make('data.user_email')
                    ->label('Usuario relacionado:')
                    ->placeholder('-'),

                TextEntry::make('data.buyer_email')
                    ->label('Comprador relacionado:')
                    ->placeholder('-'),

                TextEntry::make('data.message')
                    ->label('Detalle:')
                    ->placeholder('Sin detalle'),

                TextEntry::make('created_at')
                    ->label('Recibida:')
                    ->dateTime(
                        'd \d\e F \d\e Y, H:i',
                        timezone: 'Europe/Madrid',
                    ),

                TextEntry::make('read_at')
                    ->label('Leída:')
                    ->placeholder('Todavía no leída')
                    ->dateTime(
                        'd \d\e F \d\e Y, H:i',
                        timezone: 'Europe/Madrid',
                    ),

                KeyValueEntry::make('data')
                    ->label('Datos de la notificación'),
            ]);
    }
}
