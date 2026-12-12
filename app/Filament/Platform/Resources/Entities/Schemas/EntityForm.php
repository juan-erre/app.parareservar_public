<?php

namespace App\Filament\Platform\Resources\Entities\Schemas;

use App\Enums\ActiveStatus;
use App\Enums\EntityStatus;
use App\Enums\PlanStatus;
use App\Enums\RoleName;
use App\Enums\SubscriptionStatus;
use App\Models\Plan;
use App\Models\User;
use App\Services\EntityPlanService;
use App\Services\SubscriptionPaymentCalendarService;
use App\Support\EntityData;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class EntityForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identificación')
                    ->schema([
                        FileUpload::make('logo')
                            ->label('Logo')
                            ->image()
                            ->imageEditor()
                            ->imageCropAspectRatio('1:1')
                            ->disk('public')
                            ->directory('imagenes/entidades/logos')
                            ->visibility('public')
                            ->maxSize(5120)
                            ->nullable()
                            ->saveUploadedFileUsing(
                                function (TemporaryUploadedFile $file): string {
                                    return $file->store(
                                        'imagenes/entidades/logos',
                                        'public',
                                    );
                                },
                            )
                            ->columnSpanFull(),

                        TextInput::make('name')
                            ->label('Nombre:')
                            ->required()
                            ->rules(EntityData::nameRules())
                            ->validationMessages(EntityData::messages())
                            ->maxLength(150)
                            ->dehydrateStateUsing(
                                fn (?string $state): ?string => EntityData::normalizeName($state),
                            ),

                        TextInput::make('legal_name')
                            ->label('Razón social:')
                            ->nullable()
                            ->rules(EntityData::legalNameRules())
                            ->validationMessages(EntityData::messages())
                            ->maxLength(200)
                            ->dehydrateStateUsing(
                                fn (?string $state): ?string => EntityData::normalizeLegalName($state),
                            ),

                        TextInput::make('tax_id')
                            ->label('NIF / CIF:')
                            ->nullable()
                            ->rules(EntityData::taxIdRules())
                            ->validationMessages(EntityData::messages())
                            ->maxLength(50)
                            ->dehydrateStateUsing(
                                fn (?string $state): ?string => EntityData::normalizeTaxId($state),
                            ),

                        Select::make('owner_user_id')
                            ->label('Usuario propietario:')
                            ->options(function ($record): array {
                                $users = User::query()
                                    ->where('is_platform_admin', false)
                                    ->whereNull('deleted_at')
                                    ->orderBy('first_name')
                                    ->orderBy('last_name')
                                    ->get();

                                if ($record) {
                                    $ownerUserId = DB::table('entity_user')
                                        ->join(
                                            'model_has_roles',
                                            function ($join) use ($record) {
                                                $join->on(
                                                    'model_has_roles.model_id',
                                                    '=',
                                                    'entity_user.user_id',
                                                )->where(
                                                    'model_has_roles.model_type',
                                                    '=',
                                                    User::class,
                                                )->where(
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
                                                )->where(
                                                    'roles.name',
                                                    '=',
                                                    RoleName::Owner->value,
                                                )->where(
                                                    'roles.guard_name',
                                                    '=',
                                                    'web',
                                                )->where(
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
                                        ->value('entity_user.user_id');

                                    if ($ownerUserId) {
                                        $currentOwner = User::query()
                                            ->whereKey($ownerUserId)
                                            ->where(
                                                'is_platform_admin',
                                                false,
                                            )
                                            ->whereNull('deleted_at')
                                            ->first();

                                        if ($currentOwner) {
                                            $users->push($currentOwner);
                                            $users = $users->unique('id');
                                        }
                                    }
                                }

                                return $users->mapWithKeys(
                                    fn (User $user): array => [
                                        $user->id => trim(
                                            $user->first_name . ' '
                                            . $user->last_name,
                                        ) . ' (' . $user->email . ')',
                                    ],
                                )->all();
                            })
                            ->searchable()
                            ->required()
                            ->disabled(fn ($record): bool => $record !== null)
                            ->dehydrated(fn ($record): bool => $record === null)
                            ->rules([
                                Rule::exists('users', 'id')
                                    ->where('is_platform_admin', false),
                            ])
                            ->helperText(
                                fn ($record): string => $record
                                    ? 'El propietario actual no se puede cambiar desde la edición de la entidad.'
                                    : 'Selecciona un usuario registrado, será propietario de la entidad (se asignará la entidad y rol owner al usuario).',
                            ),
                    ])
                    ->columns(2),

                Section::make('Estado y suscripción SaaS')
                    ->schema([
                        TextInput::make('status_display')
                            ->label('Estado de la entidad:')
                            ->formatStateUsing(function (
                                $state,
                                $record,
                            ): string {
                                $status = $record?->status ?? $state;

                                $status = $status instanceof EntityStatus
                                    ? $status
                                    : EntityStatus::tryFrom((string) $status);

                                return match ($status) {
                                    EntityStatus::Active => 'Activa',
                                    EntityStatus::Inactive => 'Inactiva',
                                    EntityStatus::Blocked => 'Bloqueada',
                                    default => 'Sin estado',
                                };
                            })
                            ->disabled()
                            ->dehydrated(false)
                            ->visible(fn ($record): bool => $record !== null),

                        Checkbox::make('block_entity')
                            ->label('Bloquear entidad')
                            ->default(false)
                            ->formatStateUsing(
                                fn ($state, $record): bool =>
                                    $record?->status === EntityStatus::Blocked,
                            )
                            ->dehydrated()
                            ->visible(fn ($record): bool => $record !== null)
                            ->helperText(
                                'Marca esta opción para bloquear la entidad al guardar. Desmarcarla permite reevaluar su estado.',
                            ),

                        \Filament\Forms\Components\Hidden::make(
                            'subscription_original_plan_id',
                        )
                            ->dehydrated(false),

                        Select::make('subscription_plan_id')
                            ->label('Plan suscrito:')
                            ->options(
                                fn (): array => Plan::query()
                                    ->where('status', PlanStatus::Active->value)
                                    ->orderBy('sort_order')
                                    ->orderBy('name')
                                    ->pluck('name', 'id')
                                    ->all(),
                            )
                            ->searchable()
                            ->preload()
                            ->live()
                            ->afterStateUpdated(function (
                                $state,
                                Set $set,
                            ): void {
                                $plan = Plan::query()->find($state);

                                if (
                                    $plan !== null
                                    && (float) $plan->price_monthly === 0.0
                                    && (float) $plan->price_yearly === 0.0
                                ) {
                                    $set(
                                        'subscription_status',
                                        SubscriptionStatus::Active->value,
                                    );
                                }
                            })
                            ->required()
                            ->helperText(
                                'Al cambiar el plan se conservará el histórico de suscripciones.',
                            ),

                        Select::make('subscription_status')
                            ->label('Estado de la suscripción:')
                            ->options(function (
                                Get $get,
                                $record,
                            ): array {
                                $planId = $get('subscription_plan_id');
                                $originalPlanId = $get('subscription_original_plan_id');

                                $planChanged = $record !== null
                                    && (string) $planId !== (string) $originalPlanId;

                                $plan = $planId
                                    ? Plan::query()->find($planId)
                                    : null;

                                $isFreePlan = $plan !== null
                                    && (float) $plan->price_monthly === 0.0
                                    && (float) $plan->price_yearly === 0.0;

                                if ($isFreePlan) {
                                    $calculatedStatus = SubscriptionStatus::Active;
                                } elseif ($planChanged) {
                                    $calculatedStatus = SubscriptionStatus::Expired;
                                } else {
                                    $calculatedStatus = SubscriptionStatus::Active;

                                    if ($record !== null) {
                                        $subscription = app(EntityPlanService::class)
                                            ->latestSubscription($record);

                                        if ($subscription !== null) {
                                            $calculatedStatus = app(
                                                SubscriptionPaymentCalendarService::class,
                                            )->calculateCalendarStatus($subscription);
                                        }
                                    }
                                }

                                $calculatedLabel = match ($calculatedStatus) {
                                    SubscriptionStatus::Active => 'Activa',
                                    SubscriptionStatus::PastDue => 'Pago pendiente',
                                    SubscriptionStatus::Expired => 'Expirada por impago',
                                    default => 'Expirada por impago',
                                };

                                return [
                                    $calculatedStatus->value => $calculatedLabel,
                                    SubscriptionStatus::Trialing->value => 'En prueba',
                                    SubscriptionStatus::Paused->value => 'Pausada',
                                    SubscriptionStatus::Cancelled->value => 'Cancelada',
                                ];
                            })
                            ->default(SubscriptionStatus::Active->value)
                            ->live()
                            ->disabled(function (Get $get): bool {
                                $planId = $get('subscription_plan_id');

                                if (! $planId) {
                                    return false;
                                }

                                $plan = Plan::query()->find($planId);

                                return $plan !== null
                                    && (float) $plan->price_monthly === 0.0
                                    && (float) $plan->price_yearly === 0.0;
                            })
                            ->required(),
                    ])
                    ->columns(2),

                Section::make('Contacto')
                    ->schema([
                        TextInput::make('email')
                            ->label('Email:')
                            ->email()
                            ->nullable()
                            ->rules(EntityData::emailRules())
                            ->validationMessages(EntityData::messages())
                            ->maxLength(255)
                            ->dehydrateStateUsing(
                                fn (?string $state): ?string => EntityData::normalizeEmail($state),
                            ),

                        TextInput::make('phone')
                            ->label('Teléfono:')
                            ->tel()
                            ->placeholder('+34 600 000 000')
                            ->nullable()
                            ->rules(EntityData::phoneRules())
                            ->validationMessages(EntityData::messages())
                            ->maxLength(16)
                            ->dehydrateStateUsing(
                                fn (?string $state): ?string => EntityData::normalizePhone($state),
                            ),

                        TextInput::make('website')
                            ->label('Sitio web:')
                            ->nullable()
                            ->maxLength(255)
                            ->dehydrateStateUsing(
                                fn (?string $state): ?string => EntityData::normalizeWebsite($state),
                            ),

                        TextInput::make('contact_person')
                            ->label('Persona de contacto:')
                            ->nullable()
                            ->rules(EntityData::contactPersonRules())
                            ->validationMessages(EntityData::messages())
                            ->maxLength(150)
                            ->dehydrateStateUsing(
                                fn (?string $state): ?string => EntityData::normalizeContactPerson($state),
                            ),

                        TextInput::make('timezone')
                            ->label('Zona horaria')
                            ->default('Europe/Madrid')
                            ->required()
                            ->hidden(),
                    ])
                    ->columns(2),

                Section::make('Notas')
                    ->schema([
                        Textarea::make('notes')
                            ->label('Notas')
                            ->rows(5)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
