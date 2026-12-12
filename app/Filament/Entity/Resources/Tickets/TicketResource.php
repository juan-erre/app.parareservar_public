<?php

namespace App\Filament\Entity\Resources\Tickets;

use App\Filament\Entity\Resources\TenantResource;
use App\Filament\Entity\Resources\Tickets\Pages\ListTickets;
use App\Filament\Entity\Resources\Tickets\Pages\ViewTicket;
use App\Filament\Entity\Resources\Tickets\Schemas\TicketInfolist;
use App\Filament\Entity\Resources\Tickets\Tables\TicketsTable;
use App\Models\Ticket;
use BackedEnum;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class TicketResource extends TenantResource
{
    protected static ?string $model = Ticket::class;

    protected static string|BackedEnum|null $navigationIcon =
        Heroicon::OutlinedTicket;

    protected static ?string $recordTitleAttribute = 'code';

    protected static UnitEnum|string|null $navigationGroup = 'Ventas';

    protected static ?string $modelLabel = 'Entrada';

    protected static ?string $pluralModelLabel = 'Entradas';

    protected static ?string $navigationLabel = 'Entradas';

    protected static ?int $navigationSort = 52;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return TicketInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TicketsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTickets::route('/'),
            'view' => ViewTicket::route('/{record}'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with([
            'user',
            'order.user',
            'activity',
            'activitySession',
            'sessionTicketType.ticketType',
            'sessionSeat',
        ]);
    }
}