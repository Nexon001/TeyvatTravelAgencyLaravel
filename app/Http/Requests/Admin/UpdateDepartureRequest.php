<?php

namespace App\Http\Requests\Admin;

use App\Models\Departure;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class UpdateDepartureRequest extends FormRequest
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
        /** @var Departure $departure */
        $departure = $this->route('departure');

        return [
            'seats' => [
                'required', 'integer', 'min:1', 'max:200',
                function (string $attribute, mixed $value, Closure $fail) use ($departure) {
                    $taken = $departure->seatsTaken();

                    if ((int) $value < $taken) {
                        $fail('There are already '.$taken.' travellers booked, so there must be at least '.$taken.' seats.');
                    }
                },
            ],
            'min_travelers' => ['required', 'integer', 'min:1', 'lte:seats'],
            'cutoff_days' => ['required', 'integer', 'min:0', 'max:60'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['min_travelers.lte' => 'The minimum group cannot be bigger than the number of seats.'];
    }
}
