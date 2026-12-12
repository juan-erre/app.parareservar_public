<?php

namespace App\Services;

use App\Enums\LegalDocumentStatus;
use App\Models\Entity;
use App\Models\LegalDocument;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

// Es un servicio especializado en cumplimiento normativo y gestión documental. Su inteligencia principal radica en prevenir la coexistencia de múltiples versiones vigentes de un mismo contrato o política legal para una misma organización o plataforma, garantizando claridad jurídica mediante el control de estados (Borrador, Publicado, Archivado).
class LegalDocumentService
{
    public function create(?Entity $entity, array $data): LegalDocument
    {
        return DB::transaction(function () use ($entity, $data): LegalDocument {
            $data['status'] ??= LegalDocumentStatus::Draft;

            $data = $this->generateFields($data);

            $this->ensureUniquePublishedType(
                type: $data['type'] ?? null,
                status: $data['status'],
                entityId: $entity?->id,
            );

            $document = LegalDocument::query()->create([
                ...$data,
                'entity_id' => $entity?->id,
            ]);

            return $document->refresh();
        });
    }

    public function update(
        LegalDocument $legalDocument,
        array $data,
    ): LegalDocument {
        return DB::transaction(function () use ($legalDocument, $data): LegalDocument {
            $status = $data['status'] ?? $legalDocument->status;

            $data = $this->generateFields($data, $legalDocument);

            $this->ensureUniquePublishedType(
                type: $data['type'] ?? $legalDocument->type,
                status: $data['status'] ?? $legalDocument->status,
                entityId: $legalDocument->entity_id,
                exceptId: $legalDocument->id,
            );

            $legalDocument->update($data);

            return $legalDocument->refresh();
        });
    }

    public function archive(LegalDocument $legalDocument): LegalDocument
    {
        return DB::transaction(function () use ($legalDocument): LegalDocument {
            $legalDocument->refresh();

            $legalDocument->update([
                'status' => LegalDocumentStatus::Archived,
            ]);

            return $legalDocument->refresh();
        });
    }

    private function generateFields(
        array $data,
        ?LegalDocument $document = null,
    ): array {
        $titleEs = $data['title_es'] ?? $document?->title_es;

        if (
            ! array_key_exists('title_en', $data)
            && $titleEs !== null
            && ($document === null || $document->title_en === null)
        ) {
            $data['title_en'] = $titleEs;
        }

        $status = $data['status'] ?? $document?->status;

        if (
            $status !== null
            && $this->statusValue($status) === LegalDocumentStatus::Published->value
        ) {
            $data['published_at'] ??= $document?->published_at ?? now();
        }

        return $data;
    }


    private function ensureUniquePublishedType(
        ?string $type,
        LegalDocumentStatus|string $status,
        int|string|null $entityId,
        int|string|null $exceptId = null,
    ): void {
        if (
            $type === null
            || $this->statusValue($status) !== LegalDocumentStatus::Published->value
        ) {
            return;
        }

        $query = LegalDocument::query()
            ->where('type', $type)
            ->where('status', LegalDocumentStatus::Published->value);

        if ($entityId === null) {
            $query->whereNull('entity_id');
        } else {
            $query->where('entity_id', $entityId);
        }

        if ($exceptId !== null) {
            $query->whereKeyNot($exceptId);
        }

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'type' => 'Ya existe un documento publicado de este tipo en este ámbito.',
            ]);
        }
    }

    private function statusValue(LegalDocumentStatus|string $status): string
    {
        return $status instanceof LegalDocumentStatus
            ? $status->value
            : $status;
    }
}


/// Nota sobre concurrencia: esta comprobación en el servicio evita duplicados en las operaciones normales, pero no constituye por sí sola una garantía frente a dos publicaciones simultáneas. Si necesitas garantizarlo también bajo concurrencia, conviene añadir una restricción única en la base de datos mediante una columna generada e índice compatible con MySQL.