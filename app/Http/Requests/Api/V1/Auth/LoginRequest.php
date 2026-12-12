<?php

namespace App\Http\Requests\Api\V1\Auth;

use App\Support\UserData;
use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('email')) {
            $this->merge([
                'email' => UserData::normalizeEmail(
                    $this->string('email')->toString(),
                ),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'email' => [
                'required',
                ...UserData::emailRules(),
            ],
            'password' => [
                'required',
                'string',
                'max:255',
            ],
            'device_name' => [
                'nullable',
                'string',
                'max:100',
            ],
        ];
    }

    public function messages(): array
    {
        return UserData::validationMessages();
    }
}
