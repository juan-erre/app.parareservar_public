<?php

namespace App\Filament\Platform\Resources\Notifications\Schemas;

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
                    ->label('Proceso')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'platform.entity_registered' => 'Entidad registrada',
                        'platform.pre_entity_submitted' => 'Nueva solicitud de entidad',
                        'platform.demo_account_login' => 'Acceso a cuenta demo',
                        'platform.activity_created' => 'Actividad creada',
                        'platform.ticket_payment_received' => 'Pago de entrada recibido',
                        'platform.subscription_payment_pending' => 'Pago de suscripción pendiente',
                        'platform.subscription_expired' => 'Suscripción expirada',
                        'platform.user_registered' => 'Nuevo usuario registrado',
                        default => $state ?? 'Sin especificar',
                    })
                    ->color('info'),

                TextEntry::make('data.entity_name')
                    ->label('Entidad relacionada')
                    ->placeholder('-'),

                TextEntry::make('data.pre_entity_name')
                    ->label('Pre-entidad relacionada')
                    ->placeholder('-'),

                TextEntry::make('data.user_email')
                    ->label('Usuario relacionado')
                    ->placeholder('-'),

                TextEntry::make('data.buyer_email')
                    ->label('Comprador relacionado')
                    ->placeholder('-'),

                TextEntry::make('data.user_name')
                    ->label('Nombre del usuario')
                    ->placeholder('-'),

                TextEntry::make('data.logged_in_at')
                    ->label('Fecha y hora del acceso')
                    ->placeholder('-'),

                TextEntry::make('data.access_type')
                    ->label('Tipo de acceso')
                    ->placeholder('-'),

                TextEntry::make('data.ip_address')
                    ->label('Dirección IP')
                    ->placeholder('-'),

                TextEntry::make('data.user_agent')
                    ->label('Navegador o cliente')
                    ->placeholder('-'),

                TextEntry::make('data.message')
                    ->label('Detalle')
                    ->placeholder('-'),

                TextEntry::make('notifiable_id')
                    ->label('Destinatario')
                    ->formatStateUsing(fn ($state) => match ((int) $state) {
                        1 => 'Administrador de la plataforma',
                        default => $state,
                    }),

                TextEntry::make('created_at')
                    ->label('Recibida')
                    ->dateTime(
                        'd \d\e F \d\e Y, H:i',
                        timezone: 'Europe/Madrid',
                    ),

                TextEntry::make('read_at')
                    ->label('Leída')
                    ->placeholder('No leída')
                    ->dateTime(
                        'd \d\e F \d\e Y, H:i',
                        timezone: 'Europe/Madrid',
                    ),

                KeyValueEntry::make('data')
                    ->label('Datos completos'),
            ]);
    }
}
