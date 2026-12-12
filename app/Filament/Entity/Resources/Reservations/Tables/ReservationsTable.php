<?php

namespace App\Filament\Entity\Resources\Reservations\Tables;

use App\Enums\ReservationStatus;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use App\Models\Reservation;

class ReservationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')
                    ->label('Referencia')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('buyer_name')
                    ->label('Comprador')
                    ->state(
                        fn (Reservation $record): ?string =>
                            $record->user?->getFilamentName()
                            ?: $record->guest_name,
                    )
                    ->placeholder('—'),

                TextColumn::make('buyer_email')
                    ->label('Correo')
                    ->state(
                        fn (Reservation $record): ?string =>
                            $record->user?->email
                            ?: $record->guest_email,
                    )
                    ->placeholder('—'),

                TextColumn::make('activity.name_es')
                    ->label('Actividad')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('activitySession.starts_at')
                    ->label('Sesión')
                    ->dateTime(
                        'd \d\e F \d\e Y, H:i',
                        timezone: 'Europe/Madrid',
                    )
                    ->sortable(),

                TextColumn::make('status')
                    ->label('Estado')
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
                    )
                    ->sortable(),

                TextColumn::make('created_at')
                    ->label('Creada')
                    ->dateTime(
                        'd \d\e F \d\e Y, H:i',
                        timezone: 'Europe/Madrid',
                    )
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Estado')
                    ->options(
                        collect(ReservationStatus::cases())
                            ->mapWithKeys(
                                fn (ReservationStatus $status): array => [
                                    $status->value => match ($status) {
                                        ReservationStatus::Pending => 'Pendiente',
                                        ReservationStatus::Confirmed => 'Confirmada',
                                        ReservationStatus::Cancelled => 'Cancelada',
                                        ReservationStatus::Expired => 'Expirada',
                                    },
                                ],
                            )
                            ->all(),
                    ),
            ])
            ->recordActions([
                ViewAction::make(),
            ])
            ->defaultSort('created_at', 'desc');
    }
}