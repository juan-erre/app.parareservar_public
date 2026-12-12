<?php

namespace App\Http\Requests\Api\V1\Shared;

use Illuminate\Foundation\Http\FormRequest;

class ShowEntityInvitationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'token' => [
                'required',
                'string',
                'regex:/^[A-Za-z0-9]{64}$/',
            ],
        ];
    }
}
