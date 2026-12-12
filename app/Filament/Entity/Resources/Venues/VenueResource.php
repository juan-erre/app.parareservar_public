<?php

namespace App\Filament\Entity\Resources\Venues;

use App\Filament\Entity\Resources\TenantResource;
use App\Filament\Entity\Resources\Venues\Pages\CreateVenue;
use App\Filament\Entity\Resources\Venues\Pages\EditVenue;
use App\Filament\Entity\Resources\Venues\Pages\ListVenues;
use App\Filament\Entity\Resources\Venues\Pages\ViewVenue;
use App\Filament\Entity\Resources\Venues\Schemas\VenueForm;
use App\Filament\Entity\Resources\Venues\Schemas\VenueInfolist;
use App\Filament\Entity\Resources\Venues\Tables\VenuesTable;
use App\Models\Venue;
use BackedEnum;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class VenueResource extends TenantResource
{
    protected static ?string $model = Venue::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static ?string $recordTitleAttribute = 'name_es';

    protected static UnitEnum|string|null $navigationGroup = 'Gestión de la entidad';

    protected static ?string $modelLabel = 'Sede';

    protected static ?string $pluralModelLabel = 'Sedes, recintos o espacios de la entidad';

    protected static ?string $navigationLabel = 'Sedes, recintos o espacios';

    protected static ?int $navigationSort = 22;

    public static function form(Schema $schema): Schema
    {
        return VenueForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return VenueInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return VenuesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListVenues::route('/'),
            'create' => CreateVenue::route('/create'),
            'view' => ViewVenue::route('/{record}'),
            'edit' => EditVenue::route('/{record}/edit'),
        ];
    }
}
