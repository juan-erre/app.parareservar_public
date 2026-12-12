<?php

namespace App\Filament\Platform\Resources\Users\Schemas;

use App\Enums\ConsentStatus;
use App\Enums\OrderStatus;
use App\Enums\UserStatus;
use App\Models\Order;
use App\Models\User;
use App\Models\UserConsent;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\DB;
use App\Enums\ConsentType;
use Filament\Infolists\Components\ImageEntry;

class UserInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Usuario')
                    ->schema([

                    ImageEntry::make('photo')
                        ->label('Foto')
                        ->disk('public')
                        ->circular()
                        ->imageSize(120)
                        ->defaultImageUrl(
                            asset('storage/imagenes/perfiles/perfil_default.webp'),
                        ),

                        TextEntry::make('first_name')
                            ->label('Nombre:'),

                        TextEntry::make('last_name')
                            ->label('Apellidos:'),

                        TextEntry::make('email')
                            ->label('Email:'),

                        TextEntry::make('formatted_phone')
                            ->label('Teléfono:')
                            ->placeholder('No indicado'),

                        TextEntry::make('status')
                            ->label('Estado usuario:')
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

                    ])
                    ->columns(2),

                Section::make('Entidades y Rol')
                    ->schema([
                        TextEntry::make('entities')
                            ->hiddenLabel() // Oculta la etiqueta por completo
                            ->state(
                                fn (User $record): array => self::entityAndRoleLabels($record),
                            )
                            ->listWithLineBreaks()
                            ->bulleted(),
                    ]),

                Section::make('Reservas asociadas')
                    ->schema([
                        TextEntry::make('successful_orders_count')
                            ->label('Reseras realizadas:')
                            ->state(
                                fn (User $record): int => Order::query()
                                    ->where('user_id', $record->id)
                                    ->where('status', OrderStatus::Paid)
                                    ->count(),
                            ),
                    ]),

                Section::make('Consentimientos globales registrados')
                    ->schema([
                        self::consentEntry(
                            'consent_privacy',
                            'Privacidad (G)',
                            ConsentType::Privacy->value,
                        ),

                        self::consentEntry(
                            'consent_privacy_data_transfer',
                            'Cesión de datos (privacidad G)',
                            ConsentType::DataTransfer->value,
                        ),

                        self::consentEntry(
                            'consent_privacy_image',
                            'Imagen (privacidad G)',
                            ConsentType::ImageTransfer->value,
                        ),

                        self::consentEntry(
                            'consent_cookies',
                            'Cookies (G)',
                            ConsentType::Cookies->value,
                        ),

                        self::consentEntry(
                            'consent_marketing',
                            'Marketing (G)',
                            ConsentType::Marketing->value,
                        ),

                    ])
                    ->columns(2),

                Section::make('Verificaciones')
                    ->schema([

                        TextEntry::make('created_at')
                            ->label('Fecha de registro:')
                            ->dateTime(
                                'd \d\e F \d\e Y, H:i',
                                timezone: 'Europe/Madrid',
                            ),

                        TextEntry::make('updated_at')
                            ->label('Última actualización:')
                            ->dateTime(
                                'd \d\e F \d\e Y, H:i',
                                timezone: 'Europe/Madrid',
                            ),

                        TextEntry::make('email_verified_at')
                            ->label('Email verificado:')
                            ->dateTime(
                                'd \d\e F \d\e Y, H:i',
                                timezone: 'Europe/Madrid',
                            )
                            ->placeholder('Nunca'),

                        TextEntry::make('last_login_at')
                            ->label('Última sesión:')
                            ->dateTime(
                                'd \d\e F \d\e Y, H:i',
                                timezone: 'Europe/Madrid',
                            )
                            ->placeholder('Nunca'),
                    ])
                    ->columns(2),
            ]);
    }

    private static function consentEntry(
        string $name,
        string $label,
        string $consentType,
    ): IconEntry {
        return IconEntry::make($name)
            ->label($label)
            ->state(
                fn (User $record): ?bool => self::hasGrantedConsent(
                    $record->id,
                    $consentType,
                ),
            )
            ->boolean()
            ->color(
                fn (?bool $state): string => match ($state) {
                    true => 'success',
                    false => 'warning',
                    default => 'gray',
                },
            )
            ->tooltip(
                fn (?bool $state): string => match ($state) {
                    true => 'Aceptado',
                    false => 'Rechazado',
                    default => 'Sin registro',
                },
            );
    }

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
}
