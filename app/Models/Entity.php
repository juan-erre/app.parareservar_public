<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Enums\EntityStatus;
use App\Enums\Locale;
use App\Models\Order;                       // Importante añadir si usamos scopeBindings()
use App\Models\TicketValidationDevice;
use App\Models\Ticket;

class Entity extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'legal_name',
        'tax_id',
        'email',
        'phone',
        'website',
        'logo',
        'contact_person',
        'notes',
        'status',
        'timezone',
        'locale',
    ];

    protected function casts(): array
    {
        return [
            'status' => EntityStatus::class,
            'locale' => Locale::class,
        ];
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->using(EntityUser::class)
            ->withPivot('status')
            ->withTimestamps();
    }

    public function getFormattedPhoneAttribute(): ?string
    {
        return filled($this->phone)
            ? trim($this->phone)
            : null;
    }

    public function settings(): HasMany
    {
        return $this->hasMany(EntitySetting::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function activities(): HasMany
    {
        return $this->hasMany(Activity::class);
    }

    public function activityCategories(): HasMany
    {
        return $this->hasMany(ActivityCategory::class);
    }

    public function venues(): HasMany
    {
        return $this->hasMany(Venue::class);
    }

    public function feeTypes(): HasMany
    {
        return $this->hasMany(FeeType::class);
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    public function legalDocuments(): HasMany
    {
        return $this->hasMany(LegalDocument::class);
    }

    public function consents(): HasMany
    {
        return $this->hasMany(UserConsent::class);
    }

        public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function ticketValidationDevices(): HasMany
    {
        return $this->hasMany(TicketValidationDevice::class);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    public function ticketRefundRequests(): HasMany
    {
        return $this->hasMany(TicketRefundRequest::class);
    }

    public function ticketTypes(): HasMany
    {
        return $this->hasMany(TicketType::class);
    }
}

