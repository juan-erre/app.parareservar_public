<?php

namespace App\Http\Requests\Api\V1\Tenant;

use App\Enums\ActiveStatus;
use App\Enums\PermissionName;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTicketValidationDeviceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can(
            PermissionName::TicketValidationDevicesManage->value,
        ) ?? false;
    }

    public function rules(): array
    {
        $entity = $this->route('entity');

        return [
            'name' => [
                'required',
                'string',
                'max:150',
            ],

            'identifier' => [
                'nullable',
                'string',
                'max:255',
            ],

            'user_id' => [
                'nullable',
                'integer',
                Rule::exists('entity_user', 'user_id')
                    ->where('entity_id', $entity->id)
                    ->where('status', ActiveStatus::Active->value),
            ],

            'status' => [
                'nullable',
                'string',
                'in:active,inactive',
            ],

            'metadata' => [
                'nullable',
                'array',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'user_id.exists' => 'El usuario seleccionado no pertenece activamente a esta entidad.',
        ];
    }
}
