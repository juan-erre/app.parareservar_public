<?php

namespace App\Filament\Platform\Resources\Entities;

use App\Filament\Platform\Resources\Entities\Pages\CreateEntity;
use App\Filament\Platform\Resources\Entities\Pages\EditEntity;
use App\Filament\Platform\Resources\Entities\Pages\ListEntities;
use App\Filament\Platform\Resources\Entities\Pages\ViewEntity;
use App\Filament\Platform\Resources\Entities\Schemas\EntityForm;
use App\Filament\Platform\Resources\Entities\Schemas\EntityInfolist;
use App\Filament\Platform\Resources\Entities\Tables\EntitiesTable;
use App\Models\Entity;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class EntityResource extends Resource
{
    protected static ?string $model = Entity::class;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $modelLabel = 'Entidad';

    protected static ?string $pluralModelLabel = 'Gestión de entidades';

    public static function getBreadcrumb(): string
    {
        return 'Entidades';
    }

    protected static string|\UnitEnum|null $navigationGroup = 'Entidades';

    protected static ?string $navigationLabel = 'Gestión de entidades';

    protected static string|BackedEnum|null $navigationIcon =
        Heroicon::OutlinedBuildingOffice2;

    protected static ?int $navigationSort = 19;

    public static function form(Schema $schema): Schema
    {
        return EntityForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return EntityInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return EntitiesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEntities::route('/'),
            'create' => CreateEntity::route('/create'),
            'view' => ViewEntity::route('/{record}'),
            'edit' => EditEntity::route('/{record}/edit'),
        ];
    }
}