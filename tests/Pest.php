<?php

use App\Models\Departure;
use App\Models\Itinerary;
use App\Models\User;
use App\Support\BusinessDate;
use Database\Seeders\ItinerarySeeder;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test case
|--------------------------------------------------------------------------
| Every test in tests/Feature runs on the application's TestCase. Test files that touch the database
| add `uses(RefreshDatabase::class);` at the top, so each test starts from empty tables.
*/

pest()->extend(TestCase::class)->in('Feature');

/*
|--------------------------------------------------------------------------
| Shared helpers
|--------------------------------------------------------------------------
*/

/** The 21 real itineraries from resources/data/nations.php (the tables start empty in every test). */
function seedItineraries(): void
{
    (new ItinerarySeeder)->run();
}

/**
 * A bookable departure of a brand-new itinerary (3 days, 12,500 pesos per person, 10 seats, minimum 2 travellers),
 * about three weeks from now: far enough away to be inside the 7-day booking cutoff.
 *
 * @param  array<string, mixed>  $departure
 * @param  array<string, mixed>  $itinerary
 */
function makeDeparture(array $departure = [], array $itinerary = []): Departure
{
    $made = Itinerary::factory()->create(array_merge(['nation' => 'liyue'], $itinerary));

    return Departure::factory()->create(array_merge([
        'itinerary_id' => $made->id,
        'departs_on' => BusinessDate::today()->addDays(21)->toDateString(),
    ], $departure));
}

/**
 * The form a traveller sends to book seats on $departure.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function departurePayload(Departure $departure, array $overrides = []): array
{
    $departure->loadMissing('itinerary');

    return array_merge([
        'name' => 'Ana Reyes',
        'email' => 'ana@example.com',
        'phone' => '+63 917 123 4567',
        'nation' => $departure->itinerary->nation,
        'itinerary' => $departure->itinerary->slug,
        'departure_id' => $departure->id,
        'travelers' => 2,
    ], $overrides);
}

/**
 * The form for a custom route (no departure: a start date and a length).
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function customPayload(array $overrides = []): array
{
    return array_merge([
        'name' => 'Ana Reyes',
        'email' => 'ana@example.com',
        'phone' => '+63 917 123 4567',
        'nation' => 'natlan',
        'itinerary' => 'custom',
        'check_in' => BusinessDate::today()->addDays(30)->toDateString(),
        'days' => 5,
        'travelers' => 2,
    ], $overrides);
}

/** An administrator (the Director). */
function deskAdmin(array $overrides = []): User
{
    $user = User::factory()->create($overrides);
    $user->forceFill(['role' => User::ROLE_ADMIN])->save();

    return $user;
}
