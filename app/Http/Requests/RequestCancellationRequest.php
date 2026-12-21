<?php

namespace App\Http\Requests;

use App\Support\Rules;
use Illuminate\Foundation\Http\FormRequest;

class RequestCancellationRequest extends FormRequest
{
    /** The route is behind login; ownership of the booking is checked in the controller. */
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
            'reason' => ['required', 'string', 'min:5', 'max:500', 'regex:'.Rules::MULTI_LINE],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reason.required' => 'Tell the Director briefly why you need to cancel.',
            'reason.min' => 'Please give a short reason (at least :min characters).',
            'reason.regex' => 'The reason contains characters we cannot accept.',
        ];
    }
}
