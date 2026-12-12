<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Shared\AcceptEntityInvitationRequest;
use App\Models\EntityInvitation;
use App\Services\EntityInvitationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Http\Requests\Api\V1\Shared\ShowEntityInvitationRequest;

class EntityInvitationAcceptanceController extends Controller
{
    public function __construct(
        private readonly EntityInvitationService $service,
    ) {
    }

    public function show(
        ShowEntityInvitationRequest $request,
    ): JsonResponse {
        $invitation = $this->service->findPendingByToken(
            $request->validated('token'),
        );

        return response()
            ->json([
                'data' => [
                    'entity' => [
                        'id' => $invitation->entity->id,
                        'name' => $invitation->entity->name,
                    ],
                    'role' => $invitation->role->value,
                    'expires_at' => $invitation->expires_at->toISOString(),
                ],
            ])
            ->header('Cache-Control', 'no-store, private')
            ->header('Referrer-Policy', 'no-referrer');
    }

    public function accept(
        AcceptEntityInvitationRequest $request,
    ): JsonResponse {
        $membership = $this->service->accept(
            $request->validated('token'),
            $request->user(),
        );

        return response()->json([
            'message' => 'Has aceptado la invitación correctamente.',
            'data' => [
                'entity_id' => $membership->entity_id,
                'user_id' => $membership->user_id,
                'status' => $membership->status->value,
            ],
        ], 201);
    }
}