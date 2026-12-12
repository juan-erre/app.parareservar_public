<?php

namespace App\Filament\Platform\Resources\PlanFeatures;

use App\Filament\Platform\Resources\PlanFeatures\Pages\ListPlanFeatures;
use App\Filament\Platform\Resources\PlanFeatures\Pages\ViewPlanFeature;
use App\Filament\Platform\Resources\PlanFeatures\Schemas\PlanFeatureInfolist;
use App\Filament\Platform\Resources\PlanFeatures\Tables\PlanFeaturesTable;
use App\Models\PlanFeature;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class PlanFeatureResource extends Resource
{
    protected static ?string $model = PlanFeature::class;

    protected static ?string $recordTitleAttribute = 'code';

    protected static ?string $modelLabel = 'Funcionalidad';

    protected static ?string $pluralModelLabel = 'Funcionalidades';

    protected static UnitEnum|string|null $navigationGroup = 'Planes del SaaS';

    protected static ?string $navigationLabel = 'Funcionalidades';

    protected static ?int $navigationSort = 31;

    protected static string|BackedEnum|null $navigationIcon =
        Heroicon::OutlinedPuzzlePiece;

    public static function getBreadcrumb(): string
    {
        return 'Funcionalidades';
    }

    public static function infolist(Schema $schema): Schema
    {
        return PlanFeatureInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PlanFeaturesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(\Illuminate\Database\Eloquent\Model $record): bool
    {
        return false;
    }

    public static function canDelete(\Illuminate\Database\Eloquent\Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPlanFeatures::route('/'),
            'view' => ViewPlanFeature::route('/{record}'),
        ];
    }
}


// Por ahora, Retiramos las rutas de creación y edición. El recurso conservará la lista y la consulta de registros.