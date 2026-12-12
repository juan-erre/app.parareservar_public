<?php

namespace App\Filament\Entity\Resources\Reservations;

use App\Filament\Entity\Resources\Reservations\Pages\ListReservations;
use App\Filament\Entity\Resources\Reservations\Pages\ViewReservation;
use App\Filament\Entity\Resources\Reservations\Schemas\ReservationInfolist;
use App\Filament\Entity\Resources\Reservations\Tables\ReservationsTable;
use App\Filament\Entity\Resources\TenantResource;
use App\Models\Reservation;
use BackedEnum;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;
use Illuminate\Database\Eloquent\Builder;

class ReservationResource extends TenantResource
{
    protected static ?string $model = Reservation::class;

    protected static string|BackedEnum|null $navigationIcon =
        Heroicon::OutlinedTicket;

    protected static ?string $recordTitleAttribute = 'id';

    protected static UnitEnum|string|null $navigationGroup = 'Ventas';

    protected static ?string $modelLabel = 'Reserva';

    protected static ?string $pluralModelLabel = 'Reservas';

    protected static ?string $navigationLabel = 'Reservas';

    protected static ?int $navigationSort = 50;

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
        return ReservationInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ReservationsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListReservations::route('/'),
            'view' => ViewReservation::route('/{record}'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with([
                'user',
                'activity',
                'activitySession',
                'items.sessionTicketType.ticketType',
                'items.feeItems.feeType',
                'items.seats.sessionSeat.seat',
            ]);
    }
}