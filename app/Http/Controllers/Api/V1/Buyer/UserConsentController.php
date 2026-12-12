<?php

namespace App\Http\Controllers\Api\V1\Buyer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Buyer\StoreUserConsentRequest;
use App\Http\Resources\Api\V1\Buyer\UserConsentResource;
use App\Models\UserConsent;
use App\Services\UserConsentService;
use Illuminate\Http\Request;

class UserConsentController extends Controller
{
    public function __construct(
        private readonly UserConsentService $userConsentService,
    ) {
    }

    public function index(Request $request)
    {
        $this->authorize(
            'viewAny',
            UserConsent::class,
        );

        $perPage = min(
            max($request->integer('per_page', 20), 1),
            100,
        );

        $consents = UserConsent::query()
            ->where('user_id', $request->user()->id)
            ->orderByDesc('id')
            ->paginate($perPage);

        return UserConsentResource::collection(
            $consents,
        );
    }

    public function store(
        StoreUserConsentRequest $request,
    ) {
        $this->authorize(
            'create',
            UserConsent::class,
        );

        $consent = $this->userConsentService->create(
            $request->user(),
            $request->validated(),
            $request,
        );

        return (new UserConsentResource($consent))
            ->response()
            ->setStatusCode(201);
    }

    public function show(
        UserConsent $userConsent,
    ) {
        $this->authorize(
            'view',
            $userConsent,
        );

        return new UserConsentResource(
            $userConsent,
        );
    }

    public function revoke(
        UserConsent $userConsent,
    ) {
        $this->authorize(
            'revoke',
            $userConsent,
        );

        $consent = $this->userConsentService->revoke(
            $userConsent,
        );

        return new UserConsentResource($consent);
    }
}