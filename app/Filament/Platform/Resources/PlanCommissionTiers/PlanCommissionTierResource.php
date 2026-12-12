<?php

namespace App\Filament\Platform\Resources\PlanCommissionTiers;

use App\Filament\Platform\Resources\PlanCommissionTiers\Pages\CreatePlanCommissionTier;
use App\Filament\Platform\Resources\PlanCommissionTiers\Pages\EditPlanCommissionTier;
use App\Filament\Platform\Resources\PlanCommissionTiers\Pages\ListPlanCommissionTiers;
use App\Filament\Platform\Resources\PlanCommissionTiers\Pages\ViewPlanCommissionTier;
use App\Filament\Platform\Resources\PlanCommissionTiers\Schemas\PlanCommissionTierForm;
use App\Filament\Platform\Resources\PlanCommissionTiers\Schemas\PlanCommissionTierInfolist;
use App\Filament\Platform\Resources\PlanCommissionTiers\Tables\PlanCommissionTiersTable;
use App\Models\PlanCommissionTier;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class PlanCommissionTierResource extends Resource
{
    protected static ?string $model = PlanCommissionTier::class;

    protected static ?string $recordTitleAttribute = 'min_pvp';

    protected static ?string $modelLabel = 'Tramo de comisión';

    protected static ?string $pluralModelLabel = 'Tramos de comisión';

    protected static UnitEnum|string|null $navigationGroup = 'Planes del SaaS';

    protected static ?string $navigationLabel = 'Comisiones extra';

    protected static ?int $navigationSort = 33;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    public static function getBreadcrumb(): string
    {
        return 'Comisiones extra';
    }

    public static function form(Schema $schema): Schema
    {
        return PlanCommissionTierForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return PlanCommissionTierInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PlanCommissionTiersTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPlanCommissionTiers::route('/'),
            'create' => CreatePlanCommissionTier::route('/create'),
            'view' => ViewPlanCommissionTier::route('/{record}'),
            'edit' => EditPlanCommissionTier::route('/{record}/edit'),
        ];
    }
}