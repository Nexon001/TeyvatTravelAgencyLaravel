<?php

namespace App\Http\Requests\Admin;

use App\Support\Rules;
use Illuminate\Foundation\Http\FormRequest;

class DecisionNoteRequest extends FormRequest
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
            'note' => ['nullable', 'string', 'max:500', 'regex:'.Rules::MULTI_LINE],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['note.regex' => 'The note contains characters we cannot accept.'];
    }
}
