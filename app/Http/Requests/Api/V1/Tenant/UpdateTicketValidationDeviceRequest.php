<?php

namespace App\Http\Requests\Api\V1\Tenant;

use App\Enums\ActiveStatus;
use App\Enums\PermissionName;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTicketValidationDeviceRequest extends FormRequest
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
                'sometimes',
                'required',
                'string',
                'max:150',
            ],

            'identifier' => [
                'sometimes',
                'nullable',
                'string',
                'max:255',
            ],

            'user_id' => [
                'sometimes',
                'nullable',
                'integer',
                Rule::exists('entity_user', 'user_id')
                    ->where('entity_id', $entity->id)
                    ->where('status', ActiveStatus::Active->value),
            ],

            'status' => [
                'sometimes',
                'required',
                'string',
                'in:active,inactive',
            ],

            'metadata' => [
                'sometimes',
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
