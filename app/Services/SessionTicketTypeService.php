<?php

namespace App\Services;

use App\Enums\ActiveStatus;
use App\Enums\ActivitySessionStatus;
use App\Enums\ActivityStatus;
use App\Models\Activity;
use App\Models\ActivitySession;
use App\Models\SessionTicketType;
use App\Models\TicketType;
use App\Tenancy\TenantContext;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SessionTicketTypeService
{
    private const CREATE_ALLOWED_FIELDS = [
        'ticket_type_id',
        'price',
        'tax_rate',
        'capacity',
        'min_quantity',
        'max_quantity',
        'sales_start_at',
        'sales_end_at',
    ];

    private const UPDATE_ALLOWED_FIELDS = [
        'price',
        'tax_rate',
        'capacity',
        'min_quantity',
        'max_quantity',
        'sales_start_at',
        'sales_end_at',
        'status',
    ];

    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly SessionCapacityService $capacityService,
    ) {
    }

    public function create(
        Activity $activity,
        ActivitySession $session,
        array $data,
    ): SessionTicketType {
        return DB::transaction(function () use ($activity, $session, $data) {
            $this->validateAllowedFields(
                $data,
                self::CREATE_ALLOWED_FIELDS,
            );

            // Mantener siempre el mismo orden de bloqueos:
            // primero sesión y después actividad.
            $lockedSession = ActivitySession::query()
                ->whereKey($session->id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedActivity = Activity::query()
                ->whereKey($activity->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->ensureSessionBelongsToActivity(
                $lockedActivity,
                $lockedSession,
            );

            $this->ensureSessionAllowsCreation(
                $lockedActivity,
                $lockedSession,
            );

            $ticketTypeId = $this->normalizePositiveInteger(
                $data['ticket_type_id'] ?? null,
                'ticket_type_id',
            );

            $this->ensureTicketTypeBelongsToActivity(
                $lockedActivity,
                $ticketTypeId,
            );

            $minQuantity = $this->normalizePositiveInteger(
                $data['min_quantity'] ?? null,
                'min_quantity',
            );

            $maxQuantity = $this->normalizeNullableInteger(
                $data['max_quantity'] ?? null,
                'max_quantity',
            );

            $this->validateQuantities($minQuantity, $maxQuantity);

            $price = $this->normalizeDecimal(
                $data['price'] ?? null,
                'price',
                0,
                99999999.99,
            );

            $taxRate = $this->normalizeDecimal(
                $data['tax_rate'] ?? 0,
                'tax_rate',
                0,
                100,
            );

            $salesStartAt = $this->normalizeNullableDate(
                $data['sales_start_at'] ?? null,
            );

            $salesEndAt = $this->normalizeNullableDate(
                $data['sales_end_at'] ?? null,
            );

            $this->validateSalesWindow($salesStartAt, $salesEndAt);

            $duplicate = SessionTicketType::query()
                ->where('activity_session_id', $lockedSession->id)
                ->where('ticket_type_id', $ticketTypeId)
                ->exists();

            if ($duplicate) {
                throw ValidationException::withMessages([
                    'ticket_type_id' => [
                        'Este tipo de entrada ya está configurado para esta sesión.',
                    ],
                ]);
            }

            $capacity = $this->normalizeNullableInteger(
                $data['capacity'] ?? null,
                'capacity',
            );

            $this->capacityService->validateNewTicketTypeCapacity(
                $lockedSession,
                $lockedSession->capacity,
                $capacity,
            );

            $status = $lockedSession->status === ActivitySessionStatus::Inactive
                ? ActiveStatus::Inactive
                : ActiveStatus::Active;

            $attributes = [
                'price' => $price,
                'tax_rate' => $taxRate,
                'capacity' => $capacity,
                'min_quantity' => $minQuantity,
                'max_quantity' => $maxQuantity,
                'sales_start_at' => $salesStartAt,
                'sales_end_at' => $salesEndAt,
                'status' => $status,
            ];

            // Buscar también asociaciones eliminadas lógicamente.
            $existing = SessionTicketType::withTrashed()
                ->where('activity_session_id', $lockedSession->id)
                ->where('ticket_type_id', $ticketTypeId)
                ->lockForUpdate()
                ->first();

            if ($existing !== null) {
                if (! $existing->trashed()) {
                    throw ValidationException::withMessages([
                        'ticket_type_id' => [
                            'Este tipo de entrada ya está configurado para esta sesión.',
                        ],
                    ]);
                }

                // Comprobar que la capacidad restaurada respeta
                // las unidades comprometidas históricamente.
                $this->capacityService->validateTicketTypeCapacity(
                    $existing->id,
                    $capacity,
                );

                $this->capacityService->validateNewTicketTypeCapacity(
                    $lockedSession,
                    $lockedSession->capacity,
                    $capacity,
                    $existing->id,
                );

                $existing->fill($attributes);
                $existing->restore();

                return $existing->fresh('ticketType');
            }

            $sessionTicketType = $lockedSession->sessionTicketTypes()->create([
                'ticket_type_id' => $ticketTypeId,
                ...$attributes,
            ]);

            return $sessionTicketType->load('ticketType');

        });
    }

    public function update(
        SessionTicketType $sessionTicketType,
        array $data,
    ): SessionTicketType {
        return DB::transaction(function () use ($sessionTicketType, $data) {
            $this->validateAllowedFields(
                $data,
                self::UPDATE_ALLOWED_FIELDS,
            );

            $initial = SessionTicketType::query()
                ->whereKey($sessionTicketType->id)
                ->firstOrFail();

            $session = ActivitySession::query()
                ->whereKey($initial->activity_session_id)
                ->lockForUpdate()
                ->firstOrFail();

            $activity = Activity::query()
                ->whereKey($session->activity_id)
                ->lockForUpdate()
                ->firstOrFail();

            $ticketType = SessionTicketType::query()
                ->whereKey($initial->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->ensureSessionBelongsToActivity($activity, $session);
            $this->ensureSessionTicketTypeBelongsToTenant($ticketType, $session);
            $this->ensureSessionAllowsUpdate($activity, $session);

            $isOpen = $session->status === ActivitySessionStatus::Open;

            if ($isOpen) {
                $this->ensureOpenSessionChangesAreOperational($data);
            }

            if (array_key_exists('price', $data)) {
                $data['price'] = $this->normalizeDecimal(
                    $data['price'],
                    'price',
                    0,
                    99999999.99,
                );
            }

            if (array_key_exists('tax_rate', $data)) {
                $data['tax_rate'] = $this->normalizeDecimal(
                    $data['tax_rate'],
                    'tax_rate',
                    0,
                    100,
                );
            }

            $minQuantity = array_key_exists('min_quantity', $data)
                ? $this->normalizePositiveInteger(
                    $data['min_quantity'],
                    'min_quantity',
                )
                : (int) $ticketType->min_quantity;

            $maxQuantity = array_key_exists('max_quantity', $data)
                ? $this->normalizeNullableInteger(
                    $data['max_quantity'],
                    'max_quantity',
                )
                : $ticketType->max_quantity;

            $this->validateQuantities($minQuantity, $maxQuantity);

            if (array_key_exists('min_quantity', $data)) {
                $data['min_quantity'] = $minQuantity;
            }

            if (array_key_exists('max_quantity', $data)) {
                $data['max_quantity'] = $maxQuantity;
            }

            $salesStartAt = array_key_exists('sales_start_at', $data)
                ? $this->normalizeNullableDate($data['sales_start_at'])
                : $ticketType->sales_start_at;

            $salesEndAt = array_key_exists('sales_end_at', $data)
                ? $this->normalizeNullableDate($data['sales_end_at'])
                : $ticketType->sales_end_at;

            $this->validateSalesWindow($salesStartAt, $salesEndAt);

            if (array_key_exists('sales_start_at', $data)) {
                $data['sales_start_at'] = $salesStartAt;
            }

            if (array_key_exists('sales_end_at', $data)) {
                $data['sales_end_at'] = $salesEndAt;
            }

            $status = array_key_exists('status', $data)
                ? $this->normalizeStatus($data['status'])
                : $ticketType->status;

            $isActive = $status === ActiveStatus::Active;

            $committed = $this->capacityService
                ->getCommittedQuantityForTicketType($ticketType->id);

            if (! $isActive && $committed > 0) {
                throw ValidationException::withMessages([
                    'status' => [
                        "No se puede desactivar este tipo de entrada porque tiene {$committed} unidades comprometidas.",
                    ],
                ]);
            }

            if (
                $isActive
                && $session->status === ActivitySessionStatus::Inactive
            ) {
                throw ValidationException::withMessages([
                    'status' => [
                        'No se pueden activar tipos de entrada mientras la sesión esté inactiva.',
                    ],
                ]);
            }

            // Una vez abierta la sesión no se permite reactivar
            // un tipo que previamente se había desactivado.
            if (
                $isOpen
                && $ticketType->status === ActiveStatus::Inactive
                && $isActive
            ) {
                throw ValidationException::withMessages([
                    'status' => [
                        'No se puede activar un tipo de entrada cuando la sesión ya tiene la venta abierta.',
                    ],
                ]);
            }

            if ($isActive) {
                $capacity = array_key_exists('capacity', $data)
                    ? $this->normalizeNullableInteger(
                        $data['capacity'],
                        'capacity',
                    )
                    : $ticketType->capacity;

                $this->capacityService->validateTicketTypeCapacity(
                    $ticketType->id,
                    $capacity,
                );

                $this->capacityService->validateNewTicketTypeCapacity(
                    $session,
                    $session->capacity,
                    $capacity,
                    $ticketType->id,
                );

                if (array_key_exists('capacity', $data)) {
                    $data['capacity'] = $capacity;
                }
            }

            if (array_key_exists('status', $data)) {
                $data['status'] = $status;
            }

            $ticketType->update($data);

            return $ticketType->fresh('ticketType');
        });
    }

    public function delete(SessionTicketType $sessionTicketType): void
    {
        DB::transaction(function () use ($sessionTicketType) {
            $initial = SessionTicketType::query()
                ->whereKey($sessionTicketType->id)
                ->firstOrFail();

            $session = ActivitySession::query()
                ->whereKey($initial->activity_session_id)
                ->lockForUpdate()
                ->firstOrFail();

            $activity = Activity::query()
                ->whereKey($session->activity_id)
                ->lockForUpdate()
                ->firstOrFail();

            $ticketType = SessionTicketType::query()
                ->whereKey($initial->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->ensureSessionBelongsToActivity($activity, $session);
            $this->ensureSessionTicketTypeBelongsToTenant($ticketType, $session);
            $this->ensureSessionAllowsDeletion($activity, $session);

            $committed = $this->capacityService
                ->getCommittedQuantityForTicketType($ticketType->id);

            if ($committed > 0) {
                throw ValidationException::withMessages([
                    'session_ticket_type' => [
                        "No se puede eliminar este tipo de entrada porque tiene {$committed} unidades comprometidas.",
                    ],
                ]);
            }

            $ticketType->delete();
        });
    }

    private function validateAllowedFields(
        array $data,
        array $allowedFields,
    ): void {
        $forbiddenFields = array_diff(
            array_keys($data),
            $allowedFields,
        );

        if ($forbiddenFields !== []) {
            throw ValidationException::withMessages([
                'session_ticket_type' => [
                    'Se han enviado campos no permitidos: '
                    . implode(', ', $forbiddenFields),
                ],
            ]);
        }
    }

    private function ensureSessionBelongsToActivity(
        Activity $activity,
        ActivitySession $session,
    ): void {
        if (
            ! $this->tenantContext->has()
            || (string) $activity->entity_id !== (string) $this->tenantContext->id()
            || (string) $session->activity_id !== (string) $activity->id
        ) {
            abort(404);
        }
    }

    private function ensureSessionTicketTypeBelongsToTenant(
        SessionTicketType $ticketType,
        ActivitySession $session,
    ): void {
        if (
            (string) $ticketType->activity_session_id !== (string) $session->id
        ) {
            abort(404);
        }
    }

    private function ensureTicketTypeBelongsToActivity(
        Activity $activity,
        int $ticketTypeId,
    ): void {
        $exists = TicketType::query()
            ->whereKey($ticketTypeId)
            ->where('entity_id', $activity->entity_id)
            ->where('status', ActiveStatus::Active->value)
            ->exists();

        if (! $exists) {
            abort(404);
        }
    }

    private function ensureSessionAllowsCreation(
        Activity $activity,
        ActivitySession $session,
    ): void {
        if ($activity->status === ActivityStatus::Draft) {
            if ($session->status !== ActivitySessionStatus::Inactive) {
                throw ValidationException::withMessages([
                    'activity_session' => [
                        'Las sesiones de una actividad en borrador deben estar inactivas.',
                    ],
                ]);
            }

            return;
        }

        if ($activity->status !== ActivityStatus::Published) {
            throw ValidationException::withMessages([
                'activity' => [
                    'No se pueden configurar tipos de entrada para una actividad cancelada o archivada.',
                ],
            ]);
        }

        if ($session->status !== ActivitySessionStatus::Scheduled) {
            throw ValidationException::withMessages([
                'activity_session' => [
                    'Solo se pueden crear tipos de entrada en sesiones programadas.',
                ],
            ]);
        }
    }

    private function ensureSessionAllowsUpdate(
        Activity $activity,
        ActivitySession $session,
    ): void {
        if ($activity->status === ActivityStatus::Draft) {
            if ($session->status !== ActivitySessionStatus::Inactive) {
                throw ValidationException::withMessages([
                    'activity_session' => [
                        'La sesión no está disponible para modificaciones.',
                    ],
                ]);
            }

            return;
        }

        if ($activity->status !== ActivityStatus::Published) {
            throw ValidationException::withMessages([
                'activity' => [
                    'No se pueden modificar tipos de entrada de una actividad cancelada o archivada.',
                ],
            ]);
        }

        if (! in_array($session->status, [
            ActivitySessionStatus::Scheduled,
            ActivitySessionStatus::Open,
        ], true)) {
            throw ValidationException::withMessages([
                'activity_session' => [
                    'La sesión no está disponible para modificaciones.',
                ],
            ]);
        }
    }

    private function ensureSessionAllowsDeletion(
        Activity $activity,
        ActivitySession $session,
    ): void {
        if (
            $activity->status === ActivityStatus::Draft
            && $session->status === ActivitySessionStatus::Inactive
        ) {
            return;
        }

        if (
            $activity->status === ActivityStatus::Published
            && in_array($session->status, [
                ActivitySessionStatus::Scheduled,
                ActivitySessionStatus::Open,
            ], true)
        ) {
            return;
        }

        throw ValidationException::withMessages([
            'activity_session' => [
                'No se pueden eliminar tipos de entrada de esta sesión.',
            ],
        ]);
    }

    private function ensureOpenSessionChangesAreOperational(array $data): void
    {
        $allowedFields = [
            'sales_start_at',
            'sales_end_at',
            'status',
        ];

        $forbiddenFields = array_diff(
            array_keys($data),
            $allowedFields,
        );

        if ($forbiddenFields !== []) {
            throw ValidationException::withMessages([
                'session_ticket_type' => [
                    'Con la venta abierta solo se pueden modificar las fechas de venta o el estado del tipo de entrada.',
                ],
            ]);
        }
    }

    private function validateQuantities(
        int $minQuantity,
        ?int $maxQuantity,
    ): void {
        if (
            $maxQuantity !== null
            && $maxQuantity < $minQuantity
        ) {
            throw ValidationException::withMessages([
                'max_quantity' => [
                    'La cantidad máxima debe ser mayor o igual que la cantidad mínima.',
                ],
            ]);
        }
    }

    private function validateSalesWindow(
        mixed $salesStartAt,
        mixed $salesEndAt,
    ): void {
        if ($salesStartAt === null || $salesEndAt === null) {
            return;
        }

        if (
            Carbon::parse($salesEndAt)
                ->lessThanOrEqualTo(Carbon::parse($salesStartAt))
        ) {
            throw ValidationException::withMessages([
                'sales_end_at' => [
                    'El fin de venta debe ser posterior al inicio de venta.',
                ],
            ]);
        }
    }

    private function normalizeNullableDate(mixed $value): mixed
    {
        if ($value === null || $value === '') {
            return null;
        }

        return Carbon::parse($value);
    }

    private function normalizeStatus(mixed $value): ActiveStatus
    {
        if ($value instanceof ActiveStatus) {
            return $value;
        }

        if (! is_string($value)) {
            throw ValidationException::withMessages([
                'status' => [
                    'El estado seleccionado no es válido.',
                ],
            ]);
        }

        $status = ActiveStatus::tryFrom($value);

        if ($status === null) {
            throw ValidationException::withMessages([
                'status' => [
                    'El estado seleccionado no es válido.',
                ],
            ]);
        }

        return $status;
    }

    private function normalizeDecimal(
        mixed $value,
        string $field,
        float $minimum,
        ?float $maximum,
    ): string {
        if (
            ! is_numeric($value)
            || ! is_finite((float) $value)
            || (float) $value < $minimum
            || ($maximum !== null && (float) $value > $maximum)
        ) {
            throw ValidationException::withMessages([
                $field => [
                    $maximum === null
                        ? 'El valor debe ser un número mayor o igual que cero.'
                        : "El valor debe estar entre {$minimum} y {$maximum}.",
                ],
            ]);
        }

        $normalized = (string) $value;

        if (! preg_match('/^\d+(\.\d{1,2})?$/', $normalized)) {
            throw ValidationException::withMessages([
                $field => [
                    'El valor debe tener como máximo dos decimales.',
                ],
            ]);
        }

        return $normalized;
    }

    private function normalizePositiveInteger(
        mixed $value,
        string $field,
    ): int {
        $normalized = filter_var($value, FILTER_VALIDATE_INT);

        if ($normalized === false || $normalized < 1) {
            throw ValidationException::withMessages([
                $field => [
                    'El valor debe ser un número entero mayor que cero.',
                ],
            ]);
        }

        return $normalized;
    }

    private function normalizeNullableInteger(
        mixed $value,
        string $field,
    ): ?int {
        if ($value === null || $value === '') {
            return null;
        }

        return $this->normalizePositiveInteger($value, $field);
    }
}
