<?php

namespace Database\Seeders;

use App\Models\Itinerary;
use Illuminate\Database\Seeder;

/**
 * Copies the itineraries from resources/data/nations.php into the database. Run it once after migrating.
 * Safe to run again: an itinerary is found by its slug and only added when it is missing, so edits made
 * by the Director are never overwritten.
 */
class ItinerarySeeder extends Seeder
{
    public function run(): void
    {
        $nations = include resource_path('data/nations.php');

        foreach ($nations as $nationSlug => $nation) {
            foreach (array_values($nation['itineraries'] ?? []) as $index => $itinerary) {
                Itinerary::firstOrCreate(
                    // The old ids ("liyue-0", "liyue-1", ...) are kept as slugs, so existing links and bookmarks still work.
                    ['slug' => $nationSlug.'-'.$index],
                    [
                        'nation' => $nationSlug,
                        'title' => $itinerary['title'],
                        'days' => $itinerary['days'],
                        'price' => $itinerary['price'],
                        'tags' => $itinerary['tags'] ?? null,
                        'stops' => $itinerary['stops'] ?? [],
                        'description' => $itinerary['desc'] ?? null,
                        'image' => $itinerary['image'] ?? null,
                        'is_signature' => (bool) ($itinerary['signature'] ?? false),
                        'is_active' => true,
                        'sort_order' => $index,
                        'seats' => (int) config('booking.default_seats'),
                        'min_travelers' => (int) config('booking.default_min_travelers'),
                    ],
                );
            }
        }
    }
}
