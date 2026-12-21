<?php

use App\Mail\BookingConfirmationMail;
use App\Models\Booking;
use App\Models\Departure;
use App\Models\Itinerary;
use App\Models\User;
use App\Support\BusinessDate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

// ---- the page and the departures list ----------------------------------------------------------

it('opens the booking page with the destination pre-selected from a link', function () {
    seedItineraries();

    $html = $this->get(route('booking', ['itinerary' => 'liyue-1']))
        ->assertOk()
        ->assertSee('Plan your stay')
        ->assertSee('Where to?')
        ->assertSee('When do you want to go?')
        ->getContent();

    expect(preg_match('/name="itinerary" value="liyue-1"[^>]*checked/', $html))->toBe(1)
        ->and(preg_match('/name="nation" value="liyue"[^>]*checked/', $html))->toBe(1);
});

it('pre-selects only the nation when the link has just a nation', function () {
    seedItineraries();

    $html = $this->get(route('booking', ['nation' => 'natlan']))->assertOk()->getContent();

    expect(preg_match('/name="nation" value="natlan"[^>]*checked/', $html))->toBe(1)
        ->and(preg_match('/name="itinerary" value="[a-z0-9-]+"[^>]*checked/', $html))->toBe(0);
});

it('ignores a link to an itinerary that does not exist', function () {
    seedItineraries();

    $html = $this->get(route('booking', ['itinerary' => 'nowhere-9', 'nation' => 'nope']))->assertOk()->getContent();

    expect(preg_match('/name="(nation|itinerary)" value="[a-z0-9-]+"[^>]*checked/', $html))->toBe(0);
});

it('lists the dates an itinerary can still be booked on, with the seats left', function () {
    $first = makeDeparture(['departs_on' => BusinessDate::today()->addDays(20)->toDateString()]);
    $itinerary = $first->itinerary;
    $make = fn (int $daysAway, array $extra = []) => Departure::factory()->create(array_merge([
        'itinerary_id' => $itinerary->id,
        'departs_on' => BusinessDate::today()->addDays($daysAway)->toDateString(),
    ], $extra));

    $full = $make(27, ['seats' => 4]);
    Booking::factory()->forDeparture($full, 4)->create();
    $low = $make(34, ['seats' => 10]);
    Booking::factory()->forDeparture($low, 8)->create();

    // Not listed: past its booking cutoff, closed, cancelled, and another itinerary's departure.
    $make(4);
    $make(41, ['status' => Departure::STATUS_CLOSED]);
    $make(48, ['status' => Departure::STATUS_CANCELLED]);
    makeDeparture();

    $this->getJson(route('booking.departures', $itinerary->slug))
        ->assertOk()
        ->assertJsonPath('itinerary.id', $itinerary->slug)
        ->assertJsonPath('itinerary.price', 12500)
        ->assertJsonCount(3, 'departures')
        ->assertJsonPath('departures.0.id', $first->id)
        ->assertJsonPath('departures.0.availability', 'open')
        ->assertJsonPath('departures.0.seats_left', 10)
        ->assertJsonPath('departures.0.guaranteed', false)
        ->assertJsonPath('departures.0.travelers_needed', 2)
        ->assertJsonPath('departures.0.ends_on', BusinessDate::today()->addDays(22)->toDateString())
        ->assertJsonPath('departures.1.id', $full->id)
        ->assertJsonPath('departures.1.availability', 'full')
        ->assertJsonPath('departures.1.seats_left', 0)
        ->assertJsonPath('departures.2.id', $low->id)
        ->assertJsonPath('departures.2.availability', 'low')
        ->assertJsonPath('departures.2.seats_left', 2)
        ->assertJsonPath('departures.2.guaranteed', true);
});

it('has no departures for an itinerary that is switched off or unknown', function () {
    $off = Itinerary::factory()->inactive()->create();

    $this->getJson(route('booking.departures', $off->slug))->assertNotFound();
    $this->getJson(route('booking.departures', 'no-such-trip'))->assertNotFound();
});

// ---- booking seats on a departure --------------------------------------------------------------

it('books seats on a departure and holds them until the emailed link is opened', function () {
    Mail::fake();
    $departure = makeDeparture(['seats' => 10]);

    $this->postJson(route('booking.store'), departurePayload($departure, ['travelers' => 3]))
        ->assertCreated()
        ->assertJsonPath('status', 'unverified')
        ->assertJsonPath('confirm_within_hours', (int) config('booking.confirm_within_hours'))
        ->assertJsonPath('travelers', 3)
        ->assertJsonPath('unit_price', 12500)
        ->assertJsonPath('total_price', 37500)
        ->assertJsonPath('check_in', $departure->departs_on)
        ->assertJsonPath('check_out', $departure->endsOn())
        ->assertJsonPath('days', 3)
        ->assertJsonPath('nights', 2)
        ->assertJsonPath('nation', 'Liyue')
        ->assertJsonPath('itinerary_title', $departure->itinerary->title)
        ->assertJsonPath('is_custom', false);

    $this->assertDatabaseHas('bookings', [
        'schedule_id' => $departure->id,
        'itinerary_id' => $departure->itinerary_id,
        'number_of_travellers' => 3,
        'price_per_person' => 12500,
        'total_amount' => 37500,
        'is_custom' => false,
        'status' => 'unverified',
        'contact_email' => 'ana@example.com',
    ]);

    expect($departure->seatsLeft())->toBe(7);
    Mail::assertSent(BookingConfirmationMail::class, 1);
});

it('starts the booking\'s history', function () {
    Mail::fake();

    $this->postJson(route('booking.store'), departurePayload(makeDeparture()))->assertCreated();

    expect(Booking::first()->events()->pluck('event_type')->all())->toBe(['booked']);
});

it('copies the price into the booking, so a later price change does not change it', function () {
    Mail::fake();
    $departure = makeDeparture([], ['price' => 10000]);

    $this->postJson(route('booking.store'), departurePayload($departure, ['travelers' => 2]))->assertCreated();
    $departure->itinerary->update(['price' => 99999, 'title' => 'Renamed later']);

    $booking = Booking::first();

    expect($booking->unit_price)->toBe(10000)
        ->and($booking->total_price)->toBe(20000)
        ->and($booking->itinerary_title)->not->toBe('Renamed later');
});

it('refuses more travellers than there are seats left, and allows exactly the seats left', function () {
    Mail::fake();
    $departure = makeDeparture(['seats' => 4]);
    Booking::factory()->forDeparture($departure, 3)->create();

    $this->postJson(route('booking.store'), departurePayload($departure, ['travelers' => 2]))
        ->assertUnprocessable()
        ->assertJsonPath('errors.travelers.0', 'Only 1 seat left on that departure.');

    $this->postJson(route('booking.store'), departurePayload($departure, ['travelers' => 1]))->assertCreated();

    $this->postJson(route('booking.store'), departurePayload($departure, ['travelers' => 1, 'email' => 'bea@example.com']))
        ->assertUnprocessable()
        ->assertJsonPath('errors.travelers.0', 'That departure is full. Please choose another date.');

    expect($departure->seatsLeft())->toBe(0);
});

it('gives seats back when a hold expires or a booking is cancelled', function () {
    Mail::fake();
    $departure = makeDeparture(['seats' => 4]);
    Booking::factory()->forDeparture($departure, 3)->status(Booking::STATUS_UNVERIFIED)->create(['confirmation_expires_at' => now()->subMinute()]);
    Booking::factory()->forDeparture($departure, 1)->status(Booking::STATUS_CANCELLED)->create();

    $this->postJson(route('booking.store'), departurePayload($departure, ['travelers' => 4]))->assertCreated();
});

it('refuses a departure that is closed, past its cutoff, missing, or belongs to another itinerary', function (string $case) {
    Mail::fake();

    $payload = match ($case) {
        'closed' => departurePayload(makeDeparture(['status' => Departure::STATUS_CLOSED])),
        'past its cutoff' => departurePayload(makeDeparture(['departs_on' => BusinessDate::today()->addDays(3)->toDateString()])),
        'does not exist' => departurePayload(makeDeparture(), ['departure_id' => 999999]),
        'of a different itinerary' => departurePayload(makeDeparture(), ['itinerary' => Itinerary::factory()->create(['nation' => 'liyue'])->slug]),
    };

    $this->postJson(route('booking.store'), $payload)
        ->assertUnprocessable()
        ->assertJsonValidationErrors('departure_id');

    expect(Booking::count())->toBe(0);
})->with(['closed', 'past its cutoff', 'does not exist', 'of a different itinerary']);

it('refuses an itinerary that is not in the chosen nation, is switched off, or does not exist', function (array $overrides) {
    Mail::fake();
    $departure = makeDeparture();
    $off = Itinerary::factory()->inactive()->create(['nation' => 'liyue']);
    $overrides = array_map(fn ($value) => $value === '{off}' ? $off->slug : $value, $overrides);

    $this->postJson(route('booking.store'), departurePayload($departure, $overrides))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('itinerary');
})->with([
    'wrong nation' => [['nation' => 'natlan']],
    'switched off' => [['itinerary' => '{off}']],
    'unknown' => [['itinerary' => 'liyue-9999']],
]);

it('requires a sensible number of travellers', function (mixed $travelers) {
    $departure = makeDeparture();

    $this->postJson(route('booking.store'), departurePayload($departure, ['travelers' => $travelers]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('travelers');
})->with([
    'none' => [0],
    'negative' => [-2],
    'more than one booking may hold' => [11],
    'not a number' => ['abc'],
    'a fraction' => [1.5],
    'missing' => [null],
]);

it('requires a departure for a package', function () {
    $departure = makeDeparture();
    $payload = departurePayload($departure);
    unset($payload['departure_id']);

    $this->postJson(route('booking.store'), $payload)->assertUnprocessable()->assertJsonValidationErrors('departure_id');
});

it('turns away the same email booking the same departure twice, in any letter case', function () {
    Mail::fake();
    $departure = makeDeparture();

    $this->postJson(route('booking.store'), departurePayload($departure, ['email' => 'ana@example.com']))->assertCreated();
    $this->postJson(route('booking.store'), departurePayload($departure, ['email' => 'ANA@Example.com']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('email');

    expect(Booking::count())->toBe(1);
});

it('caps the upcoming bookings one email can hold', function () {
    Mail::fake();
    config(['booking.max_upcoming_per_email' => 2]);

    foreach (range(1, 2) as $i) {
        $this->postJson(route('booking.store'), departurePayload(makeDeparture()))->assertCreated();
    }

    $this->postJson(route('booking.store'), departurePayload(makeDeparture()))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('email');
});

it('turns away a booking that fills in the hidden honeypot field', function () {
    $this->postJson(route('booking.store'), departurePayload(makeDeparture(), ['bk_extra' => 'http://spam.example']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('bk_extra');
});

// ---- who the booking belongs to ----------------------------------------------------------------

it('attaches the booking to the logged-in account when its verified email is the one entered', function () {
    Mail::fake();
    $user = User::factory()->create(['email' => 'ana@example.com']);

    $this->actingAs($user)->postJson(route('booking.store'), departurePayload(makeDeparture()))->assertCreated();

    expect(Booking::first()->user_id)->toBe($user->id);
});

it('does not attach the booking to an account with a different email', function () {
    Mail::fake();
    $user = User::factory()->create(['email' => 'someone.else@example.com']);

    $this->actingAs($user)->postJson(route('booking.store'), departurePayload(makeDeparture()))->assertCreated();

    expect(Booking::first()->user_id)->toBeNull();
});

it('does not attach the booking to an account whose email is not verified', function () {
    Mail::fake();
    $user = User::factory()->unverified()->create(['email' => 'ana@example.com']);

    $this->actingAs($user)->postJson(route('booking.store'), departurePayload(makeDeparture()))->assertCreated();

    expect(Booking::first()->user_id)->toBeNull();
});

it('leaves a guest booking without an owner', function () {
    Mail::fake();

    $this->postJson(route('booking.store'), departurePayload(makeDeparture()))->assertCreated();

    expect(Booking::first()->user_id)->toBeNull();
});

// ---- custom routes -----------------------------------------------------------------------------

it('saves a custom route request without a departure, a price or any seats', function () {
    Mail::fake();
    $start = BusinessDate::today()->addDays(30);

    $this->postJson(route('booking.store'), customPayload(['check_in' => $start->toDateString(), 'days' => 5]))
        ->assertCreated()
        ->assertJsonPath('status', 'unverified')
        ->assertJsonPath('is_custom', true)
        ->assertJsonPath('itinerary_title', 'Custom route')
        ->assertJsonPath('total_price', null)
        ->assertJsonPath('check_out', $start->addDays(4)->toDateString());

    $this->assertDatabaseHas('bookings', ['is_custom' => true, 'schedule_id' => null, 'itinerary_id' => null, 'price_per_person' => null, 'number_of_travellers' => 2, 'nation' => 'natlan']);
});

it('refuses a custom route with dates or a length outside the allowed range', function (array $overrides, string $field) {
    $dates = [
        'TODAY' => BusinessDate::today()->toDateString(),
        'YESTERDAY' => BusinessDate::today()->subDay()->toDateString(),
        'TOO_FAR' => BusinessDate::today()->addMonths((int) config('booking.horizon_months'))->addDays(2)->toDateString(),
    ];
    $overrides = array_map(fn ($value) => $dates[$value] ?? $value, $overrides);

    $this->postJson(route('booking.store'), customPayload($overrides))
        ->assertUnprocessable()
        ->assertJsonValidationErrors($field);
})->with([
    'starts today' => [['check_in' => 'TODAY'], 'check_in'],
    'starts yesterday' => [['check_in' => 'YESTERDAY'], 'check_in'],
    'starts too far ahead' => [['check_in' => 'TOO_FAR'], 'check_in'],
    'not a date' => [['check_in' => 'next week'], 'check_in'],
    'one day only' => [['days' => 1], 'days'],
    'longer than allowed' => [['days' => 15], 'days'],
    'no length' => [['days' => null], 'days'],
]);

it('turns away the same email requesting the same custom start date twice', function () {
    Mail::fake();

    $this->postJson(route('booking.store'), customPayload())->assertCreated();
    $this->postJson(route('booking.store'), customPayload(['days' => 7]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('email');
});

// ---- the traveller's details -------------------------------------------------------------------

it('refuses names, emails and phone numbers that are not real', function (array $overrides, string $field) {
    $this->postJson(route('booking.store'), departurePayload(makeDeparture(), $overrides))
        ->assertUnprocessable()
        ->assertJsonValidationErrors($field);

    expect(Booking::count())->toBe(0);
})->with([
    'phone too short' => [['phone' => '12345'], 'phone'],
    'phone one digit short' => [['phone' => '0917 123 456'], 'phone'],
    'phone one digit too long' => [['phone' => '+63 917 123 45678'], 'phone'],
    'phone too long' => [['phone' => '1234567890123456'], 'phone'],
    'phone with letters' => [['phone' => '0917-CALL-ME'], 'phone'],
    'name without letters' => [['name' => '----'], 'name'],
    'one-letter name' => [['name' => 'A'], 'name'],
    'name with a line break' => [['name' => "Ana\r\nBcc: x@y.com"], 'name'],
    'email without a dot in the domain' => [['email' => 'ana@localhost'], 'email'],
    'nothing at all' => [['name' => '', 'email' => 'nope', 'phone' => 'abc'], 'name'],
]);

it('accepts the usual ways of writing a phone number', function (string $phone) {
    Mail::fake();

    $this->postJson(route('booking.store'), departurePayload(makeDeparture(), ['phone' => $phone]))->assertCreated();
})->with([
    'with country code' => '+63 917 123 4567',
    'local with dashes' => '0917-123-4567',
    'with brackets' => '(0917) 123-4567',
]);

it('follows the phone length set in config/agency.php', function () {
    Mail::fake();
    $departure = makeDeparture();

    // A Manila landline has 10 digits: refused by the default 11 to 12, accepted once the range is widened.
    $this->postJson(route('booking.store'), departurePayload($departure, ['phone' => '(02) 8123 4567']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('phone');

    config(['agency.phone_digits.min' => 9, 'agency.phone_digits.max' => 12]);

    $this->postJson(route('booking.store'), departurePayload($departure, ['phone' => '(02) 8123 4567']))->assertCreated();
});

it('tells the traveller how many digits the phone number needs', function () {
    $departure = makeDeparture();

    $this->postJson(route('booking.store'), departurePayload($departure, ['phone' => '12345']))
        ->assertJsonPath('errors.phone.0', 'Enter a phone number of 11 to 12 digits. Spaces, + and - are fine.');

    config(['agency.phone_digits.min' => 11, 'agency.phone_digits.max' => 11]);

    $this->postJson(route('booking.store'), departurePayload($departure, ['phone' => '12345']))
        ->assertJsonPath('errors.phone.0', 'Enter a phone number of exactly 11 digits. Spaces, + and - are fine.');
});

// ---- confirmation email and abuse limits -------------------------------------------------------

it('emails a confirmation link to the address given', function () {
    Mail::fake();

    $this->postJson(route('booking.store'), departurePayload(makeDeparture()))->assertCreated();

    Mail::assertSent(BookingConfirmationMail::class, fn ($mail) => $mail->hasTo('ana@example.com')
        && str_contains($mail->confirmUrl, '/book/confirm/TTS-')
        && str_contains($mail->confirmUrl, 'signature='));
});

it('does not keep a booking whose confirmation email could not be sent', function () {
    $pending = Mockery::mock();
    $pending->shouldReceive('send')->once()->andThrow(new RuntimeException('mail server is down'));
    Mail::shouldReceive('to')->once()->andReturn($pending);
    $departure = makeDeparture(['seats' => 4]);

    $this->postJson(route('booking.store'), departurePayload($departure, ['travelers' => 4]))
        ->assertStatus(503)
        ->assertJsonPath('message', fn ($message) => str_contains($message, 'nothing was booked'));

    expect(Booking::count())->toBe(0)
        ->and($departure->seatsLeft())->toBe(4);
});

it('limits the bookings one connection can make in a day', function () {
    Mail::fake();
    config(['booking.max_per_ip_per_day' => 2]);

    foreach ([0, 1] as $i) {
        $this->postJson(route('booking.store'), departurePayload(makeDeparture(), ['email' => 'person'.$i.'@example.com']))->assertCreated();
    }

    $this->postJson(route('booking.store'), departurePayload(makeDeparture(), ['email' => 'person9@example.com']))
        ->assertStatus(429)
        ->assertJsonPath('limit', 'daily');

    expect(Booking::count())->toBe(2);
});

it('does not count a failed booking against the daily limit', function () {
    Mail::fake();
    config(['booking.max_per_ip_per_day' => 1]);
    $departure = makeDeparture();

    $this->postJson(route('booking.store'), departurePayload($departure, ['phone' => 'nope']))->assertUnprocessable();
    $this->postJson(route('booking.store'), departurePayload($departure))->assertCreated();
});
