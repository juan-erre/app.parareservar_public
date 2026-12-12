<?php

namespace App\Http\Controllers\Api\V1\Shared;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Shared\StoreLegalDocumentRequest;
use App\Http\Requests\Api\V1\Shared\UpdateLegalDocumentRequest;
use App\Http\Resources\Api\V1\Shared\LegalDocumentResource;
use App\Models\Entity;
use App\Models\LegalDocument;
use App\Services\LegalDocumentService;
use Illuminate\Http\Request;

class LegalDocumentController extends Controller
{
    public function __construct(
        private readonly LegalDocumentService $legalDocumentService,
    ) {
    }

    public function index(
        Request $request,
        Entity $entity,
    ) {
        $this->authorize('viewAny', LegalDocument::class);

        $perPage = min(
            max($request->integer('per_page', 20), 1),
            100,
        );

        $documents = LegalDocument::query()
            ->where('entity_id', $entity->id)
            ->orderByDesc('id')
            ->paginate($perPage);

        return LegalDocumentResource::collection($documents);
    }

    public function store(
        StoreLegalDocumentRequest $request,
        Entity $entity,
    ) {
        $this->authorize('create', LegalDocument::class);

        $document = $this->legalDocumentService->create(
            $entity,
            $request->validated(),
        );

        return (new LegalDocumentResource($document))
            ->response()
            ->setStatusCode(201);
    }

    public function show(
        Entity $entity,
        LegalDocument $legalDocument,
    ) {
        $this->ensureBelongsToEntity($entity, $legalDocument);

        $this->authorize('view', $legalDocument);

        return new LegalDocumentResource($legalDocument);
    }

    public function update(
        Entity $entity,
        UpdateLegalDocumentRequest $request,
        LegalDocument $legalDocument,
    ) {
        $this->ensureBelongsToEntity($entity, $legalDocument);

        $this->authorize('update', $legalDocument);

        $document = $this->legalDocumentService->update(
            $legalDocument,
            $request->validated(),
        );

        return new LegalDocumentResource($document);
    }

    public function destroy(
        Entity $entity,
        LegalDocument $legalDocument,
    ) {
        $this->ensureBelongsToEntity($entity, $legalDocument);

        $this->authorize('delete', $legalDocument);

        $document = $this->legalDocumentService->archive(
            $legalDocument,
        );

        return new LegalDocumentResource($document);
    }

    private function ensureBelongsToEntity(
        Entity $entity,
        LegalDocument $legalDocument,
    ): void {
        if ($legalDocument->entity_id !== $entity->id) {
            abort(404);
        }
    }
}
