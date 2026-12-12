<?php

namespace App\Http\Requests\Api\V1\Tenant;

use App\Enums\SessionSeatStatus;
use App\Models\ActivitySession;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class StoreSessionSeatRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        /** @var ActivitySession $session */
        $session = $this->route('session');

        return [
            'seat_id' => [
                'required',
                'integer',
                Rule::exists('seats', 'id')
                    ->whereIn(
                        'venue_section_id',
                        DB::table('venue_sections')
                            ->select('id')
                            ->where('venue_id', $session->venue_id),
                    ),
            ],

            'session_ticket_type_id' => [
                'nullable',
                'integer',
                Rule::exists('session_ticket_types', 'id')
                    ->where(
                        fn ($query) => $query->where(
                            'activity_session_id',
                            $session->id,
                        ),
                    ),
            ],

            'status' => [
                'nullable',
                Rule::in([
                    SessionSeatStatus::Available->value,
                    SessionSeatStatus::Blocked->value,
                ]),
            ],
        ];
    }
}
