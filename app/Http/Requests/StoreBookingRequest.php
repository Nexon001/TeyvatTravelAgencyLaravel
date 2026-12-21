<?php

namespace App\Http\Requests;

use App\Services\NationCatalog;
use App\Support\BusinessDate;
use App\Support\Rules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => Str::lower(trim($this->input('email')))]);
        }
    }

    /**
     * A package is booked on a departure (departure_id). A custom route has no departure: the traveller
     * proposes a start date and a length (check_in, days) and the Director plans it.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            // Honeypot: people never see this field, so any value means a bot filled it in.
            'bk_extra' => ['prohibited'],

            'name' => Rules::personName(120),
            'email' => Rules::email(255),
            'phone' => Rules::phone(),
            'nation' => ['required', 'string', Rule::in(app(NationCatalog::class)->slugs())],
            'itinerary' => ['required', 'string', 'max:80', 'regex:/^(custom|[a-z0-9]+(?:-[a-z0-9]+)*)$/'],
            'travelers' => ['required', 'integer', 'min:1', 'max:'.(int) config('booking.max_travelers_per_booking')],

            // Package bookings only.
            'departure_id' => ['exclude_if:itinerary,custom', 'required', 'integer', 'min:1'],

            // Custom routes only.
            'check_in' => ['exclude_unless:itinerary,custom', 'required', 'date_format:Y-m-d'],
            'days' => [
                'exclude_unless:itinerary,custom', 'required', 'integer',
                'min:'.(int) config('booking.min_days'), 'max:'.(int) config('booking.max_custom_days'),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.regex' => 'Use only digits, spaces, + ( ) - and . in the phone number.',
            'name.regex' => 'Enter your name using letters only; line breaks and symbols are not allowed.',
            'email.regex' => 'Enter a complete email address, like name@example.com.',
            'itinerary.regex' => 'Choose a destination from the list.',
            'departure_id.required' => 'Choose a departure date.',
            'travelers.min' => 'At least one traveller is needed.',
            'travelers.max' => 'One booking can hold up to :max travellers. Make a second booking for a larger group.',
            'days.min' => 'A custom route needs at least :min days.',
            'days.max' => 'A custom route can be at most :max days. For longer trips, contact our desk.',
        ];
    }

    /**
     * The itinerary must exist, be on sale and belong to the chosen nation; a custom route needs a start date
     * inside the booking window.
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                if ($this->input('itinerary') === 'custom') {
                    $earliest = BusinessDate::today()->addDays((int) config('booking.lead_days'));
                    $latest = BusinessDate::today()->addMonths((int) config('booking.horizon_months'));
                    $checkIn = (string) $this->input('check_in');

                    if ($checkIn < $earliest->toDateString() || $checkIn > $latest->toDateString()) {
                        $validator->errors()->add('check_in', 'Choose a start date from '.$earliest->format('M j, Y').' to '.$latest->format('M j, Y').'.');
                    }

                    return;
                }

                $itinerary = app(NationCatalog::class)->itinerary((string) $this->input('itinerary'));

                if ($itinerary === null || $itinerary['nation'] !== $this->input('nation')) {
                    $validator->errors()->add('itinerary', 'That itinerary is not available for the chosen destination.');
                }
            },
        ];
    }
}
