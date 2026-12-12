<?php

namespace App\Filament\Entity\Resources\TicketTypes\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class TicketTypeInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Identificación')
                ->schema([
                    TextEntry::make('name_es')
                        ->label('Nombre'),

                    TextEntry::make('status')
                        ->label('Estado')
                        ->badge()
                        ->color(fn ($state): string => match ($state->value ?? $state) {
                            'active' => 'success',
                            'inactive' => 'danger',
                            default => 'gray',
                        }),
                ])
                ->columns(2),

            Section::make('Datos')
                ->schema([
                    TextEntry::make('is_nominative')
                        ->label('¿Es nominativa?')
                        ->formatStateUsing(
                            fn ($state): string => $state ? 'Sí' : 'No',
                        ),

                    TextEntry::make('is_transferable')
                        ->label('¿Es transferible?')
                        ->formatStateUsing(
                            fn ($state): string => $state ? 'Sí' : 'No',
                        ),

                    TextEntry::make('description_es')
                        ->label('Descripción:')
                        ->placeholder('Sin descripción')
                        ->columnSpanFull(),
                ]),

            Section::make('Registros')
                ->schema([
                    TextEntry::make('created_at')
                        ->label('Creado:')
                        ->dateTime('d \d\e F \d\e Y, H:i', timezone: 'Europe/Madrid'),

                    TextEntry::make('updated_at')
                        ->label('Actualizado:')
                        ->dateTime('d \d\e F \d\e Y, H:i', timezone: 'Europe/Madrid'),
                ])
                ->columns(2),
        ]);
    }
}
