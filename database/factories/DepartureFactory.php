<?php

namespace Database\Factories;

use App\Models\Departure;
use App\Models\Itinerary;
use App\Support\BusinessDate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Departure>
 */
class DepartureFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'itinerary_id' => Itinerary::factory(),
            // Far enough ahead to be inside the booking cutoff (7 days) by default.
            'departs_on' => BusinessDate::today()->addDays(fake()->numberBetween(20, 400))->toDateString(),
            'seats' => 10,
            'min_travelers' => 2,
            'cutoff_days' => 7,
            'status' => Departure::STATUS_OPEN,
        ];
    }

    public function on(string $date): static
    {
        return $this->state(['departs_on' => $date]);
    }

    public function withSeats(int $seats, int $minimum = 2): static
    {
        return $this->state(['seats' => $seats, 'min_travelers' => $minimum]);
    }

    public function closed(): static
    {
        return $this->state(['status' => Departure::STATUS_CLOSED]);
    }
}
