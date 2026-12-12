<?php

namespace App\Filament\Platform\Resources\ActivityCategories;

use App\Filament\Platform\Resources\ActivityCategories\Pages\CreateActivityCategory;
use App\Filament\Platform\Resources\ActivityCategories\Pages\EditActivityCategory;
use App\Filament\Platform\Resources\ActivityCategories\Pages\ListActivityCategories;
use App\Filament\Platform\Resources\ActivityCategories\Pages\ViewActivityCategory;
use App\Filament\Platform\Resources\ActivityCategories\Schemas\ActivityCategoryForm;
use App\Filament\Platform\Resources\ActivityCategories\Schemas\ActivityCategoryInfolist;
use App\Filament\Platform\Resources\ActivityCategories\Tables\ActivityCategoriesTable;
use App\Models\ActivityCategory;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class ActivityCategoryResource extends Resource
{
    protected static ?string $model = ActivityCategory::class;

    protected static ?string $recordTitleAttribute = 'name_es';

    protected static ?string $modelLabel = 'Categoría global';

    protected static ?string $pluralModelLabel = 'Categorías globales';

    protected static UnitEnum|string|null $navigationGroup = 'Categorías';

    protected static ?string $navigationLabel = 'Categorías globales';

    protected static ?int $navigationSort = 40;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    public static function getBreadcrumb(): string
    {
        return 'Categorías globales';
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->whereNull('entity_id')
            ->whereNull('parent_id')
            ->withCount([
                'children',
                'activities',
            ]);
    }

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
