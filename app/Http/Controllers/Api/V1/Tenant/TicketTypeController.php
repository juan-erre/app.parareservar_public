<?php

namespace App\Http\Controllers\Api\V1\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Tenant\StoreTicketTypeRequest;
use App\Http\Requests\Api\V1\Tenant\UpdateTicketTypeRequest;
use App\Http\Resources\Api\V1\Tenant\TicketTypeResource;
use App\Models\Entity;
use App\Models\TicketType;
use App\Services\TicketTypeService;
use App\Tenancy\TenantContext;
use Illuminate\Http\Request;

class TicketTypeController extends Controller
{
    public function __construct(
        private readonly TicketTypeService $service,
        private readonly TenantContext $tenantContext,
    ) {
    }

    public function index(Entity $entity, Request $request)
    {
        $this->ensureEntityBelongsToTenant($entity);

        $this->authorize('viewAny', TicketType::class);

        $validated = $request->validate([
            'per_page' => [
                'sometimes',
                'integer',
                'min:1',
                'max:100',
            ],
        ]);

        $perPage = (int) ($validated['per_page'] ?? 15);

        $ticketTypes = TicketType::query()
            ->where('entity_id', $entity->id)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->paginate($perPage);

        return TicketTypeResource::collection($ticketTypes);
    }

    public function store(Entity $entity, StoreTicketTypeRequest $request)
    {
        $this->ensureEntityBelongsToTenant($entity);

        $this->authorize('create', TicketType::class);

        $ticketType = $this->service->createForEntity(
            $entity,
            $request->validated(),
        );

        return (new TicketTypeResource($ticketType))
            ->response()
            ->setStatusCode(201);
    }

    public function show(
        Entity $entity,
        TicketType $ticketType,
    ): TicketTypeResource {
        $this->ensureTicketTypeBelongsToEntity($entity, $ticketType);

        $this->authorize('view', $ticketType);

        return new TicketTypeResource($ticketType);
    }

    public function update(
        Entity $entity,
        UpdateTicketTypeRequest $request,
        TicketType $ticketType,
    ): TicketTypeResource {
        $this->ensureTicketTypeBelongsToEntity($entity, $ticketType);

        $this->authorize('update', $ticketType);

        return new TicketTypeResource(
            $this->service->update(
                $ticketType,
                $request->validated(),
            ),
        );
    }

    public function destroy(
        Entity $entity,
        TicketType $ticketType,
    ) {
        $this->ensureTicketTypeBelongsToEntity($entity, $ticketType);

        $this->authorize('delete', $ticketType);

        $this->service->delete($ticketType);

        return response()->noContent();
    }

    private function ensureEntityBelongsToTenant(Entity $entity): void
    {
        abort_unless(
            $this->tenantContext->has()
                && (int) $entity->id === (int) $this->tenantContext->id(),
            403,
        );
    }

    private function ensureTicketTypeBelongsToEntity(
        Entity $entity,
        TicketType $ticketType,
    ): void {
        $this->ensureEntityBelongsToTenant($entity);

        abort_unless(
            (int) $ticketType->entity_id === (int) $entity->id,
            404,
        );
    }
}
