<?php

namespace App\Http\Requests\Admin;

use App\Support\Rules;
use Illuminate\Foundation\Http\FormRequest;

class StoreInquiryReplyRequest extends FormRequest
{
    /** The route already sits behind the admin middleware. */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * The recipient is never read from the form: the reply always goes to the email on the inquiry.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            // A subject is one line: refusing line breaks also closes the door on email header injection.
            'subject' => ['required', 'string', 'min:3', 'max:150', 'regex:'.Rules::SINGLE_LINE],
            'body' => ['required', 'string', 'min:2', 'max:5000', 'regex:'.Rules::MULTI_LINE],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'subject.required' => 'Add a subject for the email.',
            'body.required' => 'Write a reply before sending.',
            'subject.regex' => 'The subject must be a single line of text.',
            'body.regex' => 'The reply contains characters we cannot send. Please remove them.',
        ];
    }
}
