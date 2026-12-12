<?php

namespace App\Services;

use App\Enums\ActivitySessionStatus;
use App\Enums\ActivityStatus;
use App\Enums\ActiveStatus;
use App\Enums\BookingType;
use App\Models\Activity;
use App\Models\ActivitySession;
use App\Models\SessionTicketType;
use App\Models\Ticket;
use App\Models\TicketType;
use App\Models\Venue;
use App\Tenancy\TenantContext;
use Carbon\Carbon;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ActivitySessionService
{
    private const FREE_TICKET_NAME_ES = 'Entrada gratuita';

    private const FREE_TICKET_NAME_EN = 'Free ticket';

    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly SessionCapacityService $capacityService,
    ) {
    }

    /**
     * Crear una sesión para una actividad.
     *
     * Las actividades en borrador pueden tener sesiones inactivas.
     * Las actividades publicadas crean sesiones programadas.
     *
     * Las actividades SingleEvent solo pueden tener una sesión,
     * incluyendo las sesiones eliminadas lógicamente.
     *
     * Cada sesión recibe automáticamente su tipo de entrada gratuito,
     * cuya capacidad coincide con el aforo global de la sesión.
     */
    public function create(
        Activity $activity,
        array $data,
    ): ActivitySession {
        return DB::transaction(function () use ($activity, $data) {
            $activity = Activity::query()
                ->whereKey($activity->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->ensureActivityBelongsToTenant($activity);
            $this->ensureActivityAllowsSessionCreation($activity);
            $this->ensureSingleEventHasNoSession($activity);

            $attributes = Arr::only($data, [
                'venue_id',
                'starts_at',
                'ends_at',
                'capacity',
                'sales_start_at',
                'sales_end_at',
                'status',
            ]);

            $requestedStatus = $this->normalizeStatus(
                $attributes['status'] ?? null,
            );

            unset($attributes['status']);

            $venue = $this->validateVenue(
                $activity,
                $attributes['venue_id'] ?? null,
            );

            $this->validateDateRange(
                $attributes['starts_at'] ?? null,
                $attributes['ends_at'] ?? null,
            );

            $this->validateSalesWindow(
                $attributes['sales_start_at'] ?? null,
                $attributes['sales_end_at'] ?? null,
                $attributes['starts_at'],
            );

            // Si el recinto tiene aforo configurado, prevalece siempre
            // sobre cualquier valor recibido desde el formulario.
            $capacity = $venue?->capacity !== null
                ? (int) $venue->capacity
                : $this->normalizeCapacity(
                    $attributes['capacity'] ?? null,
                );

            $this->capacityService->validateCapacityValue($capacity);

            $attributes['capacity'] = $capacity;

            $status = $requestedStatus ?? match ($activity->status) {
                ActivityStatus::Draft => ActivitySessionStatus::Inactive,
                ActivityStatus::Published => ActivitySessionStatus::Scheduled,
                default => throw ValidationException::withMessages([
                    'activity' => [
                        'No se pueden crear sesiones para esta actividad.',
                    ],
                ]),
            };

            $session = $activity->sessions()->create([
                ...$attributes,
                'status' => $status,
            ]);

            $this->createDefaultSessionTicketType(
                $activity,
                $session,
                $capacity,
            );

            return $session->load('venue', 'activity');
        });
    }

    /**
     * Crea el tipo de entrada gratuito asociado a una sesión.
     *
     * La entrada gratuita pertenece a la entidad de la actividad.
     * Todos los importes son cero y su capacidad coincide con
     * el aforo global de la sesión.
     */
    private function createDefaultSessionTicketType(
        Activity $activity,
        ActivitySession $session,
        ?int $capacity,
    ): SessionTicketType {
        $ticketType = TicketType::query()
            ->where('entity_id', $activity->entity_id)
            ->where('name_es', self::FREE_TICKET_NAME_ES)
            ->where('name_en', self::FREE_TICKET_NAME_EN)
            ->where('status', ActiveStatus::Active->value)
            ->first();

        if ($ticketType === null) {
            throw ValidationException::withMessages([
                'ticket_type' => [
                    'La entidad no tiene configurada su entrada gratuita. Contacta con el administrador de plataforma.',
                ],
            ]);
        }

        return $session->sessionTicketTypes()->create([
            'ticket_type_id' => $ticketType->id,
            'price' => 0,
            'tax_rate' => 0,
            'capacity' => $capacity,
            'min_quantity' => 1,
            'max_quantity' => null,
            'sales_start_at' => null,
            'sales_end_at' => null,
            'status' => ActiveStatus::Active->value,
        ]);
    }

    /**
     * Actualiza la capacidad del tipo de entrada gratuito
     * para que coincida con el aforo global de la sesión.
     */
    private function syncDefaultSessionTicketTypeCapacity(
        Activity $activity,
        ActivitySession $session,
        ?int $capacity,
    ): void {
        SessionTicketType::query()
            ->where('activity_session_id', $session->id)
            ->whereHas('ticketType', function ($query) use ($activity) {
                $query
                    ->where('entity_id', $activity->entity_id)
                    ->where('name_es', self::FREE_TICKET_NAME_ES)
                    ->where('name_en', self::FREE_TICKET_NAME_EN)
                    ->where('status', ActiveStatus::Active->value);
            })
            ->update([
                'capacity' => $capacity,
            ]);
    }

    /**
     * Actualizar una sesión.
     *
     * Solo se pueden modificar sesiones de actividades publicadas.
     */
    public function update(
        ActivitySession $activitySession,
        array $data,
    ): ActivitySession {
        return DB::transaction(function () use ($activitySession, $data) {
            $session = ActivitySession::query()
                ->whereKey($activitySession->id)
                ->lockForUpdate()
                ->firstOrFail();

            $activity = Activity::query()
                ->whereKey($session->activity_id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->ensureActivityBelongsToTenant($activity);
            $this->ensureActivityAllowsSessionEditing($activity);

            $attributes = Arr::only($data, [
                'venue_id',
                'starts_at',
                'ends_at',
                'capacity',
                'sales_start_at',
                'sales_end_at',
                'status',
            ]);

            if (array_key_exists('status', $attributes)) {
                $status = $this->normalizeStatus($attributes['status']);

                if ($status === null) {
                    throw ValidationException::withMessages([
                        'status' => [
                            'Debes seleccionar un estado para la sesión.',
                        ],
                    ]);
                }

                $attributes['status'] = $status;
            }

            $venueId = array_key_exists('venue_id', $attributes)
                ? $attributes['venue_id']
                : $session->venue_id;

            if (array_key_exists('venue_id', $attributes)) {
                $venue = $this->validateVenue(
                    $activity,
                    $venueId,
                );
            } else {
                // Si no se ha cambiado el recinto, recuperamos el actual.
                // No exigimos que siga activo para conservar su aforo.
                $venue = $venueId
                    ? Venue::query()
                        ->whereKey($venueId)
                        ->where('entity_id', $activity->entity_id)
                        ->first()
                    : null;
            }

            $startsAt = array_key_exists('starts_at', $attributes)
                ? $attributes['starts_at']
                : $session->starts_at;

            $endsAt = array_key_exists('ends_at', $attributes)
                ? $attributes['ends_at']
                : $session->ends_at;

            $this->validateDateRange(
                $startsAt,
                $endsAt,
            );

            $salesStartAt = array_key_exists('sales_start_at', $attributes)
                ? $attributes['sales_start_at']
                : $session->sales_start_at;

            $salesEndAt = array_key_exists('sales_end_at', $attributes)
                ? $attributes['sales_end_at']
                : $session->sales_end_at;

            $this->validateSalesWindow(
                $salesStartAt,
                $salesEndAt,
                $startsAt,
            );

            // Un recinto con aforo configurado determina el aforo
            // de la sesión. En caso contrario, se permite uno propio.
            $capacity = $venue?->capacity !== null
                ? (int) $venue->capacity
                : (
                    array_key_exists('capacity', $attributes)
                        ? $this->normalizeCapacity($attributes['capacity'])
                        : $this->normalizeCapacity($session->capacity)
                );

            $this->capacityService->validateCapacityValue($capacity);

            // Impide reducir el aforo por debajo de las reservas
            // confirmadas o pendientes que todavía no han caducado.
            $this->capacityService->validateGlobalCapacity(
                $session,
                $capacity,
            );

            // La entrada gratuita debe tener la misma capacidad
            // que la sesión antes de comprobar las capacidades
            // individuales de los tipos de entrada.
            $this->syncDefaultSessionTicketTypeCapacity(
                $activity,
                $session,
                $capacity,
            );

            $this->capacityService->validateTicketTypeCapacities(
                $session,
                $capacity,
            );

            // Se asigna siempre el valor efectivo, incluso si el campo
            // estaba deshabilitado y no llegó en los datos del formulario.
            $attributes['capacity'] = $capacity;

            $session->update($attributes);

            return $session->fresh([
                'venue',
                'activity',
            ]);
        });
    }

    /**
     * Eliminar una sesión.
     *
     * Solo se pueden eliminar sesiones de actividades publicadas.
     * No se permite eliminar sesiones que ya tengan reservas o tickets.
     */
    public function delete(ActivitySession $activitySession): void
    {
        DB::transaction(function () use ($activitySession) {
            $session = ActivitySession::query()
                ->whereKey($activitySession->id)
                ->lockForUpdate()
                ->firstOrFail();

            $activity = Activity::query()
                ->whereKey($session->activity_id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->ensureActivityBelongsToTenant($activity);
            $this->ensureActivityAllowsSessionEditing($activity);

            if (
                $session->reservations()->exists()
                || Ticket::query()
                    ->where('activity_session_id', $session->id)
                    ->exists()
            ) {
                throw ValidationException::withMessages([
                    'session' => [
                        'No se puede eliminar una sesión que ya tiene reservas o entradas emitidas.',
                    ],
                ]);
            }

            $session->delete();
        });
    }

    private function normalizeStatus(
        mixed $status,
    ): ?ActivitySessionStatus {
        if ($status instanceof ActivitySessionStatus) {
            return $status;
        }

        if ($status === null || $status === '') {
            return null;
        }

        $normalized = ActivitySessionStatus::tryFrom((string) $status);

        if ($normalized === null) {
            throw ValidationException::withMessages([
                'status' => [
                    'El estado seleccionado no es válido.',
                ],
            ]);
        }

        return $normalized;
    }

    private function ensureActivityAllowsSessionCreation(
        Activity $activity,
    ): void {
        if (! in_array($activity->status, [
            ActivityStatus::Draft,
            ActivityStatus::Published,
        ], true)) {
            throw ValidationException::withMessages([
                'activity' => [
                    'No se pueden crear sesiones para una actividad cancelada o archivada.',
                ],
            ]);
        }
    }

    /**
     * Impide crear una segunda sesión para un evento único.
     *
     * Se incluyen las sesiones eliminadas lógicamente para impedir
     * que se pueda eludir la restricción eliminando la primera.
     */
    private function ensureSingleEventHasNoSession(
        Activity $activity,
    ): void {
        if ($activity->booking_type !== BookingType::SingleEvent) {
            return;
        }

        if ($activity->sessions()->withTrashed()->exists()) {
            throw ValidationException::withMessages([
                'activity' => [
                    'Una actividad de evento único solo puede tener una sesión.',
                ],
            ]);
        }
    }

    private function ensureActivityAllowsSessionEditing(
        Activity $activity,
    ): void {
        if ($activity->status !== ActivityStatus::Published) {
            throw ValidationException::withMessages([
                'activity' => [
                    'Solo se pueden modificar sesiones de actividades publicadas.',
                ],
            ]);
        }
    }

    private function validateDateRange(
        mixed $startsAt,
        mixed $endsAt,
    ): void {
        if ($startsAt === null || $endsAt === null) {
            throw ValidationException::withMessages([
                'ends_at' => [
                    'La fecha de inicio y la fecha de fin son obligatorias.',
                ],
            ]);
        }

        $sessionStartsAt = Carbon::parse($startsAt);
        $sessionEndsAt = Carbon::parse($endsAt);

        if (! $sessionEndsAt->greaterThan($sessionStartsAt)) {
            throw ValidationException::withMessages([
                'ends_at' => [
                    'La fecha de fin debe ser posterior a la fecha de inicio.',
                ],
            ]);
        }
    }

    private function ensureActivityBelongsToTenant(
        Activity $activity,
    ): void {
        if (
            (string) $activity->entity_id
            !== (string) $this->tenantContext->id()
        ) {
            abort(404);
        }
    }

    /**
     * Valida el recinto y lo devuelve para poder consultar su aforo.
     */
    private function validateVenue(
        Activity $activity,
        mixed $venueId,
    ): ?Venue {
        if ($venueId === null || $venueId === '') {
            return null;
        }

        $venue = Venue::query()
            ->whereKey($venueId)
            ->where('entity_id', $activity->entity_id)
            ->where('status', ActiveStatus::Active->value)
            ->first();

        if (! $venue) {
            throw ValidationException::withMessages([
                'venue_id' => [
                    'El recinto seleccionado no existe, no está activo o no pertenece a esta entidad.',
                ],
            ]);
        }

        return $venue;
    }

    private function validateSalesWindow(
        mixed $salesStartAt,
        mixed $salesEndAt,
        mixed $sessionStartsAt,
    ): void {
        if ($salesStartAt === null && $salesEndAt === null) {
            return;
        }

        $sessionStart = Carbon::parse($sessionStartsAt);

        if ($salesStartAt !== null) {
            $salesStart = Carbon::parse($salesStartAt);

            if ($salesStart->greaterThan($sessionStart)) {
                throw ValidationException::withMessages([
                    'sales_start_at' => [
                        'El inicio de venta no puede ser posterior al inicio de la sesión.',
                    ],
                ]);
            }
        }

        if ($salesEndAt !== null) {
            $salesEnd = Carbon::parse($salesEndAt);

            if ($salesEnd->greaterThan($sessionStart)) {
                throw ValidationException::withMessages([
                    'sales_end_at' => [
                        'El fin de venta no puede ser posterior al inicio de la sesión.',
                    ],
                ]);
            }
        }

        if ($salesStartAt !== null && $salesEndAt !== null) {
            if (
                ! Carbon::parse($salesEndAt)
                    ->greaterThan(Carbon::parse($salesStartAt))
            ) {
                throw ValidationException::withMessages([
                    'sales_end_at' => [
                        'El fin de venta debe ser posterior al inicio de venta.',
                    ],
                ]);
            }
        }
    }

    /**
     * Normaliza el aforo y rechaza valores que no sean enteros positivos.
     */
    private function normalizeCapacity(mixed $capacity): ?int
    {
        if ($capacity === null || $capacity === '') {
            return null;
        }

        $normalized = filter_var($capacity, FILTER_VALIDATE_INT);

        if ($normalized === false || $normalized < 1) {
            throw ValidationException::withMessages([
                'capacity' => [
                    'El aforo debe ser un número entero mayor que cero.',
                ],
            ]);
        }

        return $normalized;
    }
}
