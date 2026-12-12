<?php

namespace App\Filament\Entity\Resources\TicketTypes\Schemas;

use App\Enums\ActiveStatus;
use App\Models\SessionTicketType;
use App\Models\TicketType;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class TicketTypeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name_es')
                ->label('Nombre')
                ->required()
                ->maxLength(150),

            Select::make('status')
                ->label('Estado')
                ->options([
                    ActiveStatus::Active->value => 'Activo',
                    ActiveStatus::Inactive->value => 'Inactivo',
                ])
                ->default(ActiveStatus::Active->value)
                ->required()
                ->disabled(
                    fn (?TicketType $record): bool =>
                        $record !== null
                        && SessionTicketType::withTrashed()
                            ->where('ticket_type_id', $record->id)
                            ->exists(),
                ),

            Select::make('is_nominative')
                ->label('¿Es nominativa?')
                ->options([
                    '0' => 'No',
                    '1' => 'Sí',
                ])
                ->default('0')
                ->required()
                ->native(false)
                ->afterStateHydrated(
                    fn (Select $component, mixed $state) =>
                        $component->state((string) (int) $state),
                ),

            Select::make('is_transferable')
                ->label('¿Es transferible?')
                ->options([
                    '0' => 'No',
                    '1' => 'Sí',
                ])
                ->default('0')
                ->required()
                ->native(false)
                ->afterStateHydrated(
                    fn (Select $component, mixed $state) =>
                        $component->state((string) (int) $state),
                ),

            Textarea::make('description_es')
                ->label('Descripción')
                ->rows(4)
                ->columnSpanFull(),
        ]);
    }
}
