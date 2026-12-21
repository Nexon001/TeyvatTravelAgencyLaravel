<?php

namespace Database\Factories;

use App\Models\Booking;
use App\Models\Departure;
use App\Support\BusinessDate;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Booking>
 */
class BookingFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $checkIn = BusinessDate::today()->addDays(fake()->numberBetween(20, 60));
        $days = fake()->numberBetween(2, 5);

        return [
            'reference' => 'TTS-'.Str::upper(Str::random(6)),
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => '+63 917 000 0000',
            'check_in' => $checkIn->toDateString(),
            'check_out' => $checkIn->addDays($days - 1)->toDateString(),
            'days' => $days,
            'travelers' => 1,
            'is_custom' => false,
            'status' => Booking::STATUS_CONFIRMED,
        ];
    }

    /** A stay on explicit dates (a booking that is not tied to a departure, such as a custom route). */
    public function stay(string $checkIn, int $days): static
    {
        return $this->state([
            'check_in' => $checkIn,
            'check_out' => CarbonImmutable::parse($checkIn)->addDays($days - 1)->toDateString(),
            'days' => $days,
        ]);
    }

    /** A booking of $travelers seats on $departure, with the dates and price copied from it. */
    public function forDeparture(Departure $departure, int $travelers = 1): static
    {
        return $this->state(function () use ($departure, $travelers) {
            $departure->loadMissing('itinerary');
            $itinerary = $departure->itinerary;

            return [
                'departure_id' => $departure->id,
                'itinerary_id' => $itinerary->id,
                'nation' => $itinerary->nation,
                'itinerary' => $itinerary->slug,
                'itinerary_title' => $itinerary->title,
                'check_in' => $departure->departs_on,
                'check_out' => $departure->endsOn(),
                'days' => $itinerary->days,
                'travelers' => $travelers,
                'unit_price' => $itinerary->price,
                'total_price' => $itinerary->price * $travelers,
            ];
        });
    }

    public function status(string $status): static
    {
        return $this->state(['status' => $status]);
    }
}
