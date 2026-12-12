<?php

namespace App\Models;

use App\Enums\Locale;
use App\Enums\UserStatus;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasAvatar;
use Filament\Models\Contracts\HasName;
use Filament\Panel;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Illuminate\Database\Eloquent\SoftDeletes;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements FilamentUser, HasName, HasAvatar
{
    use HasApiTokens;
    use HasFactory;
    use Notifiable;
    use HasRoles;
    use SoftDeletes;

    // platform_admin no se debe añadir a fillable.
    protected $fillable = [
        'first_name',
        'last_name',
        'email',
        'password',
        'phone',
        'photo',
        'status',
        'locale',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'status' => UserStatus::class,
            'locale' => Locale::class,
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'is_platform_admin' => 'boolean',
            'password' => 'hashed',
            'login_verification_at' => 'datetime',
        ];
    }

    public function entities(): BelongsToMany
    {
        return $this->belongsToMany(Entity::class)
            ->using(EntityUser::class)
            ->withPivot('status')
            ->withTimestamps();
    }

    /**
     * Solicitudes de entidad presentadas por el usuario.
     */
    public function preEntities(): HasMany
    {
        return $this->hasMany(PreEntity::class);
    }

    /**
     * Solicitudes de entidad revisadas por el usuario.
     */
    public function reviewedPreEntities(): HasMany
    {
        return $this->hasMany(
            PreEntity::class,
            'reviewed_by',
        );
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    public function ticketTransfersFrom(): HasMany
    {
        return $this->hasMany(TicketTransfer::class, 'from_user_id');
    }

    public function ticketTransfersTo(): HasMany
    {
        return $this->hasMany(TicketTransfer::class, 'to_user_id');
    }

    public function consents(): HasMany
    {
        return $this->hasMany(UserConsent::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    // Da formato al teléfono, pero no valida números reales
    // ni identifica todos los prefijos internacionales.
    public function getFormattedPhoneAttribute(): ?string
    {
        if (blank($this->phone)) {
            return null;
        }

        $phone = preg_replace('/\D+/', '', $this->phone);

        // Tiene prefijo español 34.
        if (str_starts_with($phone, '34') && strlen($phone) === 11) {
            return '+34 ' . substr($phone, 2, 3)
                . ' ' . substr($phone, 5, 3)
                . ' ' . substr($phone, 8, 3);
        }

        // Tiene nueve cifras, pero no prefijo internacional.
        if (strlen($phone) === 9) {
            return substr($phone, 0, 3)
                . ' ' . substr($phone, 3, 3)
                . ' ' . substr($phone, 6, 3);
        }

        // Otros formatos se muestran sin alterar.
        return $this->phone;
    }

    // Normalización centralizada del email.
    protected function email(): Attribute
    {
        return Attribute::make(
            set: fn (string $value): string => mb_strtolower(trim($value)),
        );
    }

    // Acceso a los paneles de Filament.
    public function canAccessPanel(Panel $panel): bool
    {
        return match ($panel->getId()) {
            'platform' => $this->is_platform_admin === true,

            'entity' => $this->is_platform_admin === true
                || app(
                    \App\Services\AccessibleEntityService::class,
                )->queryFor($this)->exists(),

            default => false,
        };
    }

    // Muestra las iniciales en el backoffice de Filament.
    public function getFilamentName(): string
    {
        return trim(
            $this->first_name . ' ' . $this->last_name,
        );
    }

    // Muestra el avatar en Filament.
    public function getFilamentAvatarUrl(): ?string
    {
        return $this->photo
            ? Storage::disk('public')->url($this->photo)
            : null;
    }
}
