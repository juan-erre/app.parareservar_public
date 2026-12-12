<?php

namespace App\Filament\Entity\Resources\Tickets\Schemas;

use App\Enums\TicketStatus;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class TicketInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Información de la entrada')
                    ->schema([
                        TextEntry::make('code')
                            ->label('Código:'),

                        TextEntry::make('uuid')
                            ->label('Identificador UUID:')
                            ->copyable(),

                        TextEntry::make('status')
                            ->label('Estado:')
                            ->badge()
                            ->color(
                                fn (TicketStatus|string|null $state): string =>
                                    match (
                                        $state instanceof TicketStatus
                                            ? $state
                                            : TicketStatus::tryFrom((string) $state)
                                    ) {
                                        TicketStatus::Issued => 'success',
                                        TicketStatus::Used => 'info',
                                        TicketStatus::Cancelled => 'danger',
                                        TicketStatus::Refunded => 'gray',
                                        TicketStatus::Expired => 'warning',
                                        default => 'gray',
                                    },
                            )
                            ->formatStateUsing(
                                fn (TicketStatus|string|null $state): string =>
                                    match (
                                        $state instanceof TicketStatus
                                            ? $state
                                            : TicketStatus::tryFrom((string) $state)
                                    ) {
                                        TicketStatus::Issued => 'Emitida',
                                        TicketStatus::Used => 'Utilizada',
                                        TicketStatus::Cancelled => 'Cancelada',
                                        TicketStatus::Refunded => 'Reembolsada',
                                        TicketStatus::Expired => 'Expirada',
                                        default => '—',
                                    },
                            ),

                        TextEntry::make('issued_at')
                            ->label('Fecha de emisión:')
                            ->dateTime(
                                'd \d\e F \d\e Y, H:i',
                                timezone: 'Europe/Madrid',
                            )
                            ->placeholder('—'),

                        TextEntry::make('used_at')
                            ->label('Fecha de validación:')
                            ->dateTime(
                                'd \d\e F \d\e Y, H:i',
                                timezone: 'Europe/Madrid',
                            )
                            ->placeholder('—'),

                        TextEntry::make('cancelled_at')
                            ->label('Fecha de cancelación:')
                            ->dateTime(
                                'd \d\e F \d\e Y, H:i',
                                timezone: 'Europe/Madrid',
                            )
                            ->placeholder('—'),

                        TextEntry::make('refunded_at')
                            ->label('Fecha de reembolso:')
                            ->dateTime(
                                'd \d\e F \d\e Y, H:i',
                                timezone: 'Europe/Madrid',
                            )
                            ->placeholder('—'),
                    ])
                    ->columns(2),

                
                Section::make('Actividad y sesión')
                    ->schema([
                        TextEntry::make('activity.name_es')
                            ->label('Actividad')
                            ->placeholder('—'),

                        TextEntry::make('activitySession.starts_at')
                            ->label('Inicio de sesión')
                            ->dateTime(
                                'd \d\e F \d\e Y, H:i',
                                timezone: 'Europe/Madrid',
                            )
                            ->placeholder('—'),

                        TextEntry::make('sessionTicketType.ticketType.name_es')
                            ->label('Tipo de entrada')
                            ->placeholder('—'),

                        TextEntry::make('session_seat_id')
                            ->label('Asiento')
                            ->placeholder('Sin asiento asignado'),
                    ])
                    ->columns(2),

                Section::make('Titular')
                    ->schema([
                        TextEntry::make('holder_name')
                            ->label('Nombre:')
                            ->placeholder('—'),

                        TextEntry::make('holder_email')
                            ->label('Correo electrónico:')
                            ->placeholder('—'),

                        TextEntry::make('holder_phone')
                            ->label('Teléfono:')
                            ->placeholder('—'),
                    ])
                    ->columns(2),

                Section::make('Comprador')
                    ->schema([
                        TextEntry::make('order.number')
                            ->label('Número de pedido:')
                            ->placeholder('—'),

                        TextEntry::make('order.user.first_name')
                            ->label('Nombre del usuario:')
                            ->placeholder('Comprador invitado'),

                        TextEntry::make('order.user.email')
                            ->label('Correo electronico:')
                            ->placeholder('—'),

                        TextEntry::make('order.guest_email')
                            ->label('Correo como usuario invitado:')
                            ->placeholder('—'),
                    ])
                    ->columns(2),

            ]);
    }
}