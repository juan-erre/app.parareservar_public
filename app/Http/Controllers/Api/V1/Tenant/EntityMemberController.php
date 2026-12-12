<?php

namespace App\Http\Controllers\Api\V1\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Tenant\UpdateEntityMemberRequest;
use App\Http\Resources\Api\V1\Tenant\EntityMemberResource;
use App\Models\Entity;
use App\Models\EntityUser;
use App\Models\User;
use App\Services\EntityMemberService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class EntityMemberController extends Controller
{
    public function __construct(
        private readonly EntityMemberService $service,
    ) {
    }

    public function index(
        Entity $entity,
        Request $request,
    ): AnonymousResourceCollection {
        $this->authorize('viewAny', [EntityUser::class, $entity]);

        $validated = $request->validate([
            'status' => [
                'sometimes',
                'nullable',
                Rule::in([
                    'active',
                    'inactive',
                ]),
            ],
        ]);

        return EntityMemberResource::collection(
            $this->service->paginate(
                $entity,
                $validated['status'] ?? null,
            ),
        );
    }

    public function show(
        Entity $entity,
        User $user,
    ): EntityMemberResource {
        $membership = $this->service->findMembership(
            $entity,
            $user,
        );

        $this->authorize('view', [$membership, $entity]);

        return new EntityMemberResource($membership);
    }

    public function update(
        Entity $entity,
        User $user,
        UpdateEntityMemberRequest $request,
    ): EntityMemberResource {
        $membership = $this->service->findMembership(
            $entity,
            $user,
        );

        $this->authorize('update', [$membership, $entity]);

        $membership = $this->service->update(
            $membership,
            $request->validated(),
            $request->user(),
        );

        return new EntityMemberResource($membership);
    }

    public function destroy(
        Entity $entity,
        User $user,
        Request $request,
    ): Response {
        $membership = $this->service->findMembership(
            $entity,
            $user,
        );

        $this->authorize('delete', [$membership, $entity]);

        $this->service->remove(
            $membership,
            $request->user(),
        );

        return response()->noContent();
    }
}