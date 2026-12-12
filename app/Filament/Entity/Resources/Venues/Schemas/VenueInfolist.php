<?php

namespace App\Filament\Entity\Resources\Venues\Schemas;

use App\Enums\ActiveStatus;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class VenueInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Identificación')
                ->schema([
                    TextEntry::make('name_es')
                        ->label('Nombre:'),

                    TextEntry::make('description_es')
                        ->label('Descripción:')
                        ->placeholder('—')
                        ->columnSpanFull(),


                    TextEntry::make('status')
                        ->label('Estado:')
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
                ->columns(2),

            Section::make('Dirección')
                ->schema([
                    TextEntry::make('address')
                        ->label('Dirección:')
                        ->placeholder('—'),

                    TextEntry::make('city')
                        ->label('Ciudad:')
                        ->placeholder('—'),

                    TextEntry::make('province')
                        ->label('Provincia:')
                        ->placeholder('—'),

                    TextEntry::make('postal_code')
                        ->label('Código postal:')
                        ->placeholder('—'),
                ])
                ->columns(2),

            Section::make('Capacidad')
                ->schema([
                    TextEntry::make('capacity')
                        ->label('Capacidad máxima (dejar vacío si no tiene límite):')
                        ->numeric()
                        ->placeholder('—'),
                ]),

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
