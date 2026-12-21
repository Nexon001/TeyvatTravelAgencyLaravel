<?php

use App\Mail\BookingConfirmationMail;
use App\Mail\BookingDeskNoticeMail;
use App\Models\Booking;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

uses(RefreshDatabase::class);

/** A booking that is waiting for its email link. */
function waitingBooking(array $overrides = []): Booking
{
    return Booking::factory()->create(array_merge([
        'status' => Booking::STATUS_UNVERIFIED,
        'confirmation_expires_at' => now()->addHours(3),
        'travelers' => 2,
        'unit_price' => 12500,
        'total_price' => 25000,
    ], $overrides));
}

function confirmStoreUrl(Booking $booking, $expires = null): string
{
    return URL::temporarySignedRoute('booking.confirm.store', $expires ?? now()->addHour(), ['booking' => $booking->reference]);
}

// ---- the email ---------------------------------------------------------------------------------

it('puts the booking details, the price and the deadline in the email', function () {
    $booking = waitingBooking(['name' => 'Ana Reyes']);

    $mail = new BookingConfirmationMail($booking, $booking->confirmationUrl());

    $mail->assertSeeInText('Hello Ana Reyes')
        ->assertSeeInText($booking->reference)
        ->assertSeeInText('Travellers:   2')
        ->assertSeeInText('PHP 25,000')
        ->assertSeeInText('Manila time')
        ->assertSeeInText($booking->confirmationUrl());
});

// ---- the page the emailed link opens -----------------------------------------------------------

it('shows the booking with a confirm button, without confirming it just by opening the link', function () {
    $booking = waitingBooking();

    $this->get($booking->confirmationUrl())
        ->assertOk()
        ->assertSee('Confirm your booking')
        ->assertSee('Confirm my booking')
        ->assertSee($booking->reference)
        ->assertSee('25,000');

    expect($booking->fresh()->status)->toBe(Booking::STATUS_UNVERIFIED);
});

it('moves the booking to pending when the button is pressed, for the Director to confirm', function () {
    Mail::fake();
    $booking = waitingBooking();

    $this->post(confirmStoreUrl($booking))
        ->assertOk()
        ->assertSee('Email confirmed')
        ->assertSee('The Director will now check your booking');

    $booking->refresh();

    expect($booking->status)->toBe(Booking::STATUS_PENDING)
        ->and($booking->confirmed_at)->not->toBeNull()
        ->and($booking->confirmation_expires_at)->toBeNull()
        ->and($booking->director_confirmed_at)->toBeNull();
});

it('treats a custom route the same way', function () {
    Mail::fake();
    $booking = waitingBooking(['is_custom' => true, 'unit_price' => null, 'total_price' => null]);

    $this->post(confirmStoreUrl($booking))->assertOk()->assertSee('Email confirmed');

    expect($booking->fresh()->status)->toBe(Booking::STATUS_PENDING);
});

it('tells the Director\'s desk that there is a booking to confirm', function () {
    Mail::fake();
    $booking = waitingBooking();

    $this->post(confirmStoreUrl($booking))->assertOk();

    Mail::assertSent(BookingDeskNoticeMail::class, fn ($mail) => $mail->hasTo(config('agency.desk_email'))
        && $mail->booking->is($booking)
        && $mail->headline === 'New booking to confirm');
});

it('still confirms the booking when the heads-up email to the desk fails', function () {
    Mail::shouldReceive('to')->once()->andThrow(new RuntimeException('mail server is down'));
    $booking = waitingBooking();

    $this->post(confirmStoreUrl($booking))->assertOk()->assertSee('Email confirmed');

    expect($booking->fresh()->status)->toBe(Booking::STATUS_PENDING);
});

it('is harmless to press the button twice, and tells the desk only once', function () {
    Mail::fake();
    $booking = waitingBooking();

    $this->post(confirmStoreUrl($booking))->assertOk();
    $confirmedAt = $booking->fresh()->confirmed_at;

    $this->post(confirmStoreUrl($booking))->assertOk()->assertSee('Email confirmed');

    expect($booking->fresh()->status)->toBe(Booking::STATUS_PENDING)
        ->and($booking->fresh()->confirmed_at->equalTo($confirmedAt))->toBeTrue();
    Mail::assertSent(BookingDeskNoticeMail::class, 1);
});

it('shows a booking the Director has confirmed as confirmed', function () {
    $booking = waitingBooking(['status' => Booking::STATUS_CONFIRMED, 'confirmation_expires_at' => null]);

    $this->get(URL::temporarySignedRoute('booking.confirm', now()->addHour(), ['booking' => $booking->reference]))
        ->assertOk()
        ->assertSee('Your booking is confirmed')
        ->assertDontSee('Confirm my booking');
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
    Mail::fake();
    $booking = waitingBooking(['confirmation_expires_at' => now()->subMinute()]);

    $this->post(confirmStoreUrl($booking))
        ->assertOk()
        ->assertSee('was not confirmed in time');

    expect($booking->fresh()->status)->toBe(Booking::STATUS_UNVERIFIED);
    Mail::assertNothingSent();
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
