<?php

namespace App\Filament\Platform\Resources\Buyers\Tables;

use App\Enums\ConsentStatus;
use App\Enums\ConsentType;
use App\Enums\OrderStatus;
use App\Enums\UserStatus;
use App\Models\Order;
use App\Models\User;
use App\Models\UserConsent;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Filament\Actions\DeleteAction;

class BuyersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(
                fn (Builder $query) => $query
                    ->select('users.*')
                    ->selectSub(
                        Order::query()
                            ->selectRaw('COUNT(*)')
                            ->whereColumn('orders.user_id', 'users.id')
                            ->where('orders.status', OrderStatus::Paid->value),
                        'successful_orders_count',
                    )
                    ->orderBy('users.last_name')
                    ->orderBy('users.first_name'),
            )
            ->columns([
                TextColumn::make('first_name')
                    ->label('Nombre')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('last_name')
                    ->label('Apellidos')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('email')
                    ->label('Email')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('formatted_phone')
                    ->label('Teléfono')
                    ->searchable()
                    ->toggleable(),

                TextColumn::make('status')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(
                        fn (UserStatus|string|null $state): string => self::userStatusLabel($state),
                    )
                    ->color(
                        fn (UserStatus|string|null $state): string => self::userStatusColor($state),
                    )
                    ->sortable(),

                TextColumn::make('last_login_at')
                    ->label('Última sesión')
                    ->dateTime(
                        'd \d\e F \d\e Y, H:i',
                        timezone: 'Europe/Madrid',
                    )
                    ->placeholder('Nunca')
                    ->sortable(),

                TextColumn::make('successful_orders_count')
                    ->label('Reservas')
                    ->numeric()
                    ->sortable(),

                IconColumn::make('consent_privacy')
                    ->label('Privacidad (G)')
                    ->state(
                        fn (User $record): ?bool => self::hasGrantedConsent(
                            $record->id,
                            ConsentType::Privacy->value,
                        ),
                    )
                    ->boolean()
                    ->placeholder('—')
                    ->color(
                        fn (?bool $state): string => self::consentColor($state),
                    )
                    ->tooltip(
                        fn (?bool $state): string => self::consentTooltip($state),
                    ),

                IconColumn::make('consent_privacy_data_transfer')
                    ->label('Cesión de datos (privacidad G)')
                    ->state(
                        fn (User $record): ?bool => self::hasGrantedConsent(
                            $record->id,
                            ConsentType::DataTransfer->value,
                        ),
                    )
                    ->boolean()
                    ->placeholder('—')
                    ->color(
                        fn (?bool $state): string => self::consentColor($state),
                    )
                    ->tooltip(
                        fn (?bool $state): string => self::consentTooltip($state),
                    ),

                IconColumn::make('consent_privacy_image')
                    ->label('Imagen (privacidad G)')
                    ->state(
                        fn (User $record): ?bool => self::hasGrantedConsent(
                            $record->id,
                            ConsentType::ImageTransfer->value,
                        ),
                    )
                    ->boolean()
                    ->placeholder('—')
                    ->color(
                        fn (?bool $state): string => self::consentColor($state),
                    )
                    ->tooltip(
                        fn (?bool $state): string => self::consentTooltip($state),
                    ),

                IconColumn::make('consent_cookies')
                    ->label('Cookies (G)')
                    ->state(
                        fn (User $record): ?bool => self::hasGrantedConsent(
                            $record->id,
                            ConsentType::Cookies->value,
                        ),
                    )
                    ->boolean()
                    ->placeholder('—')
                    ->color(
                        fn (?bool $state): string => self::consentColor($state),
                    )
                    ->tooltip(
                        fn (?bool $state): string => self::consentTooltip($state),
                    ),

                IconColumn::make('consent_marketing')
                    ->label('Marketing (G)')
                    ->state(
                        fn (User $record): ?bool => self::hasGrantedConsent(
                            $record->id,
                            ConsentType::Marketing->value,
                        ),
                    )
                    ->boolean()
                    ->placeholder('—')
                    ->color(
                        fn (?bool $state): string => self::consentColor($state),
                    )
                    ->tooltip(
                        fn (?bool $state): string => self::consentTooltip($state),
                    ),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Estado')
                    ->options([
                        UserStatus::Active->value => 'Activo',
                        UserStatus::Inactive->value => 'Inactivo',
                        UserStatus::Blocked->value => 'Bloqueado',
                    ]),
            ])
            ->recordActions([
                ViewAction::make(),

                EditAction::make()
                    ->disabled(
                        fn (User $record): bool => $record->is_platform_admin === true
                            || $record->entities()->exists(),
                    ),
            ])
            ->toolbarActions([
                BulkActionGroup::make([]),
            ]);
    }

    /**
     * Devuelve el estado del consentimiento global más reciente.
     *
     * true  = concedido
     * false = revocado
     * null  = sin registro o estado no reconocido
     */
    private static function hasGrantedConsent(
        int|string $userId,
        string $consentType,
    ): ?bool {
        $consent = UserConsent::query()
            ->where('user_id', $userId)
            ->where('consent_type', $consentType)
            ->whereNull('entity_id')
            ->whereNull('activity_id')
            ->latest('id')
            ->first();

        if ($consent === null) {
            return null;
        }

        $status = $consent->status instanceof ConsentStatus
            ? $consent->status
            : ConsentStatus::tryFrom((string) $consent->status);

        return match ($status) {
            ConsentStatus::Granted => true,
            ConsentStatus::Revoked => false,
            default => null,
        };
    }

    private static function consentColor(?bool $state): string
    {
        return match ($state) {
            true => 'success',
            false => 'warning',
            default => 'gray',
        };
    }

    private static function consentTooltip(?bool $state): string
    {
        return match ($state) {
            true => 'Consentimiento concedido',
            false => 'Consentimiento revocado',
            default => 'Sin consentimiento registrado',
        };
    }

    private static function userStatusLabel(UserStatus|string|null $state): string
    {
        $status = $state instanceof UserStatus
            ? $state
            : UserStatus::tryFrom((string) $state);

        return match ($status) {
            UserStatus::Active => 'Activo',
            UserStatus::Inactive => 'Inactivo',
            UserStatus::Blocked => 'Bloqueado',
            default => 'Desconocido',
        };
    }

    private static function userStatusColor(UserStatus|string|null $state): string
    {
        $status = $state instanceof UserStatus
            ? $state
            : UserStatus::tryFrom((string) $state);

        return match ($status) {
            UserStatus::Active => 'success',
            UserStatus::Inactive => 'warning',
            UserStatus::Blocked => 'danger',
            default => 'gray',
        };
    }
}