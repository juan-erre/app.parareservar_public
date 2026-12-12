<?php

namespace App\Filament\Entity\Resources\Orders;

use App\Filament\Entity\Resources\Orders\Pages\ListOrders;
use App\Filament\Entity\Resources\Orders\Pages\ViewOrder;
use App\Filament\Entity\Resources\Orders\Schemas\OrderInfolist;
use App\Filament\Entity\Resources\Orders\Tables\OrdersTable;
use App\Filament\Entity\Resources\TenantResource;
use App\Models\Order;
use BackedEnum;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class OrderResource extends TenantResource
{
    protected static ?string $model = Order::class;

    protected static string|BackedEnum|null $navigationIcon =
        Heroicon::OutlinedShoppingBag;

    protected static ?string $recordTitleAttribute = 'number';

    protected static UnitEnum|string|null $navigationGroup = 'Ventas';

    protected static ?string $modelLabel = 'Pedido';

    protected static ?string $pluralModelLabel = 'Pedidos';

    protected static ?string $navigationLabel = 'Pedidos';

    protected static ?int $navigationSort = 51;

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
        return OrderInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return OrdersTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOrders::route('/'),
            'view' => ViewOrder::route('/{record}'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with([
            'user',
            'reservation.activity',
            'reservation.activitySession',
            'items.sessionTicketType.ticketType',
            'items.feeItems.feeType',
            'feeItems.feeType',
            'payments.refunds',
            'refunds.payment',
            'tickets',
        ]);
    }
}
