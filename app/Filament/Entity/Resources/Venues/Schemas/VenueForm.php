<?php

namespace App\Filament\Entity\Resources\Venues\Schemas;

use App\Enums\ActiveStatus;
use App\Tenancy\TenantContext;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use App\Models\Venue;

class VenueForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Identificación')
                ->schema([
                    TextInput::make('name_es')
                        ->label('Nombre:')
                        ->required()
                        ->maxLength(200),
  
                    Textarea::make('description_es')
                        ->label('Descripción:')
                        ->rows(4)
                ]),

            Section::make('Dirección')
                ->schema([
                    TextInput::make('address')
                        ->label('Dirección:')
                        ->maxLength(255),

                    TextInput::make('city')
                        ->label('Ciudad:')
                        ->maxLength(150),

                    TextInput::make('province')
                        ->label('Provincia:')
                        ->maxLength(150),

                    TextInput::make('postal_code')
                        ->label('Código postal:')
                        ->maxLength(20),
                ])
                ->columns(2),

            Section::make('Capacidad')
                ->schema([
                    TextInput::make('capacity')
                        ->label('Capacidad máxima (dejar vacío si no tiene límite):')
                        ->numeric()
                        ->integer()
                        ->minValue(0),
                ]),

            Section::make('Estado')
                ->schema([
                    Select::make('status')
                        ->label('Estado:')
                        ->options([
                            ActiveStatus::Active->value => 'Activa',
                            ActiveStatus::Inactive->value => 'Inactiva',
                        ])
                        ->default(ActiveStatus::Active->value)
                        ->required()
                        ->native(false)
                        ->disabled(
                            fn (?Venue $record): bool => $record !== null
                                && (
                                    $record->sessions()->withTrashed()->exists()
                                    || $record->sections()->withTrashed()->exists()
                                ),
                        ),
                ]),
        ]);
    }
}
