<?php

namespace App\Filament\Entity\Resources\TicketTypes\Tables;

use App\Enums\ActiveStatus;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class TicketTypesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name_es')
                    ->label('Nombre')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('status')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(
                        fn ($state): string => match ($state->value ?? $state) {
                            'active' => 'Activo',
                            'inactive' => 'Inactivo',
                            default => '—',
                        },
                    )
                    ->color(fn ($state): string => match ($state->value ?? $state) {
                        'active' => 'success',
                        'inactive' => 'danger',
                        default => 'gray',
                    }),

                TextColumn::make('is_nominative')
                    ->label('Nominativa')
                    ->formatStateUsing(
                        fn ($state): string => $state ? 'Sí' : 'No',
                    )
                    ->sortable(),

                TextColumn::make('is_transferable')
                    ->label('Transferible')
                    ->formatStateUsing(
                        fn ($state): string => $state ? 'Sí' : 'No',
                    )
                    ->sortable(),

                TextColumn::make('created_at')
                    ->label('Creado')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([])
            ->recordActions([
                ViewAction::make(),
            ])
            ->toolbarActions([]);
    }
}
