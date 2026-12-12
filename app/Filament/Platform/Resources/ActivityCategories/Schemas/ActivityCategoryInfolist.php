<?php

namespace App\Filament\Platform\Resources\ActivityCategories\Schemas;

use App\Enums\ActiveStatus;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ActivityCategoryInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Categoría global')
                    ->schema([
                        TextEntry::make('name_es')
                            ->label('Nombre'),

                        TextEntry::make('status')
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
                            ),

                        TextEntry::make('description_es')
                            ->label('Descripción')
                            ->placeholder('Sin descripción')
                            ->columnSpanFull(),

                        TextEntry::make('children_count')
                            ->label('Subcategorías de entidades')
                            ->numeric(),

                        TextEntry::make('sort_order')
                            ->label('Orden a mostrar')
                            ->numeric(),
                    ])
                    ->columns(2),

                Section::make('Registros')
                    ->schema([
                        TextEntry::make('created_at')
                            ->label('Creada')
                            ->dateTime('d \d\e F \d\e Y, H:i', timezone: 'Europe/Madrid'),

                        TextEntry::make('updated_at')
                            ->label('Actualizada')
                            ->dateTime('d \d\e F \d\e Y, H:i', timezone: 'Europe/Madrid'),
                    ])
                    ->columns(2),
            ]);
    }
}
