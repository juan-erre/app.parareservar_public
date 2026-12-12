<?php

namespace App\Filament\Entity\Resources\ActivityCategories\Schemas;

use App\Enums\ActiveStatus;
use App\Models\ActivityCategory;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class ActivityCategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
   Select::make('parent_id')
                ->label('Categoría global')
                ->placeholder('Selecciona una categoría global')
                ->searchable()
                ->preload()
                ->required()
                ->disabled(fn (?ActivityCategory $record): bool => $record !== null)
                ->options(function (?ActivityCategory $record): array {
                    $query = ActivityCategory::query()
                        ->whereNull('entity_id')
                        ->whereNull('parent_id');

                    if ($record === null) {
                        $query->where(
                            'status',
                            ActiveStatus::Active->value,
                        );
                    } else {
                        $query->where(function ($query) use ($record) {
                            $query
                                ->where(
                                    'status',
                                    ActiveStatus::Active->value,
                                )
                                ->orWhereKey($record->parent_id);
                        });
                    }

                    return $query
                        ->orderBy('sort_order')
                        ->orderBy('name_es')
                        ->pluck('name_es', 'id')
                        ->all();
                }),

            TextInput::make('name_es')
                ->label('Nombre (Tipo de Actividad)')
                ->placeholder('Ej: Conciertos, Carreras, Proyecciones...')
                ->required()
                ->maxLength(150),

            Textarea::make('description_es')
                ->label('Descripción')
                ->rows(4)
                ->columnSpanFull(),

            Select::make('status')
                ->label('Estado de la categoria')
                ->options([
                    ActiveStatus::Active->value => 'Activa',
                    ActiveStatus::Inactive->value => 'Inactiva',
                ])
                ->default(ActiveStatus::Active->value)
                ->required()
                ->disabled(
                    fn (?ActivityCategory $record): bool =>
                        $record !== null
                        && $record->activities()->exists(),
                ),

         

        ]);
    }
}
