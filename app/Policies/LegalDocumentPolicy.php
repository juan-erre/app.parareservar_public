<?php

namespace App\Policies;

use App\Enums\PermissionName;
use App\Models\LegalDocument;
use App\Models\User;

class LegalDocumentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('platform-admin')
            || $user->can(
                PermissionName::LegalDocumentsView->value,
            );
    }

    public function view(
        User $user,
        LegalDocument $legalDocument,
    ): bool {
        if ($legalDocument->entity_id === null) {
            return $user->can('platform-admin');
        }

        return $user->can(
            PermissionName::LegalDocumentsView->value,
        );
    }

    public function create(User $user): bool
    {
        return $user->can('platform-admin')
            || $user->can(
                PermissionName::LegalDocumentsCreate->value,
            );
    }

    public function update(
        User $user,
        LegalDocument $legalDocument,
    ): bool {
        if ($legalDocument->entity_id === null) {
            return $user->can('platform-admin');
        }

        return $user->can(
            PermissionName::LegalDocumentsUpdate->value,
        );
    }

    public function delete(
        User $user,
        LegalDocument $legalDocument,
    ): bool {
        if ($legalDocument->entity_id === null) {
            return $user->can('platform-admin');
        }

        return $user->can(
            PermissionName::LegalDocumentsDelete->value,
        );
    }
}