<?php

namespace App\Http\Requests\Api\V1\Shared;

use Illuminate\Foundation\Http\FormRequest;

class StoreTicketRefundRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'reason' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ];
    }
}