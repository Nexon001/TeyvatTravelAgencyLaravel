<?php

namespace App\Http\Requests\Admin;

use App\Models\Booking;
use App\Models\Itinerary;
use App\Services\NationCatalog;
use App\Support\BusinessDate;
use App\Support\Rules;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class ItineraryRequest extends FormRequest
{
    /** The routes already sit behind the admin middleware. */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // Unticked checkboxes are not sent at all.
        $this->merge([
            'is_active' => $this->boolean('is_active'),
            'is_signature' => $this->boolean('is_signature'),
        ]);
    }

    /** @return Itinerary|null The itinerary being edited, or null when adding a new one. */
    private function editing(): ?Itinerary
    {
        $itinerary = $this->route('itinerary');

        return $itinerary instanceof Itinerary ? $itinerary : null;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            // The nation is chosen when the itinerary is added and cannot change afterwards.
            'nation' => $this->editing() ? ['prohibited'] : ['required', 'string', Rule::in(app(NationCatalog::class)->slugs())],
            'title' => ['required', 'string', 'min:3', 'max:150', 'regex:'.Rules::SINGLE_LINE],
            'days' => ['required', 'integer', 'min:1', 'max:14'],
            'price' => ['required', 'integer', 'min:0', 'max:1000000'],
            'tags' => ['nullable', 'string', 'max:150', 'regex:'.Rules::SINGLE_LINE],
            'stops' => ['nullable', 'string', 'max:2000', 'regex:'.Rules::MULTI_LINE],
            'description' => ['nullable', 'string', 'max:2000', 'regex:'.Rules::MULTI_LINE],
            'seats' => ['required', 'integer', 'min:1', 'max:200'],
            'min_travelers' => ['required', 'integer', 'min:1', 'lte:seats'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'is_active' => ['boolean'],
            'is_signature' => ['boolean'],
            // A photo: checked by content (not just by name), at most 2 MB, and big enough to look good on the page.
            'image' => [
                'nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048',
                'dimensions:min_width=800,min_height=450,max_width=6000,max_height=6000',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.regex' => 'The title must be a single line of text.',
            'tags.regex' => 'The tags must be a single line of text.',
            'min_travelers.lte' => 'The minimum group cannot be bigger than the number of seats.',
            'image.image' => 'The file must be a picture (JPG, PNG or WebP).',
            'image.mimes' => 'The picture must be a JPG, PNG or WebP file.',
            'image.max' => 'The picture must be 2 MB or smaller.',
            'image.dimensions' => 'The picture must be at least 800 x 450 pixels and at most 6000 x 6000.',
        ];
    }

    /**
     * The length of a trip cannot change while travellers have upcoming bookings on it, and the stops list
     * has to be a sensible size.
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $itinerary = $this->editing();

                if ($itinerary !== null && (int) $this->input('days') !== $itinerary->days) {
                    $hasUpcoming = Booking::query()->active()
                        ->where('itinerary_id', $itinerary->id)
                        ->where('check_out', '>=', BusinessDate::today()->toDateString())
                        ->exists();

                    if ($hasUpcoming) {
                        $validator->errors()->add('days', 'The length cannot change while there are upcoming bookings. Switch this itinerary off and add a new one instead.');
                    }
                }

                $stops = $this->stopLines();

                if (count($stops) > 12) {
                    $validator->errors()->add('stops', 'List at most 12 stops, one per line.');
                } elseif (collect($stops)->contains(fn (string $line) => mb_strlen($line) > 120)) {
                    $validator->errors()->add('stops', 'Each stop must be 120 characters or fewer.');
                }
            },
        ];
    }

    /**
     * The stops as a list: one per line, blank lines dropped.
     *
     * @return list<string>
     */
    public function stopLines(): array
    {
        return collect(preg_split('/\R/u', (string) $this->input('stops')) ?: [])
            ->map(fn ($line) => trim((string) $line))
            ->filter()
            ->values()
            ->all();
    }
}
