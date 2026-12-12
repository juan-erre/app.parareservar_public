<?php

namespace App\Http\Requests\Api\V1\Tenant;

use App\Enums\ActiveStatus;
use App\Enums\RoleName;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEntityMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'role' => [
                'sometimes',
                Rule::enum(RoleName::class)
                    ->except([RoleName::Owner]),
            ],

            'status' => [
                'sometimes',
                Rule::enum(ActiveStatus::class),
            ],
        ];
    }
}