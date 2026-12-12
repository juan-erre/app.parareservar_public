<?php

namespace App\Filament\Entity\Resources\ActivityCategories;

use App\Filament\Entity\Resources\ActivityCategories\Pages\CreateActivityCategory;
use App\Filament\Entity\Resources\ActivityCategories\Pages\EditActivityCategory;
use App\Filament\Entity\Resources\ActivityCategories\Pages\ListActivityCategories;
use App\Filament\Entity\Resources\ActivityCategories\Pages\ViewActivityCategory;
use App\Filament\Entity\Resources\ActivityCategories\Schemas\ActivityCategoryForm;
use App\Filament\Entity\Resources\ActivityCategories\Schemas\ActivityCategoryInfolist;
use App\Filament\Entity\Resources\ActivityCategories\Tables\ActivityCategoriesTable;
use App\Filament\Entity\Resources\TenantResource;
use App\Models\ActivityCategory;
use BackedEnum;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class ActivityCategoryResource extends TenantResource
{
    protected static ?string $model = ActivityCategory::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static ?string $recordTitleAttribute = 'Categorias';

    protected static UnitEnum|string|null $navigationGroup = 'Configuración de actividades';
    
    protected static ?string $modelLabel = 'Categoria';

    protected static ?string $pluralModelLabel = 'Categorias';

    protected static ?string $navigationLabel = 'Categorias para las actividades';

    protected static ?int $navigationSort = 30;

    public static function form(Schema $schema): Schema
    {
        return ActivityCategoryForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return ActivityCategoryInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ActivityCategoriesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListActivityCategories::route('/'),
            'create' => CreateActivityCategory::route('/create'),
            'view' => ViewActivityCategory::route('/{record}'),
            'edit' => EditActivityCategory::route('/{record}/edit'),
        ];
    }
}