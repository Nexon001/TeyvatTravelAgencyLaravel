<?php

namespace Database\Factories;

use App\Models\Itinerary;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Itinerary>
 */
class ItineraryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->words(3, true);

        return [
            // The random tail keeps slugs unique however many are made.
            'slug' => Str::slug($title).'-'.Str::lower(Str::random(6)),
            'nation' => 'liyue',
            'title' => Str::title($title),
            'days' => 3,
            'price' => 12500,
            'tags' => 'Sightseeing • Culture',
            'stops' => [],
            'description' => fake()->sentence(),
            'image' => null,
            'is_signature' => false,
            'is_active' => true,
            'sort_order' => 0,
            'seats' => 10,
            'min_travelers' => 2,
        ];
    }

    public function inNation(string $nation): static
    {
        return $this->state(['nation' => $nation]);
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
