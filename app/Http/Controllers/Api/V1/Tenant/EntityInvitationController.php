<?php

namespace App\Http\Controllers\Api\V1\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Shared\StoreEntityInvitationRequest;
use App\Models\Entity;
use App\Services\EntityInvitationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EntityInvitationController extends Controller
{
    public function __construct(
        private readonly EntityInvitationService $service,
    ) {
    }

    public function store(
        Entity $entity,
        StoreEntityInvitationRequest $request,
    ): JsonResponse {
        $invitation = $this->service->createForTenant(
            $entity,
            $request->validated('email'),
            \App\Enums\RoleName::from($request->validated('role')),
            $request->user(),
        );

        return response()->json([
            'message' => 'Invitación creada correctamente.',
            'data' => [
                'id' => $invitation->id,
                'entity_id' => $invitation->entity_id,
                'email' => $invitation->email,
                'role' => $invitation->role->value,
                'expires_at' => $invitation->expires_at->toISOString(),
            ],
        ], 201);
    }

    public function destroy(
        Entity $entity,
        int $invitation,
        Request $request,
    ): JsonResponse {
        $this->service->revokeForTenant(
            $entity,
            $invitation,
            $request->user(),
        );

        return response()->json([
            'message' => 'Invitación revocada correctamente.',
        ]);
    }
}