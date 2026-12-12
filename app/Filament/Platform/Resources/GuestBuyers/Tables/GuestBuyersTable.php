<?php

namespace App\Filament\Platform\Resources\GuestBuyers\Tables;

use App\Enums\OrderStatus;
use App\Models\Order;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class GuestBuyersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(
                fn (Builder $query) => $query
                    ->select('orders.*')
                    ->with('entity')
                   ->selectSub(
                        Order::query()
                            ->from('orders as guest_orders')
                            ->selectRaw('COUNT(*)')
                            ->whereNull('guest_orders.user_id')
                            ->where('guest_orders.status', OrderStatus::Paid)
                            ->whereNotNull('guest_orders.guest_email')
                            ->whereRaw("TRIM(guest_orders.guest_email) <> ''")
                            ->whereRaw(
                                'LOWER(TRIM(guest_orders.guest_email)) = LOWER(TRIM(orders.guest_email))'
                            )
                            ->whereNotExists(function ($query): void {
                                $query
                                    ->selectRaw('1')
                                    ->from('users')
                                    ->whereRaw(
                                        'LOWER(TRIM(users.email)) = LOWER(TRIM(guest_orders.guest_email))'
                                    );
                            }),
                        'successful_orders_count',
                    )
                    ->orderBy('orders.guest_name')
                    ->orderBy('orders.guest_email')
            )
            ->columns([
                TextColumn::make('guest_name')
                    ->label('Nombre')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('guest_email')
                    ->label('Email')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('successful_orders_count')
                    ->label('Reservas (Agrupación de Order por email)')
                    ->numeric()
                    ->sortable(),

                TextColumn::make('created_at')
                    ->label('Último pedido (Order)')
                    ->dateTime('d \d\e F \d\e Y, H:i', timezone: 'Europe/Madrid')
                    ->sortable(),

                TextColumn::make('entity.name')
                    ->label('Entidad del último pedido (Order)'),
            ])
            ->recordActions([
                ViewAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([]),
            ]);
    }
}

/* Diferencias respecto a UsersTable
No incluimos:
- first_name;
- last_name;
- status;
- last_login_at;
- consentimientos;
- edición.
Y añadimos lo específico del comprador invitado:
- guest_name;
- guest_email;
- entidad del pedido;
- entradas compradas;
- fecha del último pedido.
No mostramos guest_phone porque no formaba parte de la información funcional que teníamos definida para el listado anterior.
*/