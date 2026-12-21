<?php

use App\Mail\BookingDecisionMail;
use App\Mail\BookingDeskNoticeMail;
use App\Models\Booking;
use App\Models\Departure;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

uses(RefreshDatabase::class);

it('automatically confirms roomy departures after email verification and sends the traveller a notice', function () {
    Mail::fake();
    config(['booking.low_seats_threshold' => 3]);
    $departure = Departure::factory()->withSeats(10)->create();
    $booking = Booking::factory()->forDeparture($departure, 2)->status(Booking::STATUS_UNVERIFIED)
        ->create(['confirmation_expires_at' => now()->addHour()]);
    $url = URL::temporarySignedRoute('booking.confirm.store', now()->addHour(), ['booking' => $booking->reference]);

    $this->post($url)->assertOk()->assertSee('Your booking is confirmed');
    expect($booking->fresh()->status)->toBe(Booking::STATUS_CONFIRMED)
        ->and($booking->fresh()->director_confirmed_at)->toBeNull()
        ->and($booking->events()->pluck('event_type')->all())->toBe(['email_confirmed', 'auto_confirmed']);
    Mail::assertSent(BookingDecisionMail::class, fn ($mail) => $mail->kind === 'auto_confirmed');
    Mail::assertNotSent(BookingDeskNoticeMail::class);
    $this->post($url)->assertOk();
    Mail::assertSent(BookingDecisionMail::class, 1);
});

it('requires director review at the remaining-seat threshold', function () {
    config(['booking.low_seats_threshold' => 3]);
    $departure = Departure::factory()->withSeats(5)->create();
    $booking = Booking::factory()->forDeparture($departure, 2)->status(Booking::STATUS_UNVERIFIED)
        ->create(['confirmation_expires_at' => now()->addHour()]);
    expect($booking->confirmByEmail())->toBeTrue()
        ->and($booking->status)->toBe(Booking::STATUS_PENDING);
});

it('automatically confirms when one seat more than the threshold remains', function () {
    config(['booking.low_seats_threshold' => 3]);
    $departure = Departure::factory()->withSeats(6)->create();
    $booking = Booking::factory()->forDeparture($departure, 2)->status(Booking::STATUS_UNVERIFIED)
        ->create(['confirmation_expires_at' => now()->addHour()]);
    expect($booking->confirmByEmail())->toBeTrue()
        ->and($booking->status)->toBe(Booking::STATUS_CONFIRMED);
});
