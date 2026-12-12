<?php

namespace App\Filament\Platform\Resources\ActivityCategories\Tables;

use App\Enums\ActiveStatus;
use App\Models\ActivityCategory;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ActivityCategoriesTable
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
                        fn (ActiveStatus $state): string => match ($state) {
                            ActiveStatus::Active => 'Activa',
                            ActiveStatus::Inactive => 'Inactiva',
                        },
                    )
                    ->color(
                        fn (ActiveStatus $state): string => match ($state) {
                            ActiveStatus::Active => 'success',
                            ActiveStatus::Inactive => 'danger',
                        },
                    )
                    ->sortable(),

                TextColumn::make('children_count')
                    ->label('Subcategorías de entidades')
                    ->numeric()
                    ->sortable(),

                TextColumn::make('sort_order')
                    ->label('Orden')
                    ->numeric()
                    ->sortable(),

                TextColumn::make('created_at')
                    ->label('Creada')
                    ->dateTime('d \d\e F \d\e Y, H:i', timezone: 'Europe/Madrid')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([])
            ->recordActions([
                ViewAction::make(),

                EditAction::make(),

                DeleteAction::make()
                    ->label('Eliminar')
                    ->visible(
                        fn (ActivityCategory $record): bool =>
                            ! $record->children()->exists()
                            && ! $record->activities()->exists(),
                    )
                    ->modalHeading('Eliminar categoría global')
                    ->modalDescription(
                        '¿Estás seguro de que deseas eliminar esta categoría global? Esta acción solo está permitida cuando no tiene categorías de entidades ni actividades asociadas.',
                    )
                    ->modalSubmitActionLabel('Sí, eliminar'),
            ])
            ->toolbarActions([]);
    }
}
