<?php

namespace App\Filament\Entity\Resources\TicketTypes;

use App\Filament\Entity\Resources\TenantResource;
use App\Filament\Entity\Resources\TicketTypes\Pages\ListTicketTypes;
use App\Filament\Entity\Resources\TicketTypes\Pages\ViewTicketType;
use App\Filament\Entity\Resources\TicketTypes\Schemas\TicketTypeInfolist;
use App\Filament\Entity\Resources\TicketTypes\Tables\TicketTypesTable;
use App\Models\TicketType;
use BackedEnum;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class TicketTypeResource extends TenantResource
{
    protected static ?string $model = TicketType::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static ?string $recordTitleAttribute = 'name_es';

    protected static UnitEnum|string|null $navigationGroup = 'Configuración de entradas y precios';

    protected static ?string $modelLabel = 'tipo de entrada';

    protected static ?string $pluralModelLabel = 'tipos de entrada';

    protected static ?string $navigationLabel = 'Tipos de entrada para la entidad';

    protected static ?int $navigationSort = 31;

    public static function infolist(Schema $schema): Schema
    {
        return TicketTypeInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TicketTypesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTicketTypes::route('/'),
            'view' => ViewTicketType::route('/{record}'),
        ];
    }
}
