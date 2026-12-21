<?php

namespace App\Http\Requests\Admin;

use App\Support\BusinessDate;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDepartureRequest extends FormRequest
{
    /** The routes already sit behind the admin middleware. */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $today = BusinessDate::today();

        return [
            'itinerary_id' => ['required', 'integer', Rule::exists('itineraries', 'id')->where('is_active', true)],
            'departs_on' => [
                'required', 'date_format:Y-m-d',
                'after_or_equal:'.$today->toDateString(),
                'before_or_equal:'.$today->addYears(2)->toDateString(),
                Rule::unique('itinerary_schedules', 'departure_date')->where('itinerary_id', $this->input('itinerary_id')),
            ],
            'seats' => ['required', 'integer', 'min:1', 'max:200'],
            'min_travelers' => ['required', 'integer', 'min:1', 'lte:seats'],
            'cutoff_days' => ['required', 'integer', 'min:0', 'max:60'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'itinerary_id.required' => 'Choose an itinerary.',
            'itinerary_id.exists' => 'Choose an itinerary that is on sale.',
            'departs_on.unique' => 'That itinerary already has a departure on that date.',
            'departs_on.after_or_equal' => 'The departure date cannot be in the past.',
            'min_travelers.lte' => 'The minimum group cannot be bigger than the number of seats.',
        ];
    }
}
