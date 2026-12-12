<?php

namespace App\Filament\Platform\Resources\Users\Schemas;

use App\Enums\Locale;
use App\Enums\RoleName;
use App\Enums\UserStatus;
use App\Models\Entity;
use App\Models\User;
use App\Support\UserData;
use App\Support\UserPasswordRules;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Datos del usuario')
                    ->schema([

                        FileUpload::make('photo')
                            ->label('Foto')
                            ->image()
                            ->imageEditor()
                            ->imageCropAspectRatio('1:1')
                            ->disk('public')
                            ->directory('imagenes/perfiles')
                            ->visibility('public')
                            ->maxSize(5120)
                            ->nullable()
                            ->saveUploadedFileUsing(
                                function (TemporaryUploadedFile $file): string {
                                    return $file->store(
                                        'imagenes/perfiles',
                                        'public',
                                    );
                                },
                            )
                            ->columnSpanFull(),

                        TextInput::make('first_name')
                            ->label('Nombre')
                            ->required()
                            ->rules(UserData::nameRules())
                            ->validationMessages(UserData::validationMessages())
                            ->dehydrateStateUsing(
                                fn (?string $state): ?string => UserData::normalizeName($state),
                            ),

                        TextInput::make('last_name')
                            ->label('Apellidos')
                            ->required()
                            ->rules(UserData::lastNameRules())
                            ->validationMessages(UserData::validationMessages())
                            ->dehydrateStateUsing(
                                fn (?string $state): ?string => UserData::normalizeLastName($state),
                            ),

                        TextInput::make('email')
                            ->label('Email')
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->rules(
                                fn (string $operation): array => $operation === 'create'
                                    ? [
                                        ...UserData::emailRules(),
                                        function (
                                            string $attribute,
                                            mixed $value,
                                            \Closure $fail,
                                        ): void {
                                            $email = UserData::normalizeEmail(
                                                (string) $value,
                                            );

                                            $exists = User::query()
                                                ->whereNull('deleted_at')
                                                ->whereRaw(
                                                    'LOWER(TRIM(email)) = ?',
                                                    [$email],
                                                )
                                                ->exists();

                                            if ($exists) {
                                                $fail(
                                                    'Ya existe un usuario registrado con este correo electrónico.',
                                                );
                                            }
                                        },
                                    ]
                                    : [],
                            )
                            ->validationMessages(UserData::emailMessages())
                            ->maxLength(255)
                            ->dehydrateStateUsing(
                                fn (?string $state): ?string =>
                                    filled($state)
                                        ? UserData::normalizeEmail($state)
                                        : $state,
                            )
                            ->disabled(fn (string $operation): bool => $operation === 'edit')
                            ->dehydrated(fn (string $operation): bool => $operation !== 'edit'),

                        TextInput::make('phone')
                            ->label('Teléfono')
                            ->tel()
                            ->placeholder('+34 600 000 000')
                            ->maxLength(16)
                            ->nullable()
                            ->rules(UserData::phoneRules())
                            ->validationMessages(UserData::phoneMessages())
                            ->dehydrateStateUsing(
                                fn (?string $state): ?string =>
                                    UserData::normalizePhone($state),
                            ),

                        Select::make('locale')
                            ->label('Idioma')
                            ->options([
                                Locale::Es->value => 'Español',
                                Locale::En->value => 'Inglés',
                            ])
                            ->default(Locale::Es->value)
                            ->required()
                            ->hidden(),

                        Select::make('status')
                            ->label('Estado')
                            ->options(
                                fn (?User $record): array => match ($record?->status) {
                                    null, UserStatus::Inactive => [
                                        UserStatus::Inactive->value => 'Inactivo (pendiente de verificación)',
                                        UserStatus::Blocked->value => 'Bloqueado',
                                    ],
                                    default => [
                                        UserStatus::Active->value => 'Activo',
                                        UserStatus::Blocked->value => 'Bloqueado',
                                    ],
                                },
                            )
                            ->default(
                                fn (?User $record): string =>
                                    $record?->status->value
                                        ?? UserStatus::Inactive->value,
                            )
                            ->disabled(
                                fn (string $operation): bool => $operation === 'create',
                            )
                            ->dehydrated(
                                fn (string $operation): bool => $operation !== 'create',
                            )
                            ->required(),

                    ])
                    ->columns(2),

                Section::make('Contraseña')
                    ->description(
                        'La contraseña debe tener al menos 12 caracteres, incluir mayúsculas, minúsculas y números, y no aparecer en filtraciones de datos. Al editar, déjala vacía si no deseas cambiarla.',
                    )
                    ->schema([

                        TextInput::make('password')
                            ->label('Contraseña')
                            ->password()
                            ->revealable()
                            ->required(
                                fn (string $operation): bool =>
                                    $operation === 'create',
                            )
                            ->rules(
                                fn (string $operation): array => $operation === 'create'
                                    ? [
                                        'required',
                                        ...UserPasswordRules::rules(),
                                    ]
                                    : [
                                        'nullable',
                                        ...UserPasswordRules::rules(),
                                    ],
                            )
                            ->validationMessages(UserPasswordRules::messages())
                            ->dehydrated(
                                fn (?string $state): bool => filled($state),
                            )
                            ->confirmed(),

                        TextInput::make('password_confirmation')
                            ->label('Confirmar contraseña')
                            ->password()
                            ->revealable()
                            ->required(
                                fn (string $operation): bool =>
                                    $operation === 'create',
                            )
                            ->dehydrated(false),

                    ])
                    ->columns(2),

                Section::make('Asignación a una entidad activa (se salta la invitación tenant)')
                    ->description(
                        'Al crear el usuario puedes asignar una entidad y un rol. '
                        . 'Al editarlo, selecciona una entidad existente para cambiar '
                        . 'únicamente su rol en ella.',
                    )
                    ->schema([
                        Select::make('entity_id')
                            ->label('Entidad')
                            ->options(
                                fn (?User $record, string $operation): array =>
                                    $operation === 'edit'
                                        ? ($record?->entities()
                                            ->orderBy('entities.name')
                                            ->pluck('entities.name', 'entities.id')
                                            ->all() ?? [])
                                        : Entity::query()
                                            ->orderBy('name')
                                            ->pluck('name', 'id')
                                            ->all(),
                            )
                            ->searchable()
                            ->preload()
                            ->live()
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->validationMessages([
                                'required' => 'Debes seleccionar una entidad para registrar al usuario.',
                            ])
                            ->visible(
                                fn (string $operation): bool =>
                                    in_array($operation, ['create', 'edit'], true),
                            ),

                        Select::make('role')
                            ->label('Nuevo rol en la entidad')
                            ->options(
                                fn (string $operation): array => $operation === 'create'
                                    ? [
                                        RoleName::Admin->value => 'Administrador',
                                        RoleName::Manager->value => 'Gestor',
                                        RoleName::Staff->value => 'Personal',
                                    ]
                                    : [
                                        RoleName::Admin->value => 'Administrador',
                                        RoleName::Manager->value => 'Gestor',
                                        RoleName::Staff->value => 'Personal',
                                    ],
                            )
                            ->required(
                                fn (Get $get): bool => filled($get('entity_id')),
                            )
                            ->visible(
                                fn (Get $get, string $operation): bool =>
                                    in_array($operation, ['create', 'edit'], true)
                                    && filled($get('entity_id')),
                            )
                            ->helperText(
                                'El rol Propietario no se puede asignar desde esta pantalla y tampoco cambiarlo por otro rol.',
                            ),
                    ])
                    ->columns(2),

            ]);
    }
}
