<?php

namespace App\Http\Requests\Admin;

use App\Support\Rules;
use Illuminate\Foundation\Http\FormRequest;

class CancelDepartureRequest extends FormRequest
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
            'confirm' => ['accepted'],
            'note' => ['nullable', 'string', 'max:500', 'regex:'.Rules::MULTI_LINE],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['confirm.accepted' => 'Tick the box to confirm that you want to cancel this departure and all its bookings.'];
    }
}
