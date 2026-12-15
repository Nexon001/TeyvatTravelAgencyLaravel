<?php

use App\Mail\BookingConfirmationMail;
use App\Models\Booking;
use App\Services\BookingAvailability;
use App\Support\BusinessDate;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

uses(RefreshDatabase::class);

function newBookingPayload(array $overrides = []): array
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

/** A booking that is waiting for its email link. */
function waitingBooking(array $overrides = []): Booking
{
    return Booking::factory()->create(array_merge([
        'status' => Booking::STATUS_UNVERIFIED,
        'confirmation_expires_at' => now()->addHours(3),
    ], $overrides));
}

function confirmStoreUrl(Booking $booking, $expires = null): string
{
    return URL::temporarySignedRoute('booking.confirm.store', $expires ?? now()->addHour(), ['booking' => $booking->reference]);
}

// ---- making a booking --------------------------------------------------------------------------

it('emails a confirmation link to the address given', function () {
    Mail::fake();

    $this->postJson(route('booking.store'), newBookingPayload())->assertCreated();

    Mail::assertSent(BookingConfirmationMail::class, fn ($mail) => $mail->hasTo('ana@example.com')
        && str_contains($mail->confirmUrl, '/book/confirm/TTS-')
        && str_contains($mail->confirmUrl, 'signature='));
});

it('puts the booking details and the deadline in the email', function () {
    $booking = waitingBooking(['name' => 'Ana Reyes', 'itinerary_title' => null]);

    $mail = new BookingConfirmationMail($booking, $booking->confirmationUrl());

    $mail->assertSeeInText('Hello Ana Reyes')
        ->assertSeeInText($booking->reference)
        ->assertSeeInText('Manila time')
        ->assertSeeInText($booking->confirmationUrl());
});

it('holds the dates while the email link is waiting to be opened', function () {
    Mail::fake();
    $checkIn = BusinessDate::today()->addDays(10);

    $this->postJson(route('booking.store'), newBookingPayload(['check_in' => $checkIn->toDateString()]))->assertCreated();

    $remaining = app(BookingAvailability::class)->remainingByDate($checkIn, $checkIn);

    expect($remaining[$checkIn->toDateString()])->toBe((int) config('booking.daily_capacity') - 1);
});

it('releases the dates once the time to confirm has run out, before any cleanup runs', function () {
    $checkIn = BusinessDate::today()->addDays(10);
    waitingBooking(['check_in' => $checkIn->toDateString(), 'check_out' => $checkIn->addDays(2)->toDateString(), 'confirmation_expires_at' => now()->subMinute()]);

    $remaining = app(BookingAvailability::class)->remainingByDate($checkIn, $checkIn);

    expect($remaining[$checkIn->toDateString()])->toBe((int) config('booking.daily_capacity'))
        ->and(Booking::query()->active()->count())->toBe(0);
});

it('lets the same traveller book the same dates again after a hold has expired', function () {
    Mail::fake();
    $checkIn = BusinessDate::today()->addDays(10);
    waitingBooking([
        'email' => 'ana@example.com',
        'check_in' => $checkIn->toDateString(),
        'check_out' => $checkIn->addDays(2)->toDateString(),
        'confirmation_expires_at' => now()->subMinute(),
    ]);

    $this->postJson(route('booking.store'), newBookingPayload(['check_in' => $checkIn->toDateString()]))->assertCreated();
});

it('does not keep a booking whose confirmation email could not be sent', function () {
    $pending = Mockery::mock();
    $pending->shouldReceive('send')->once()->andThrow(new RuntimeException('mail server is down'));
    Mail::shouldReceive('to')->once()->andReturn($pending);

    $this->postJson(route('booking.store'), newBookingPayload())
        ->assertStatus(503)
        ->assertJsonPath('message', fn ($message) => str_contains($message, 'nothing was booked'));

    expect(Booking::count())->toBe(0);
});

it('limits the bookings one connection can make in a day', function () {
    Mail::fake();
    config(['booking.max_per_ip_per_day' => 2]);
    $start = BusinessDate::today()->addDays(10);

    foreach ([0, 1] as $i) {
        $this->postJson(route('booking.store'), newBookingPayload([
            'email' => 'person'.$i.'@example.com',
            'check_in' => $start->addDays($i * 10)->toDateString(),
        ]))->assertCreated();
    }

    $this->postJson(route('booking.store'), newBookingPayload(['email' => 'person9@example.com', 'check_in' => $start->addDays(30)->toDateString()]))
        ->assertStatus(429)
        ->assertJsonPath('limit', 'daily');

    expect(Booking::count())->toBe(2);
});

it('does not count a failed booking against the daily limit', function () {
    Mail::fake();
    config(['booking.max_per_ip_per_day' => 1]);

    $this->postJson(route('booking.store'), newBookingPayload(['phone' => 'nope']))->assertUnprocessable();
    $this->postJson(route('booking.store'), newBookingPayload())->assertCreated();
});

// ---- the page the emailed link opens -----------------------------------------------------------

it('shows the booking with a confirm button, without confirming it just by opening the link', function () {
    $booking = waitingBooking();

    $this->get($booking->confirmationUrl())
        ->assertOk()
        ->assertSee('Confirm your booking')
        ->assertSee('Confirm my booking')
        ->assertSee($booking->reference);

    expect($booking->fresh()->status)->toBe(Booking::STATUS_UNVERIFIED);
});

it('confirms a package booking when the button is pressed', function () {
    $booking = waitingBooking(['is_custom' => false]);

    $this->post(confirmStoreUrl($booking))
        ->assertOk()
        ->assertSee('Your booking is confirmed');

    $booking->refresh();

    expect($booking->status)->toBe(Booking::STATUS_CONFIRMED)
        ->and($booking->confirmed_at)->not->toBeNull()
        ->and($booking->confirmation_expires_at)->toBeNull();
});

it('sends a confirmed custom route to the team for review', function () {
    $booking = waitingBooking(['is_custom' => true, 'days' => 9]);

    $this->post(confirmStoreUrl($booking))
        ->assertOk()
        ->assertSee('Email confirmed')
        ->assertSee('our team will review it');

    expect($booking->fresh()->status)->toBe(Booking::STATUS_PENDING);
});

it('is harmless to press the button twice', function () {
    $booking = waitingBooking();

    $this->post(confirmStoreUrl($booking))->assertOk();
    $confirmedAt = $booking->fresh()->confirmed_at;

    $this->post(confirmStoreUrl($booking))->assertOk()->assertSee('Your booking is confirmed');

    expect($booking->fresh()->status)->toBe(Booking::STATUS_CONFIRMED)
        ->and($booking->fresh()->confirmed_at->equalTo($confirmedAt))->toBeTrue();
});

it('refuses a link that was not signed by the site', function () {
    $booking = waitingBooking();

    $this->get(route('booking.confirm', ['booking' => $booking->reference]))
        ->assertForbidden()
        ->assertSee('This link is not valid');

    $this->post(route('booking.confirm.store', ['booking' => $booking->reference]))->assertForbidden();

    expect($booking->fresh()->status)->toBe(Booking::STATUS_UNVERIFIED);
});

it('refuses a link whose address was changed', function () {
    $booking = waitingBooking();
    $other = waitingBooking();

    // The signature of one booking pasted onto another booking's reference.
    $url = str_replace($booking->reference, $other->reference, $booking->confirmationUrl());

    $this->get($url)->assertForbidden();
    $this->get($booking->confirmationUrl().'&extra=1')->assertForbidden();
});

it('refuses a link after its time has run out', function () {
    $booking = waitingBooking();
    $url = URL::temporarySignedRoute('booking.confirm', now()->subMinute(), ['booking' => $booking->reference]);

    $this->get($url)->assertForbidden()->assertSee('This link is not valid');
});

it('says so when the booking was not confirmed in time', function () {
    $booking = waitingBooking(['status' => Booking::STATUS_CANCELLED, 'confirmation_expires_at' => null]);

    $this->get(URL::temporarySignedRoute('booking.confirm', now()->addHour(), ['booking' => $booking->reference]))
        ->assertOk()
        ->assertSee('was not confirmed in time')
        ->assertDontSee('Confirm my booking');
});

it('does not confirm a booking whose hold has already run out, even with a link that still verifies', function () {
    $booking = waitingBooking(['confirmation_expires_at' => now()->subMinute()]);

    $this->post(confirmStoreUrl($booking))
        ->assertOk()
        ->assertSee('was not confirmed in time');

    expect($booking->fresh()->status)->toBe(Booking::STATUS_UNVERIFIED);
});

it('only lets confirmByEmail win once', function () {
    $booking = waitingBooking();

    expect($booking->confirmByEmail())->toBeTrue()
        ->and($booking->confirmByEmail())->toBeFalse();
});

// ---- cleanup -----------------------------------------------------------------------------------

it('cancels unconfirmed bookings that ran out of time and leaves the rest alone', function () {
    $expired = waitingBooking(['confirmation_expires_at' => now()->subHour()]);
    $waiting = waitingBooking(['confirmation_expires_at' => now()->addHour()]);
    $confirmed = Booking::factory()->create();

    $this->artisan('bookings:expire-unverified')->assertSuccessful();

    expect($expired->fresh()->status)->toBe(Booking::STATUS_CANCELLED)
        ->and($waiting->fresh()->status)->toBe(Booking::STATUS_UNVERIFIED)
        ->and($confirmed->fresh()->status)->toBe(Booking::STATUS_CONFIRMED);
});

it('runs the cleanup every hour', function () {
    $scheduled = collect(app(Schedule::class)->events())
        ->contains(fn ($event) => str_contains((string) $event->command, 'bookings:expire-unverified'));

    expect($scheduled)->toBeTrue();
});
