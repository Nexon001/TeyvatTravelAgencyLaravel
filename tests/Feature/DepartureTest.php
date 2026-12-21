<?php

use App\Models\Booking;
use App\Models\Departure;
use App\Models\Itinerary;
use App\Support\BusinessDate;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('counts the seats taken by the bookings that hold seats', function () {
    $departure = makeDeparture(['seats' => 10]);

    Booking::factory()->forDeparture($departure, 3)->create();                                    // confirmed
    Booking::factory()->forDeparture($departure, 2)->status(Booking::STATUS_PENDING)->create();
    Booking::factory()->forDeparture($departure, 1)->status(Booking::STATUS_UNVERIFIED)->create(['confirmation_expires_at' => now()->addHour()]);
    Booking::factory()->forDeparture($departure, 1)->status(Booking::STATUS_CANCELLATION_REQUESTED)->create();
    // These hold nothing: an unconfirmed booking that ran out of time, and a cancelled one.
    Booking::factory()->forDeparture($departure, 4)->status(Booking::STATUS_UNVERIFIED)->create(['confirmation_expires_at' => now()->subMinute()]);
    Booking::factory()->forDeparture($departure, 5)->status(Booking::STATUS_CANCELLED)->create();

    expect($departure->seatsTaken())->toBe(7)
        ->and($departure->seatsLeft())->toBe(3);
});

it('never reports fewer than zero seats left', function () {
    $departure = makeDeparture(['seats' => 2]);
    Booking::factory()->forDeparture($departure, 5)->create();

    expect($departure->seatsLeft())->toBe(0);
});

it('counts seats for a whole list in one query', function () {
    $departure = makeDeparture(['seats' => 10]);
    Booking::factory()->forDeparture($departure, 3)->create();
    Booking::factory()->forDeparture($departure, 2)->status(Booking::STATUS_CANCELLED)->create();

    $loaded = Departure::query()->withSeatsTaken()->findOrFail($departure->id);

    expect((int) $loaded->seats_taken)->toBe(3)
        ->and($loaded->seatsLeft())->toBe(7);
});

it('is guaranteed once the minimum group has booked', function () {
    $departure = makeDeparture(['seats' => 10, 'min_travelers' => 4]);

    expect($departure->isGuaranteed())->toBeFalse()
        ->and($departure->travelersNeeded())->toBe(4);

    Booking::factory()->forDeparture($departure, 3)->create();

    expect($departure->isGuaranteed())->toBeFalse()
        ->and($departure->travelersNeeded())->toBe(1);

    Booking::factory()->forDeparture($departure, 1)->status(Booking::STATUS_PENDING)->create();

    expect($departure->isGuaranteed())->toBeTrue()
        ->and($departure->travelersNeeded())->toBe(0);
});

it('works out its last day and its booking cutoff', function () {
    $departs = BusinessDate::today()->addDays(21);
    $departure = makeDeparture(['departs_on' => $departs->toDateString(), 'cutoff_days' => 7], ['days' => 4]);

    expect($departure->endsOn())->toBe($departs->addDays(3)->toDateString())
        ->and($departure->closesOn())->toBe($departs->subDays(7)->toDateString());
});

it('can be booked until its cutoff day, and not after', function (int $daysAway, bool $bookable) {
    $departure = makeDeparture(['departs_on' => BusinessDate::today()->addDays($daysAway)->toDateString(), 'cutoff_days' => 7]);

    expect($departure->isBookable())->toBe($bookable);
})->with([
    'well ahead' => [30, true],
    'the last day to book' => [7, true],
    'one day past the cutoff' => [6, false],
    'tomorrow' => [1, false],
]);

it('cannot be booked once it is closed or cancelled', function (string $status) {
    $departure = makeDeparture(['status' => $status]);

    expect($departure->isBookable())->toBeFalse();
})->with([Departure::STATUS_CLOSED, Departure::STATUS_CANCELLED]);

it('allows one departure per itinerary per day', function () {
    $itinerary = Itinerary::factory()->create();
    $date = BusinessDate::today()->addDays(30)->toDateString();

    Departure::factory()->create(['itinerary_id' => $itinerary->id, 'departs_on' => $date]);

    expect(fn () => Departure::factory()->create(['itinerary_id' => $itinerary->id, 'departs_on' => $date]))
        ->toThrow(QueryException::class);
});

// ---- departures:generate ----------------------------------------------------------------------

it('schedules departures for every active itinerary and spaces them out', function () {
    seedItineraries();
    Itinerary::where('slug', 'liyue-1')->update(['is_active' => false]);

    $this->artisan('departures:generate', ['--months' => 2, '--every' => 14])->assertSuccessful();

    $firstDay = BusinessDate::today()->addDays(14)->toDateString();
    $dates = Departure::query()->where('itinerary_id', Itinerary::where('slug', 'liyue-0')->value('id'))->orderBy('departure_date')->pluck('departure_date');

    expect($dates->count())->toBeGreaterThanOrEqual(3)
        ->and($dates->first() >= $firstDay)->toBeTrue()
        ->and(Departure::query()->distinct()->count('itinerary_id'))->toBe(Itinerary::active()->count())
        ->and(Departure::where('itinerary_id', Itinerary::where('slug', 'liyue-1')->value('id'))->exists())->toBeFalse();

    foreach ($dates->values() as $i => $date) {
        if ($i > 0) {
            expect(BusinessDate::parse($dates[$i - 1])->diffInDays(BusinessDate::parse($date), true))->toBe(14.0);
        }
    }
});

it('copies seats, minimum group and cutoff from the itinerary and settings', function () {
    $itinerary = Itinerary::factory()->create(['seats' => 6, 'min_travelers' => 3]);

    $this->artisan('departures:generate', ['--months' => 1])->assertSuccessful();

    $departure = Departure::where('itinerary_id', $itinerary->id)->first();

    expect($departure->seats)->toBe(6)
        ->and($departure->min_travelers)->toBe(3)
        ->and($departure->cutoff_days)->toBe((int) config('booking.default_cutoff_days'))
        ->and($departure->status)->toBe(Departure::STATUS_OPEN);
});

it('does not duplicate departures when run twice', function () {
    Itinerary::factory()->create();

    $this->artisan('departures:generate')->assertSuccessful();
    $count = Departure::count();
    $this->artisan('departures:generate')->assertSuccessful();

    expect($count)->toBeGreaterThan(0)->and(Departure::count())->toBe($count);
});
