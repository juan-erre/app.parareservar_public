<?php

namespace App\Filament\Entity\Resources\Activities\Tables;

use App\Enums\ActivityStatus;
use App\Enums\BookingType;
use App\Models\Activity;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class ActivitiesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name_es')
                    ->label('Actividad')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),

                TextColumn::make('booking_type')
                    ->label('Frecuencia')
                    ->formatStateUsing(
                        fn (BookingType|string|null $state): string => match (
                            $state instanceof BookingType
                                ? $state
                                : BookingType::tryFrom((string) $state)
                        ) {
                            BookingType::Session => 'Por sesiones',
                            BookingType::SingleEvent => 'Evento único',
                            default => '—',
                        },
                    )
                    ->color(
                        fn (BookingType|string|null $state): string => match (
                            $state instanceof BookingType
                                ? $state
                                : BookingType::tryFrom((string) $state)
                        ) {
                            BookingType::Session => 'info',
                            BookingType::SingleEvent => 'primary',
                            default => 'gray',
                        },
                    )
                    ->sortable(),

                TextColumn::make('status')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(
                        fn (ActivityStatus|string|null $state): string => match (
                            $state instanceof ActivityStatus
                                ? $state
                                : ActivityStatus::tryFrom((string) $state)
                        ) {
                            ActivityStatus::Draft => 'Borrador',
                            ActivityStatus::Published => 'Publicada',
                            ActivityStatus::Cancelled => 'Cancelada',
                            ActivityStatus::Archived => 'Archivada',
                            default => '—',
                        },
                    )
                    ->color(
                        fn (ActivityStatus|string|null $state): string => match (
                            $state instanceof ActivityStatus
                                ? $state
                                : ActivityStatus::tryFrom((string) $state)
                        ) {
                            ActivityStatus::Draft => 'gray',
                            ActivityStatus::Published => 'success',
                            ActivityStatus::Cancelled => 'danger',
                            ActivityStatus::Archived => 'warning',
                            default => 'gray',
                        },
                    )
                    ->sortable(),

                TextColumn::make('sold_tickets_count')
                    ->label('Reservas recibidas')
                    ->numeric()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Estado')
                    ->options([
                        ActivityStatus::Draft->value => 'Borrador',
                        ActivityStatus::Published->value => 'Publicada',
                        ActivityStatus::Cancelled->value => 'Cancelada',
                        ActivityStatus::Archived->value => 'Archivada',
                    ]),

                SelectFilter::make('booking_type')
                    ->label('Tipo de reserva')
                    ->options([
                        BookingType::Session->value => 'Sesiones',
                        BookingType::SingleEvent->value => 'Evento único',
                    ]),

                TrashedFilter::make(),
            ])
            ->recordActions([
                ViewAction::make(),

                EditAction::make()
                    ->visible(fn (Activity $record): bool =>
                        ! $record->trashed()
                    ),
            ]);
    }
}
