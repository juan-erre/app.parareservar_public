<?php

namespace App\Filament\Platform\Resources\Entities\Tables;

use App\Enums\EntityStatus;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use App\Models\Entity;
use App\Services\EntityPlanService;
use App\Enums\ActiveStatus;
use App\Enums\RoleName;
use Illuminate\Support\Facades\DB;
use App\Enums\SubscriptionStatus;

class EntitiesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nombre')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),

                TextColumn::make('legal_name')
                    ->label('Razón social')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('tax_id')
                    ->label('NIF / CIF')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('email')
                    ->label('Email')
                    ->searchable()
                    ->copyable(),

                TextColumn::make('formatted_phone')
                    ->label('Teléfono')
                    ->searchable(),

                TextColumn::make('owner')
                    ->label('Propietario')
                    ->state(function (Entity $record): ?string {
                        $owner = DB::table('entity_user')
                            ->join('users', 'users.id', '=', 'entity_user.user_id')
                            ->join('model_has_roles', function ($join) use ($record) {
                                $join->on('model_has_roles.model_id', '=', 'users.id')
                                    ->where('model_has_roles.model_type', \App\Models\User::class)
                                    ->where('model_has_roles.team_id', '=', $record->id);
                            })
                            ->join('roles', function ($join) use ($record) {
                                $join->on('roles.id', '=', 'model_has_roles.role_id')
                                    ->where('roles.name', '=', RoleName::Owner->value)
                                    ->where('roles.guard_name', '=', 'web')
                                    ->where('roles.team_id', '=', $record->id);
                            })
                            ->where('entity_user.entity_id', $record->id)
                            ->where('entity_user.status', ActiveStatus::Active->value)
                            ->where('users.is_platform_admin', false)
                            ->whereNull('users.deleted_at')
                            ->select('users.first_name', 'users.last_name', 'users.email')
                            ->first();

                        if (! $owner) {
                            return null;
                        }

                        return trim($owner->first_name . ' ' . $owner->last_name)
                            . ' (' . $owner->email . ')';
                    })
                    ->placeholder('Sin propietario')
                    ->searchable(false),

                TextColumn::make('status')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(
                        fn (EntityStatus $state): string => match ($state) {
                            EntityStatus::Active => 'Activa',
                            EntityStatus::Inactive => 'Inactiva',
                            EntityStatus::Blocked => 'Bloqueada',
                            default => '—',
                        },
                    )
                    ->color(
                        fn (EntityStatus $state): string => match ($state) {
                            EntityStatus::Active => 'success',
                            EntityStatus::Inactive => 'warning',
                            EntityStatus::Blocked => 'danger',
                        },
                    )
                    ->sortable(),

                TextColumn::make('subscription_plan')
                    ->label('Plan')
                    ->state(
                        fn (Entity $record): ?string => app(EntityPlanService::class)
                            ->latestSubscription($record)
                            ?->plan
                            ?->name,
                    )
                    ->placeholder('Sin suscripción'),

                TextColumn::make('subscription_status')
                    ->label('Estado de la suscripción')
                    ->state(
                        fn (Entity $record): ?SubscriptionStatus => app(EntityPlanService::class)
                            ->latestSubscription($record)
                            ?->status,
                    )
                    ->formatStateUsing(
                        fn (?SubscriptionStatus $state): string => match ($state) {
                            SubscriptionStatus::Trialing => 'En prueba',
                            SubscriptionStatus::Active => 'Activa',
                            SubscriptionStatus::PastDue => 'Pago pendiente',
                            SubscriptionStatus::Expired => 'Expirada por impago',
                            SubscriptionStatus::Paused => 'Pausada',
                            SubscriptionStatus::Cancelled => 'Cancelada',
                            default => 'Sin suscripción',
                        },
                    )
                    ->color(
                        fn (?SubscriptionStatus $state): string => match ($state) {
                            SubscriptionStatus::Trialing => 'info',
                            SubscriptionStatus::Active => 'success',
                            SubscriptionStatus::PastDue => 'warning',
                            SubscriptionStatus::Expired => 'danger',
                            SubscriptionStatus::Paused => 'danger',
                            SubscriptionStatus::Cancelled => 'danger',
                            default => 'gray',
                        },
                    )
                    ->placeholder('Sin suscripción'),

                TextColumn::make('timezone')
                    ->label('Zona horaria')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('created_at')
                    ->label('Creada')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Estado')
                    ->options([
                        EntityStatus::Active->value => 'Activa',
                        EntityStatus::Inactive->value => 'Inactiva',
                        EntityStatus::Blocked->value => 'Bloqueada',
                    ]),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ]);

    }
}