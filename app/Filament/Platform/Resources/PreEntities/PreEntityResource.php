<?php

namespace App\Filament\Platform\Resources\PreEntities;

use App\Filament\Platform\Resources\PreEntities\Pages\ListPreEntities;
use App\Filament\Platform\Resources\PreEntities\Pages\ViewPreEntity;
use App\Filament\Platform\Resources\PreEntities\Schemas\PreEntityInfolist;
use App\Filament\Platform\Resources\PreEntities\Tables\PreEntitiesTable;
use App\Models\PreEntity;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class PreEntityResource extends Resource
{
    protected static ?string $model = PreEntity::class;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $modelLabel = 'Solicitud de entidad';

    protected static ?string $pluralModelLabel = 'Solicitudes de entidades';

    protected static string|\UnitEnum|null $navigationGroup = 'Entidades';

    protected static ?string $navigationLabel = 'Solicitudes de entidades';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static ?int $navigationSort = 20;

    public static function getBreadcrumb(): string
    {
        return 'Solicitudes de entidades';
    }

    public static function canViewAny(): bool
    {
        return (bool) auth()->user()?->is_platform_admin;
    }

    public static function canView(Model $record): bool
    {
        return (bool) auth()->user()?->is_platform_admin;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return PreEntityInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PreEntitiesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPreEntities::route('/'),
            'view' => ViewPreEntity::route('/{record}'),
        ];
    }
}
