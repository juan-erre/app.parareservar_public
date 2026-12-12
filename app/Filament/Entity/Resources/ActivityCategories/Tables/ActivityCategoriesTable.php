<?php

namespace App\Filament\Entity\Resources\ActivityCategories\Tables;

use App\Models\ActivityCategory;
use App\Services\ActivityCategoryService;
use App\Tenancy\TenantContext;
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

                TextColumn::make('parent.name_es')
                    ->label('Categoría global')
                    ->placeholder('-'),

                TextColumn::make('activities_count')
                    ->label('N.º de actividades')
                    ->counts('activities')
                    ->numeric()
                    ->sortable(),

                TextColumn::make('status')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(fn ($state): string => match ($state->value ?? $state) {
                        'active' => 'Activo',
                        'inactive' => 'Inactivo',
                        default => 'Desconocido',
                    })
                    ->color(fn ($state): string => match ($state->value ?? $state) {
                        'active' => 'success',
                        'inactive' => 'danger',
                        default => 'gray',
                    }),

                TextColumn::make('created_at')
                    ->label('Creada')
                    ->dateTime()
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
                            $record->parent_id !== null
                            && ! $record->activities()->exists()
                            && ! $record->children()->exists(),
                    )
                    ->using(function (ActivityCategory $record): void {
                        app(ActivityCategoryService::class)->delete(
                            app(TenantContext::class)->entity(),
                            $record,
                        );
                    }),
            ])
            ->toolbarActions([]);
    }
}
