<?php

namespace App\Filament\Entity\Resources\EntityMembers\Pages;

use App\Enums\ActiveStatus;
use App\Enums\RoleName;
use App\Filament\Entity\Resources\EntityMembers\EntityMemberResource;
use App\Models\EntityUser;
use App\Models\User;
use App\Services\EntityMemberService;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class EditEntityMember extends EditRecord
{
    protected static string $resource = EntityMemberResource::class;

    public function mount(int|string $record): void
    {
        parent::mount($record);

        abort_unless(
            auth()->user()->can('update', $this->record),
            403,
        );
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var EntityUser $record */
        $record = $this->record;

        $data['role'] = $this->currentRole($record)->value;
        $data['status'] = $record->status->value;

        return $data;
    }

    protected function handleRecordUpdate(
        Model $record,
        array $data,
    ): Model {
        /** @var EntityUser $record */
        $actor = auth()->user();

        abort_unless($actor instanceof User, 403);

        $changes = [];

        if (isset($data['role'])) {
            $changes['role'] = RoleName::from($data['role'])->value;
        }

        if (isset($data['status'])) {
            $changes['status'] = ActiveStatus::from($data['status'])->value;
        }

        return app(EntityMemberService::class)->update(
            $record,
            $changes,
            $actor,
        );
    }

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
        ];
    }

    private function currentRole(EntityUser $record): RoleName
    {
        foreach (RoleName::cases() as $role) {
            if (
                app(EntityMemberService::class)->userHasRole(
                    $record->user,
                    $record->entity_id,
                    $role,
                )
            ) {
                return $role;
            }
        }

        throw ValidationException::withMessages([
            'role' => 'La membresía no tiene un rol válido.',
        ]);
    }
}