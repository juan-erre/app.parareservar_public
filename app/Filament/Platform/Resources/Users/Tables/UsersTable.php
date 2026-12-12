<?php

namespace App\Filament\Platform\Resources\Users\Tables;

use App\Enums\ConsentStatus;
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
use Illuminate\Support\Facades\DB;
use App\Enums\ConsentType;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(
                fn (Builder $query) => $query
                    ->select('users.*')
                    ->with('entities')
                    ->selectSub(
                        Order::query()
                            ->selectRaw('COUNT(*)')
                            ->whereColumn('orders.user_id', 'users.id')
                            ->where('orders.status', OrderStatus::Paid),
                        'successful_orders_count',
                    )
                    ->orderByDesc('users.is_platform_admin')
                    ->orderByRaw(
                        'CASE
                            WHEN EXISTS (
                                SELECT 1
                                FROM entity_user
                                WHERE entity_user.user_id = users.id
                            )
                            THEN 0
                            ELSE 1
                        END',
                    )
                    ->orderByRaw(
                        '(SELECT MIN(entities.name)
                        FROM entities
                        INNER JOIN entity_user
                            ON entity_user.entity_id = entities.id
                        WHERE entity_user.user_id = users.id) ASC',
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

                TextColumn::make('status')
                    ->label('Estado usuario')
                    ->badge()
                    ->formatStateUsing(
                        fn (UserStatus $state): string => match ($state) {
                            UserStatus::Active => 'Activo',
                            UserStatus::Inactive => 'Inactivo',
                            UserStatus::Blocked => 'Bloqueado',
                        },
                    )
                    ->color(
                        fn (UserStatus $state): string => match ($state) {
                            UserStatus::Active => 'success',
                            UserStatus::Inactive => 'warning',
                            UserStatus::Blocked => 'danger',
                        },
                    ),

                TextColumn::make('entities')
                    ->label('Entidades y Rol')
                    ->state(
                        fn (User $record): array => self::entityAndRoleLabels($record),
                    )
                    ->listWithLineBreaks()
                    ->bulleted(),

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
                        fn (?bool $state): string => match ($state) {
                            true => 'success',
                            false => 'warning',
                            default => 'gray',
                        },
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
                        fn (?bool $state): string => match ($state) {
                            true => 'success',
                            false => 'warning',
                            default => 'gray',
                        },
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
                        fn (?bool $state): string => match ($state) {
                            true => 'success',
                            false => 'warning',
                            default => 'gray',
                        },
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
                        fn (?bool $state): string => match ($state) {
                            true => 'success',
                            false => 'warning',
                            default => 'gray',
                        },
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
                        fn (?bool $state): string => match ($state) {
                            true => 'success',
                            false => 'warning',
                            default => 'gray',
                        },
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
                        fn (User $record): bool => $record->is_platform_admin === true,
                    ),
            ])
            ->toolbarActions([
                BulkActionGroup::make([]),
            ]);
    }

    /**
     * @return array<int, string>
     */
    private static function entityAndRoleLabels(User $user): array
    {
        if ($user->is_platform_admin) {
            return ['Plataforma'];
        }

        $teamForeignKey = config('permission.column_names.team_foreign_key')
            ?: 'team_id';

        $rolePivotKey = config('permission.column_names.role_pivot_key')
            ?: 'role_id';

        $modelMorphKey = config('permission.column_names.model_morph_key')
            ?: 'model_id';

        $modelHasRolesTable = config('permission.table_names.model_has_roles')
            ?: 'model_has_roles';

        $rolesTable = config('permission.table_names.roles')
            ?: 'roles';

        $rows = DB::table($modelHasRolesTable)
            ->join(
                $rolesTable,
                "{$rolesTable}.id",
                '=',
                "{$modelHasRolesTable}.{$rolePivotKey}",
            )
            ->join(
                'entities',
                'entities.id',
                '=',
                "{$rolesTable}.{$teamForeignKey}",
            )
            ->where(
                "{$modelHasRolesTable}.{$modelMorphKey}",
                $user->id,
            )
            ->where(
                "{$modelHasRolesTable}.model_type",
                User::class,
            )
            ->select([
                'entities.name as entity_name',
                "{$rolesTable}.name as role_name",
            ])
            ->orderBy('entities.name')
            ->orderBy("{$rolesTable}.name")
            ->get();

        return $rows
            ->groupBy('entity_name')
            ->map(
                fn ($roles, string $entityName): string => sprintf(
                    '%s — %s',
                    $entityName,
                    $roles
                        ->pluck('role_name')
                        ->unique()
                        ->map(
                            fn (string $roleName): string => ucfirst($roleName),
                        )
                        ->implode(', '),
                ),
            )
            ->values()
            ->all();
    }

    /**
     * Devuelve:
     * true  = concedido
     * false = revocado
     * null  = no existe o no se reconoce el estado
     */
    private static function hasGrantedConsent(
        int $userId,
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
}
