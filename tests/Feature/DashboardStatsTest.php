<?php

use App\Models\Booking;
use App\Models\Itinerary;
use App\Models\User;
use App\Services\DashboardStats;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

function statsUser(string $role): User
{
    $user = User::factory()->create();
    $user->forceFill(['role' => $role])->save();

    return $user;
}

it('counts bookings, accounts and itineraries, leaving cancelled bookings and switched-off itineraries out', function () {
    seedItineraries();
    Itinerary::where('slug', 'liyue-0')->update(['is_active' => false]);
    Booking::factory()->count(2)->create();
    Booking::factory()->create(['status' => Booking::STATUS_PENDING]);
    Booking::factory()->create(['status' => Booking::STATUS_CANCELLED]);
    statsUser(User::ROLE_CUSTOMER);
    statsUser(User::ROLE_CUSTOMER);
    statsUser(User::ROLE_ADMIN);

    $nations = include resource_path('data/nations.php');
    $inFile = collect($nations)->sum(fn ($nation) => count($nation['itineraries']));

    expect(app(DashboardStats::class)->summary())->toBe([
        'bookings' => 3,
        'confirmed' => 2,
        'travelers' => 2,
        'itineraries' => $inFile - 1,
        'nations' => 7,
    ]);
});

it('counts bookings per month in the agency timezone, oldest month first', function () {
    $this->travelTo(Carbon::parse('2026-12-10 12:00:00', 'UTC'));

    Booking::factory()->create(['created_at' => '2026-12-05 08:00:00']);
    // 17:00 UTC on Nov 30 is already Dec 1 in Manila, so it belongs to December.
    Booking::factory()->create(['created_at' => '2026-11-30 17:00:00']);
    Booking::factory()->create(['created_at' => '2026-11-15 08:00:00']);
    // Too old for the six-month window, and a cancelled one: neither is counted.
    Booking::factory()->create(['created_at' => '2026-06-15 08:00:00']);
    Booking::factory()->create(['created_at' => '2026-12-06 08:00:00', 'status' => Booking::STATUS_CANCELLED]);

    $series = app(DashboardStats::class)->monthlyBookings();

    expect(array_column($series, 'label'))->toBe(['Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'])
        ->and(array_column($series, 'count'))->toBe([0, 0, 0, 0, 1, 2])
        ->and(array_column($series, 'percent'))->toBe([0, 0, 0, 0, 50, 100]);
});

it('ranks the most booked itineraries and ignores custom and cancelled bookings', function () {
    Booking::factory()->count(3)->create(['itinerary_title' => 'Alpha Trail']);
    Booking::factory()->create(['itinerary_title' => 'Beta Route']);
    Booking::factory()->count(2)->create(['itinerary_title' => null]);
    Booking::factory()->create(['itinerary_title' => 'Beta Route', 'status' => Booking::STATUS_CANCELLED]);

    $top = app(DashboardStats::class)->topItineraries();

    expect(array_column($top, 'label'))->toBe(['Alpha Trail', 'Beta Route'])
        ->and(array_column($top, 'count'))->toBe([3, 1])
        ->and(array_column($top, 'percent'))->toBe([100, 33]);
});

it('returns empty bars, not an error, when there are no bookings', function () {
    $stats = app(DashboardStats::class);

    expect($stats->topItineraries())->toBe([])
        ->and(array_sum(array_column($stats->monthlyBookings(), 'count')))->toBe(0)
        ->and(array_sum(array_column($stats->monthlyBookings(), 'percent')))->toBe(0);
});

it('shows the real figures on the admin home tab, not sample numbers', function () {
    Booking::factory()->count(2)->create();

    $this->actingAs(statsUser(User::ROLE_ADMIN))
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Monthly bookings')
        ->assertSee('Best-selling itineraries')
        ->assertSee('No itinerary has been booked yet.')
        ->assertDontSee('1,284')
        ->assertDontSee('The City of Freedom Expedition');
});
