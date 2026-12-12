<?php

namespace App\Filament\Entity\Resources\Venues\Tables;

use App\Enums\ActiveStatus;
use App\Models\Venue;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class VenuesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name_es')
                    ->label('Sede')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),

                TextColumn::make('city')
                    ->label('Ciudad')
                    ->searchable()
                    ->sortable()
                    ->placeholder('—'),

                TextColumn::make('province')
                    ->label('Provincia')
                    ->searchable()
                    ->sortable()
                    ->placeholder('—'),

                TextColumn::make('capacity')
                    ->label('Capacidad')
                    ->numeric()
                    ->sortable()
                    ->placeholder('—'),

                TextColumn::make('status')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(
                        fn (ActiveStatus|string|null $state): string => match (
                            $state instanceof ActiveStatus
                                ? $state
                                : ActiveStatus::tryFrom((string) $state)
                        ) {
                            ActiveStatus::Active => 'Activa',
                            ActiveStatus::Inactive => 'Inactiva',
                            default => '—',
                        },
                    )
                    ->sortable()
                    ->color(
                        fn (ActiveStatus|string|null $state): string => match (
                            $state instanceof ActiveStatus
                                ? $state
                                : ActiveStatus::tryFrom((string) $state)
                        ) {
                            ActiveStatus::Active => 'success',
                            ActiveStatus::Inactive => 'gray',
                            default => 'gray',
                        },
                    ),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Estado')
                    ->options([
                        ActiveStatus::Active->value => 'Activa',
                        ActiveStatus::Inactive->value => 'Inactiva',
                    ]),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make()
                    ->visible(fn (Venue $record): bool => ! $record->trashed()),
            ]);
    }
}
