<?php

namespace App\Filament\Entity\Pages;

use App\Enums\PermissionName;
use App\Enums\TicketValidationResult;
use App\Enums\ValidationDeviceStatus;
use App\Models\Activity;
use App\Models\ActivitySession;
use App\Models\Entity;
use App\Models\TicketValidationDevice;
use App\Services\TicketValidationService;
use App\Tenancy\TenantContext;
use Filament\Pages\Page;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

class ValidateTickets extends Page
{
    protected static string|\BackedEnum|null $navigationIcon =
        \Filament\Support\Icons\Heroicon::OutlinedQrCode;

    protected static string|\UnitEnum|null $navigationGroup = 'Ventas';

    protected static ?string $navigationLabel = 'Validar entradas';

    protected static ?string $title = 'Validación de entradas';

    protected static ?int $navigationSort = 53;

    protected string $view = 'filament.entity.pages.validate-tickets';

    public ?int $activityId = null;

    public ?int $sessionId = null;

    public ?int $validationDeviceId = null;

    public string $validationToken = '';

    public ?TicketValidationResult $result = null;

    public ?string $resultTicketCode = null;

    public ?string $resultHolderName = null;

    public ?string $resultSession = null;

    // Hace que no se muestre en el menu
    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);
    }

    public static function canAccess(): bool
    {
        return app(TenantContext::class)->has()
            && auth()->user()?->can(
                PermissionName::TicketsValidate->value,
            );
    }

    public function updatedActivityId(): void
    {
        $this->sessionId = null;
        $this->clearResult();
    }

    public function updatedSessionId(): void
    {
        $this->clearResult();
    }

    public function updatedValidationDeviceId(): void
    {
        $this->clearResult();
    }

    public function updatedValidationToken(): void
    {
        $this->clearResult();
    }

    public function getActivities(): Collection
    {
        return Activity::query()
            ->where('entity_id', $this->entity()->id)
            ->orderBy('name_es')
            ->get();
    }

    public function getSessions(): Collection
    {
        if (! $this->activityId) {
            return new Collection();
        }

        return ActivitySession::query()
            ->where('activity_id', $this->activity()->id)
            ->orderBy('starts_at')
            ->get();
    }

    public function getValidationDevices(): Collection
    {
        return TicketValidationDevice::query()
            ->where('entity_id', $this->entity()->id)
            ->where('status', ValidationDeviceStatus::Active)
            ->orderBy('name')
            ->get();
    }

    public function validateTicket(): void
    {
        abort_unless(static::canAccess(), 403);

        $this->validate([
            'activityId' => ['required', 'integer'],
            'sessionId' => ['required', 'integer'],
            'validationDeviceId' => ['required', 'integer'],
            'validationToken' => ['required', 'string', 'max:255'],
        ]);

        $entity = $this->entity();
        $activity = $this->activity();
        $session = $this->session();
        $device = $this->validationDevice();

        try {
            $validation = app(TicketValidationService::class)->validate(
                entity: $entity,
                validationToken: $this->validationToken,
                validationDevice: $device,
                validatedBy: auth()->user(),
                deviceInfo: [
                    'source' => 'filament',
                ],
                ipAddress: request()->ip(),
                metadata: [
                    'activity_id' => $activity->id,
                    'session_id' => $session->id,
                ],
                expectedSession: $session,
            );
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $field => $messages) {
                foreach ($messages as $message) {
                    $this->addError('validationToken', $message);
                }
            }

            return;
        }

        $validation->load('ticket');

        $this->result = $validation->result;
        $this->resultTicketCode = $validation->ticket->code;
        $this->resultHolderName = $validation->ticket->holder_name;
        $this->resultSession = $session->starts_at?->format('d/m/Y H:i');

        $this->validationToken = '';
    }

    private function entity(): Entity
    {
        $entity = app(TenantContext::class)->entity();

        abort_unless($entity instanceof Entity, 403);

        return $entity;
    }

    private function activity(): Activity
    {
        return Activity::query()
            ->where('entity_id', $this->entity()->id)
            ->whereKey($this->activityId)
            ->firstOrFail();
    }

    private function session(): ActivitySession
    {
        return ActivitySession::query()
            ->where('activity_id', $this->activity()->id)
            ->whereKey($this->sessionId)
            ->firstOrFail();
    }

    private function validationDevice(): TicketValidationDevice
    {
        return TicketValidationDevice::query()
            ->where('entity_id', $this->entity()->id)
            ->where('status', ValidationDeviceStatus::Active)
            ->whereKey($this->validationDeviceId)
            ->firstOrFail();
    }

    private function clearResult(): void
    {
        $this->reset([
            'result',
            'resultTicketCode',
            'resultHolderName',
            'resultSession',
        ]);
    }

    public function resultLabel(): ?string
    {
        return match ($this->result) {
            TicketValidationResult::Valid => 'Entrada válida',
            TicketValidationResult::AlreadyUsed => 'Entrada ya utilizada',
            TicketValidationResult::Cancelled => 'Entrada cancelada',
            TicketValidationResult::Refunded => 'Entrada reembolsada',
            TicketValidationResult::Expired => 'Entrada expirada',
            TicketValidationResult::WrongSession => 'Sesión incorrecta',
            TicketValidationResult::Invalid => 'Entrada no válida',
            null => null,
        };
    }

    public function resultColor(): string
    {
        return match ($this->result) {
            TicketValidationResult::Valid => 'success',
            TicketValidationResult::AlreadyUsed,
            TicketValidationResult::WrongSession => 'warning',
            TicketValidationResult::Cancelled,
            TicketValidationResult::Refunded,
            TicketValidationResult::Expired,
            TicketValidationResult::Invalid => 'danger',
            null => 'gray',
        };
    }
}
