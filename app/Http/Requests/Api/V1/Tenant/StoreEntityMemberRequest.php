<?php

namespace App\Http\Requests\Api\V1\Tenant;

use App\Enums\ActiveStatus;
use App\Enums\RoleName;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEntityMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $entity = $this->route('entity');

        return [
            'user_id' => [
                'required_without:new_user',
                Rule::prohibitedIf(fn (): bool => $this->exists('new_user')),
                'integer',
                'exists:users,id',
                Rule::unique('entity_user', 'user_id')
                    ->where(fn ($query) => $query->where('entity_id', $entity->id)),
            ],

            'new_user' => [
                'required_without:user_id',
                Rule::prohibitedIf(fn (): bool => $this->exists('user_id')),
                'array',
            ],

            'new_user.first_name' => [
                'required_with:new_user',
                'string',
                'max:100',
            ],

            'new_user.last_name' => [
                'required_with:new_user',
                'string',
                'max:150',
            ],

            'new_user.email' => [
                'required_with:new_user',
                'email',
                'max:255',
                Rule::unique('users', 'email'),
            ],

            'new_user.password' => [
                'required_with:new_user',
                'string',
                'min:8',
                'confirmed',
            ],

            'new_user.password_confirmation' => [
                'required_with:new_user',
                'string',
            ],

            'new_user.phone' => [
                'nullable',
                'string',
                'max:30',
                'regex:/^[0-9+\s().-]+$/',
            ],

            'role' => [
                'required',
                Rule::enum(RoleName::class),
            ],

            'status' => [
                'sometimes',
                Rule::enum(ActiveStatus::class),
            ],
        ];
    }
}