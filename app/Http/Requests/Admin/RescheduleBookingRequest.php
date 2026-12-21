<?php

namespace App\Http\Requests\Admin;

use App\Support\Rules;
use Illuminate\Foundation\Http\FormRequest;

class RescheduleBookingRequest extends FormRequest
{
    /** The routes already sit behind the admin middleware. */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'departure_id' => ['required', 'integer', 'min:1'],
            'note' => ['nullable', 'string', 'max:500', 'regex:'.Rules::MULTI_LINE],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['departure_id.required' => 'Choose the departure to move the booking to.'];
    }
}
