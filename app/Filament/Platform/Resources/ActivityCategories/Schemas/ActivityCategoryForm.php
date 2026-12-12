<?php

namespace App\Filament\Platform\Resources\ActivityCategories\Schemas;

use App\Enums\ActiveStatus;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class ActivityCategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name_es')
                    ->label('Nombre')
                    ->required()
                    ->maxLength(150),

                Textarea::make('description_es')
                    ->label('Descripción')
                    ->rows(4)
                    ->columnSpanFull(),

                Select::make('status')
                    ->label('Estado')
                    ->options([
                        ActiveStatus::Active->value => 'Activa',
                        ActiveStatus::Inactive->value => 'Inactiva',
                    ])
                    ->default(ActiveStatus::Active->value)
                    ->required()
                    ->native(false),

                TextInput::make('sort_order')
                    ->label('Orden')
                    ->numeric()
                    ->integer()
                    ->minValue(0)
                    ->default(0)
                    ->required(),
            ]);
    }
}
