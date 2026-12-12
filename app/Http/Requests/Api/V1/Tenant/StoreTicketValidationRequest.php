<?php

namespace App\Http\Requests\Api\V1\Tenant;

use App\Enums\PermissionName;
use Illuminate\Foundation\Http\FormRequest;

class StoreTicketValidationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can(
            PermissionName::TicketsValidate->value,
        ) ?? false;
    }

    public function rules(): array
    {
        return [
            'validation_token' => [
                'required',
                'string',
                'max:255',
            ],

            'validation_device_id' => [
                'required',
                'integer',
                'min:1',
            ],

            'device_info' => [
                'nullable',
                'array',
            ],

            'metadata' => [
                'nullable',
                'array',
            ],
        ];
    }
}