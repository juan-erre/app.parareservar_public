<?php

namespace App\Filament\Entity\Resources\Reservations\Schemas;

use App\Enums\ReservationStatus;
use App\Models\Reservation;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ReservationInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Comprador')
                    ->schema([
                        TextEntry::make('buyer_name')
                            ->label('Comprador:')
                            ->state(
                                fn (Reservation $record): ?string =>
                                    $record->user?->getFilamentName()
                                    ?: $record->guest_name,
                            )
                            ->placeholder('—'),

                        TextEntry::make('buyer_email')
                            ->label('Correo electrónico:')
                            ->state(
                                fn (Reservation $record): ?string =>
                                    $record->user?->email
                                    ?: $record->guest_email,
                            )
                            ->placeholder('—'),

                        TextEntry::make('guest_phone')
                            ->label('Teléfono:')
                            ->placeholder('—'),
                    ])
                    ->columns(2),

                Section::make('Actividad y sesión')
                    ->schema([
                        TextEntry::make('activity.name_es')
                            ->label('Actividad:')
                            ->placeholder('—'),

                        TextEntry::make('activitySession.starts_at')
                            ->label('Inicio de la sesión:')
                            ->dateTime(
                                'd \d\e F \d\e Y, H:i',
                                timezone: 'Europe/Madrid',
                            )
                            ->placeholder('—'),

                        TextEntry::make('activitySession.ends_at')
                            ->label('Fin de la sesión:')
                            ->dateTime(
                                'd \d\e F \d\e Y, H:i',
                                timezone: 'Europe/Madrid',
                            )
                            ->placeholder('—'),
                    ])
                    ->columns(2),

                Section::make('Estado y vencimiento')
                    ->schema([
                        TextEntry::make('status')
                            ->label('Estado:')
                            ->badge()
                            ->color(
                                fn (ReservationStatus|string|null $state): string =>
                                    match (
                                        $state instanceof ReservationStatus
                                            ? $state
                                            : ReservationStatus::tryFrom((string) $state)
                                    ) {
                                        ReservationStatus::Pending => 'warning',
                                        ReservationStatus::Confirmed => 'success',
                                        ReservationStatus::Cancelled => 'danger',
                                        ReservationStatus::Expired => 'gray',
                                        default => 'gray',
                                    },
                            )
                            ->formatStateUsing(
                                fn (ReservationStatus|string|null $state): string =>
                                    match (
                                        $state instanceof ReservationStatus
                                            ? $state
                                            : ReservationStatus::tryFrom((string) $state)
                                    ) {
                                        ReservationStatus::Pending => 'Pendiente',
                                        ReservationStatus::Confirmed => 'Confirmada',
                                        ReservationStatus::Cancelled => 'Cancelada',
                                        ReservationStatus::Expired => 'Expirada',
                                        default => '—',
                                    },
                            ),

                        TextEntry::make('expires_at')
                            ->label('Vence:')
                            ->dateTime(
                                'd \d\e F \d\e Y, H:i',
                                timezone: 'Europe/Madrid',
                            )
                            ->placeholder('—')
                            ->hidden(),

                        TextEntry::make('cancelled_at')
                            ->label('Cancelada el:')
                            ->dateTime(
                                'd \d\e F \d\e Y, H:i',
                                timezone: 'Europe/Madrid',
                            )
                            ->placeholder('—'),

                        TextEntry::make('expired_at')
                            ->label('Expirada el:')
                            ->dateTime(
                                'd \d\e F \d\e Y, H:i',
                                timezone: 'Europe/Madrid',
                            )
                            ->placeholder('—'),
                    ])
                    ->columns(2),

                Section::make('Importes de la reserva')
                    ->schema([
                        TextEntry::make('subtotal')
                            ->label('Subtotal')
                            ->money('EUR')
                            ->hidden(),

                        TextEntry::make('discount')
                            ->label('Descuento')
                            ->money('EUR')
                            ->hidden(),

                        TextEntry::make('tax')
                            ->label('Impuestos')
                            ->money('EUR')
                            ->hidden(),

                        TextEntry::make('fees')
                            ->label('Tasas')
                            ->money('EUR')
                            ->hidden(),

                        TextEntry::make('fee_tax')
                            ->label('Impuestos de tasas')
                            ->money('EUR')
                            ->hidden(),

                        TextEntry::make('donation')
                            ->label('Donación')
                            ->money('EUR')
                            ->hidden(),

                        TextEntry::make('platform_commission')
                            ->label('Comisión de plataforma')
                            ->money('EUR')
                            ->hidden(),

                        TextEntry::make('total')
                            ->label('Total:')
                            ->money('EUR')
                            ->weight('bold'),
                    ])
                    ->columns(2),
            ]);
    }
}
