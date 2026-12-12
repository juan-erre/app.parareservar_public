<?php

namespace App\Filament\Entity\Resources\ActivityCategories\Schemas;

use App\Models\ActivityCategory;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ActivityCategoryInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identificación')
                    ->schema([
                        TextEntry::make('parent.name_es')
                            ->label('Categoría global:')
                            ->placeholder('Sin categoría global'),

                        TextEntry::make('name_es')
                            ->label('Nombre:'),

                        TextEntry::make('description_es')
                            ->label('Descripción:')
                            ->placeholder('Sin descripción'),

                        TextEntry::make('activities_count')
                            ->label('Número de actividades:')
                            ->state(
                                fn (ActivityCategory $record): int =>
                                    $record->activities()->count()
                            ),

                        TextEntry::make('status')
                            ->label('Estado:')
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
                    ])
                    ->columns(2),

                Section::make('Registros')
                    ->schema([
                        TextEntry::make('created_at')
                            ->label('Creada:')
                            ->dateTime(
                                'd \d\e F \d\e Y, H:i',
                                timezone: 'Europe/Madrid',
                            ),

                        TextEntry::make('updated_at')
                            ->label('Actualizada:')
                            ->dateTime(
                                'd \d\e F \d\e Y, H:i',
                                timezone: 'Europe/Madrid',
                            ),
                    ])
                    ->columns(2),
            ]);
    }
}
