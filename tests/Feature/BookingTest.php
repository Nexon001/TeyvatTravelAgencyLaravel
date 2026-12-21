<?php

use App\Mail\BookingConfirmationMail;
use App\Models\Booking;
use App\Support\BusinessDate;
use App\Services\NationCatalog;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

function bookingPayload(array $overrides = []): array
{
    return array_merge([
        'name' => 'Ana Reyes',
        'email' => 'ana@example.com',
        'phone' => '+63 917 123 4567',
        'nation' => 'mondstadt',
        'itinerary' => 'custom',
        'check_in' => BusinessDate::today()->addDays(10)->toDateString(),
        'days' => 3,
    ], $overrides);
}

/** Fill every slot of $days days starting at $checkIn. */
function fillDays(string $checkIn, int $days, string $status = 'confirmed'): void
{
    Booking::factory()
        ->count((int) config('booking.daily_capacity'))
        ->stay($checkIn, $days)
        ->state(['status' => $status])
        ->create();
}

it('shows the booking page', function () {
    $this->get(route('booking'))
        ->assertOk()
        ->assertSee('Plan your stay', 'Where to?');
});

it('reports the slots left on each day', function () {
    $day = BusinessDate::today()->addDays(5);
    Booking::factory()->count(3)->stay($day->toDateString(), 2)->create();

    $this->getJson(route('booking.availability', [
        'from' => $day->toDateString(),
        'to' => $day->addDays(2)->toDateString(),
    ]))
        ->assertOk()
        ->assertJsonPath('data.'.$day->toDateString(), config('booking.daily_capacity') - 3)
        ->assertJsonPath('data.'.$day->addDay()->toDateString(), config('booking.daily_capacity') - 3)
        ->assertJsonPath('data.'.$day->addDays(2)->toDateString(), config('booking.daily_capacity'));
});

it('books a package stay and holds it until the emailed link is opened', function () {
    Mail::fake();
    $checkIn = BusinessDate::today()->addDays(10);

    $this->postJson(route('booking.store'), bookingPayload(['check_in' => $checkIn->toDateString(), 'days' => 3]))
        ->assertCreated()
        ->assertJsonPath('status', 'unverified')
        ->assertJsonPath('confirm_within_hours', (int) config('booking.confirm_within_hours'))
        ->assertJsonPath('nights', 2)
        ->assertJsonPath('check_out', $checkIn->addDays(2)->toDateString());

    $this->assertDatabaseHas('bookings', [
        'email' => 'ana@example.com',
        'check_in' => $checkIn->toDateString(),
        'check_out' => $checkIn->addDays(2)->toDateString(),
        'is_custom' => false,
        'status' => 'unverified',
    ]);

    Mail::assertSent(BookingConfirmationMail::class, 1);
});

it('marks stays over the package length as custom, for the team to review once the email is confirmed', function () {
    $this->postJson(route('booking.store'), bookingPayload(['days' => 9]))
        ->assertCreated()
        ->assertJsonPath('status', 'unverified');

    $this->assertDatabaseHas('bookings', ['days' => 9, 'is_custom' => true, 'status' => 'unverified']);
});

it('rejects a stay that runs into a fully booked day', function () {
    $checkIn = BusinessDate::today()->addDays(10);
    fillDays($checkIn->addDay()->toDateString(), 1);

    $this->postJson(route('booking.store'), bookingPayload(['check_in' => $checkIn->toDateString(), 'days' => 3]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('check_in');

    $this->assertDatabaseCount('bookings', config('booking.daily_capacity'));
});

it('also needs a free slot on the check-out day', function () {
    $checkIn = BusinessDate::today()->addDays(10);
    fillDays($checkIn->addDays(2)->toDateString(), 1);   // the 3rd day = check-out day

    $this->postJson(route('booking.store'), bookingPayload(['check_in' => $checkIn->toDateString(), 'days' => 3]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('check_in');
});

it('still allows a stay that only touches limited days', function () {
    $checkIn = BusinessDate::today()->addDays(10);
    Booking::factory()->count(config('booking.daily_capacity') - 1)->stay($checkIn->toDateString(), 3)->create();

    $this->postJson(route('booking.store'), bookingPayload(['check_in' => $checkIn->toDateString(), 'days' => 3]))
        ->assertCreated();
});

it('does not count cancelled bookings against availability', function () {
    $checkIn = BusinessDate::today()->addDays(10);
    fillDays($checkIn->toDateString(), 3, 'cancelled');

    $this->postJson(route('booking.store'), bookingPayload(['check_in' => $checkIn->toDateString(), 'days' => 3]))
        ->assertCreated();
});

it('rejects stay lengths outside the allowed range', function (int $days) {
    $this->postJson(route('booking.store'), bookingPayload(['days' => $days]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('days');
})->with([1, 15]);

it('rejects check-in days outside the booking window', function (string $offset) {
    $checkIn = BusinessDate::today()->modify($offset)->toDateString();

    $this->postJson(route('booking.store'), bookingPayload(['check_in' => $checkIn]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('check_in');
})->with(['yesterday' => '-1 day', 'today' => '+0 days', 'too far ahead' => '+2 years']);

it('requires the traveller details', function () {
    $this->postJson(route('booking.store'), bookingPayload(['name' => '', 'email' => 'nope', 'phone' => 'abc']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name', 'email', 'phone']);
});

it('turns away the same email booking the same dates twice', function () {
    $payload = bookingPayload();

    $this->postJson(route('booking.store'), $payload)->assertCreated();
    $this->postJson(route('booking.store'), $payload)
        ->assertUnprocessable()
        ->assertJsonValidationErrors('email');

    $this->assertDatabaseCount('bookings', 1);
});

it('treats the same email in a different case as the same person', function () {
    $this->postJson(route('booking.store'), bookingPayload(['email' => 'ana@example.com']))->assertCreated();

    $this->postJson(route('booking.store'), bookingPayload(['email' => 'ANA@Example.com']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('email');
});

it('caps the upcoming bookings one email can hold', function () {
    config(['booking.max_upcoming_per_email' => 2]);
    $start = BusinessDate::today()->addDays(10);

    foreach ([0, 10] as $offset) {
        $this->postJson(route('booking.store'), bookingPayload(['check_in' => $start->addDays($offset)->toDateString()]))->assertCreated();
    }

    $this->postJson(route('booking.store'), bookingPayload(['check_in' => $start->addDays(20)->toDateString()]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('email');
});

it('rejects submissions that fill in the hidden honeypot field', function () {
    $this->postJson(route('booking.store'), bookingPayload(['bk_extra' => 'https://spam.example']))
        ->assertUnprocessable();

    $this->assertDatabaseCount('bookings', 0);
});

it('hands out a fresh csrf token for retrying after the session expired', function () {
    $this->getJson(route('booking.csrf'))
        ->assertOk()
        ->assertJsonStructure(['token'])
        ->assertHeader('Cache-Control');
});


it('books a listed itinerary and keeps its nation and title', function () {
    $itinerary = app(NationCatalog::class)->itinerary('liyue-0');

    $this->postJson(route('booking.store'), bookingPayload([
        'nation' => 'liyue',
        'itinerary' => 'liyue-0',
        'days' => $itinerary['days'],
    ]))
        ->assertCreated()
        ->assertJsonPath('nation', 'Liyue')
        ->assertJsonPath('itinerary_title', $itinerary['title']);

    $this->assertDatabaseHas('bookings', ['nation' => 'liyue', 'itinerary' => 'liyue-0', 'itinerary_title' => $itinerary['title']]);
});

it('saves a custom route without an itinerary', function () {
    $this->postJson(route('booking.store'), bookingPayload(['nation' => 'natlan', 'itinerary' => 'custom']))
        ->assertCreated()
        ->assertJsonPath('itinerary_title', 'Custom route');

    $this->assertDatabaseHas('bookings', ['nation' => 'natlan', 'itinerary' => null, 'itinerary_title' => null]);
});

it('requires a nation and an itinerary choice', function () {
    $this->postJson(route('booking.store'), bookingPayload(['nation' => '', 'itinerary' => '']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['nation', 'itinerary']);
});

it('rejects an unknown nation', function () {
    $this->postJson(route('booking.store'), bookingPayload(['nation' => 'atlantis']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('nation');
});

it('rejects an itinerary that belongs to a different nation', function () {
    $this->postJson(route('booking.store'), bookingPayload(['nation' => 'mondstadt', 'itinerary' => 'liyue-0', 'days' => 4]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('itinerary');
});

it('rejects a stay length that does not match the itinerary', function () {
    $days = app(NationCatalog::class)->itinerary('liyue-0')['days'];

    $this->postJson(route('booking.store'), bookingPayload(['nation' => 'liyue', 'itinerary' => 'liyue-0', 'days' => $days + 1]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('days');
});

it('opens the booking page with the destination pre-selected from a link', function () {
    $this->get(route('booking', ['itinerary' => 'liyue-featured']))->assertOk();
    $this->get(route('booking', ['nation' => 'sumeru']))->assertOk();
    $this->get(route('booking', ['itinerary' => 'not-real']))->assertOk();
});

it('resolves itinerary ids, including the home page featured ids', function () {
    $catalog = app(NationCatalog::class);

    expect($catalog->itinerary('liyue-featured')['id'])->toBe('liyue-0')
        ->and($catalog->itinerary('liyue-9'))->toBeNull()
        ->and($catalog->itinerary('nope-0'))->toBeNull()
        ->and($catalog->name('fontaine'))->toBe('Fontaine');
});

// ---- field validation --------------------------------------------------------------------------

it('refuses names, emails and phone numbers that are not real', function (array $overrides, string $field) {
    $this->postJson(route('booking.store'), bookingPayload($overrides))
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
]);

it('accepts the usual ways of writing a phone number', function (string $phone) {
    $this->postJson(route('booking.store'), bookingPayload(['phone' => $phone]))->assertCreated();
})->with([
    'with country code' => '+63 917 123 4567',
    'local with dashes' => '0917-123-4567',
    'with brackets' => '(0917) 123-4567',
]);

it('follows the phone length set in config/agency.php', function () {
    // A Manila landline has 10 digits: refused by the default 11 to 12, accepted once the range is widened.
    $this->postJson(route('booking.store'), bookingPayload(['phone' => '(02) 8123 4567']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('phone');

    config(['agency.phone_digits.min' => 9, 'agency.phone_digits.max' => 12]);

    $this->postJson(route('booking.store'), bookingPayload(['phone' => '(02) 8123 4567']))->assertCreated();
});

it('tells the traveller how many digits the phone number needs', function () {
    $this->postJson(route('booking.store'), bookingPayload(['phone' => '12345']))
        ->assertJsonPath('errors.phone.0', 'Enter a phone number of 11 to 12 digits. Spaces, + and - are fine.');

    config(['agency.phone_digits.min' => 11, 'agency.phone_digits.max' => 11]);

    $this->postJson(route('booking.store'), bookingPayload(['phone' => '12345']))
        ->assertJsonPath('errors.phone.0', 'Enter a phone number of exactly 11 digits. Spaces, + and - are fine.');
});
