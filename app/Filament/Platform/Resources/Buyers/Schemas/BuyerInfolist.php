<?php

namespace App\Filament\Platform\Resources\Buyers\Schemas;

use App\Enums\ConsentStatus;
use App\Enums\ConsentType;
use App\Enums\OrderStatus;
use App\Enums\UserStatus;
use App\Models\Order;
use App\Models\User;
use App\Models\UserConsent;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Infolists\Components\ImageEntry;

class BuyerInfolist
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
                            ->label('Estado:')
                            ->badge()
                            ->formatStateUsing(
                                fn (UserStatus|string|null $state): string => self::userStatusLabel($state),
                            )
                            ->color(
                                fn (UserStatus|string|null $state): string => self::userStatusColor($state),
                            ),

                    ])
                    ->columns(2),

                Section::make('Reservas asociadas')
                    ->schema([
                        TextEntry::make('successful_orders_count')
                            ->label('Reservas compradas:')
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

    /**
     * Crea una entrada de solo lectura para un consentimiento global.
     */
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
            ->placeholder('')
            ->color(
                fn (?bool $state): string => self::consentColor($state),
            )
            ->tooltip(
                fn (?bool $state): string => self::consentTooltip($state),
            );
    }

    /**
     * Consulta el consentimiento global más reciente del comprador.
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