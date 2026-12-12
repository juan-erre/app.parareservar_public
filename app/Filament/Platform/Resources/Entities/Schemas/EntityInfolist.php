<?php

namespace App\Filament\Platform\Resources\Entities\Schemas;

use App\Enums\ActiveStatus;
use App\Enums\EntityStatus;
use App\Enums\RoleName;
use App\Enums\SubscriptionStatus;
use App\Models\Entity;
use App\Services\EntityPlanService;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\DB;

class EntityInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identificación')
                    ->schema([
                        ImageEntry::make('logo')
                            ->label('Logo:')
                            ->disk('public')
                            ->height(80)
                            ->width(80)
                            ->extraImgAttributes([
                                'class' => 'object-contain rounded-lg',
                            ])
                            ->placeholder('Sin logo'),

                        TextEntry::make('name')
                            ->label('Nombre:'),

                        TextEntry::make('legal_name')
                            ->label('Razón social:')
                            ->placeholder('Sin indicar'),

                        TextEntry::make('tax_id')
                            ->label('NIF / CIF:')
                            ->placeholder('Sin indicar'),

                        TextEntry::make('owner')
                            ->label('Propietario:')
                            ->state(function (Entity $record): ?string {
                                $owner = DB::table('entity_user')
                                    ->join(
                                        'users',
                                        'users.id',
                                        '=',
                                        'entity_user.user_id',
                                    )
                                    ->join(
                                        'model_has_roles',
                                        function ($join) use ($record) {
                                            $join->on(
                                                'model_has_roles.model_id',
                                                '=',
                                                'users.id',
                                            )
                                                ->where(
                                                    'model_has_roles.model_type',
                                                    \App\Models\User::class,
                                                )
                                                ->where(
                                                    'model_has_roles.team_id',
                                                    '=',
                                                    $record->id,
                                                );
                                        },
                                    )
                                    ->join(
                                        'roles',
                                        function ($join) use ($record) {
                                            $join->on(
                                                'roles.id',
                                                '=',
                                                'model_has_roles.role_id',
                                            )
                                                ->where(
                                                    'roles.name',
                                                    '=',
                                                    RoleName::Owner->value,
                                                )
                                                ->where(
                                                    'roles.guard_name',
                                                    '=',
                                                    'web',
                                                )
                                                ->where(
                                                    'roles.team_id',
                                                    '=',
                                                    $record->id,
                                                );
                                        },
                                    )
                                    ->where(
                                        'entity_user.entity_id',
                                        $record->id,
                                    )
                                    ->where(
                                        'entity_user.status',
                                        ActiveStatus::Active->value,
                                    )
                                    ->where(
                                        'users.is_platform_admin',
                                        false,
                                    )
                                    ->whereNull('users.deleted_at')
                                    ->select(
                                        'users.first_name',
                                        'users.last_name',
                                        'users.email',
                                    )
                                    ->first();

                                if (! $owner) {
                                    return null;
                                }

                                return trim(
                                    $owner->first_name . ' '
                                    . $owner->last_name,
                                ) . ' (' . $owner->email . ')';
                            })
                            ->placeholder('Sin propietario'),
                    ])
                    ->columns(2),

                Section::make('Estado y suscripción SaaS')
                    ->schema([
                        TextEntry::make('status')
                            ->label('Estado:')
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
                            ),

                        TextEntry::make('subscription_plan')
                            ->label('Plan')
                            ->state(
                                fn (Entity $record): ?string => app(EntityPlanService::class)
                                    ->latestSubscription($record)
                                    ?->plan
                                    ?->name,
                            )
                            ->placeholder('Sin suscripción'),

                        TextEntry::make('subscription_status')
                            ->label('Estado de la suscripción:')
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
                    ])
                    ->columns(2),

                Section::make('Contacto')
                    ->schema([
                        TextEntry::make('email')
                            ->label('Email:')
                            ->placeholder('Sin indicar')
                            ->copyable(),

                        TextEntry::make('formatted_phone')
                            ->label('Teléfono:')
                            ->placeholder('Sin indicar')
                            ->copyable(),

                        TextEntry::make('website')
                            ->label('Sitio web:')
                            ->placeholder('Sin indicar')
                            ->url(
                                fn (?string $state): ?string => filled($state)
                                    ? $state
                                    : null,
                            )
                            ->openUrlInNewTab(),

                        TextEntry::make('contact_person')
                            ->label('Persona de contacto:')
                            ->placeholder('Sin indicar'),
                    ])
                    ->columns(2),

                Section::make('Notas')
                    ->schema([
                        TextEntry::make('notes')
                            ->label('Notas')
                            ->placeholder('Sin notas')
                            ->columnSpanFull(),
                    ]),

                Section::make('Registros')
                    ->schema([
                        TextEntry::make('created_at')
                            ->label('Creada:')
                            ->dateTime(
                                'd \d\e F \d\e Y, H:i',
                                timezone: 'Europe/Madrid',
                            ),

                        TextEntry::make('updated_at')
                            ->label('Actualizada:')
                            ->dateTime(
                                'd \d\e F \d\e Y, H:i',
                                timezone: 'Europe/Madrid',
                            ),

                        TextEntry::make('deleted_at')
                            ->label('Eliminada:')
                            ->dateTime(
                                'd \d\e F \d\e Y, H:i',
                                timezone: 'Europe/Madrid',
                            )
                            ->placeholder('No eliminada'),
                    ])
                    ->columns(3),
            ]);
    }
}
