<?php

use App\Models\Booking;
use App\Models\BookingEvent;
use App\Models\Departure;
use App\Models\User;
use App\Support\BusinessDate;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function director(): User
{
    $user = User::factory()->create();
    $user->forceFill(['role' => User::ROLE_ADMIN])->save();

    return $user;
}

/** A booking on a departure three weeks away, in the given status. */
function bookingIn(string $status, array $overrides = []): Booking
{
    return Booking::factory()->forDeparture(makeDeparture(['seats' => 10]), 3)->status($status)->create($overrides);
}

// ---- the Director confirms ---------------------------------------------------------------------

it('lets the Director confirm a pending booking', function () {
    $booking = bookingIn(Booking::STATUS_PENDING);
    $director = director();

    expect($booking->confirmByDirector($director))->toBeTrue()
        ->and($booking->status)->toBe(Booking::STATUS_CONFIRMED)
        ->and($booking->director_confirmed_at)->not->toBeNull()
        ->and($booking->confirmed_by)->toBe($director->id);
});

it('only confirms a booking that is pending', function (string $status) {
    $booking = bookingIn($status);

    expect($booking->confirmByDirector(director()))->toBeFalse()
        ->and($booking->fresh()->status)->toBe($status);
})->with([
    Booking::STATUS_UNVERIFIED,
    Booking::STATUS_CONFIRMED,
    Booking::STATUS_CANCELLATION_REQUESTED,
    Booking::STATUS_CANCELLED,
]);

// ---- the customer asks to cancel ---------------------------------------------------------------

it('lets a customer ask to cancel a pending or confirmed booking before the departure', function (string $status) {
    $booking = bookingIn($status);

    expect($booking->canRequestCancellation())->toBeTrue();
})->with([Booking::STATUS_PENDING, Booking::STATUS_CONFIRMED]);

it('does not offer cancellation in the other statuses', function (string $status) {
    $booking = bookingIn($status);

    expect($booking->canRequestCancellation())->toBeFalse();
})->with([Booking::STATUS_UNVERIFIED, Booking::STATUS_CANCELLATION_REQUESTED, Booking::STATUS_CANCELLED]);

it('allows a cancellation request until the day before check-in', function (int $daysAway, bool $allowed) {
    $booking = Booking::factory()->status(Booking::STATUS_CONFIRMED)->stay(BusinessDate::today()->addDays($daysAway)->toDateString(), 3)->create();

    expect($booking->canRequestCancellation())->toBe($allowed);
})->with([
    'a week ahead' => [7, true],
    'tomorrow' => [1, true],
    'today' => [0, false],
    'already started' => [-2, false],
]);

it('follows the cancellation deadline set in config/booking.php', function () {
    config(['booking.cancellation_request_days_before' => 3]);

    $near = Booking::factory()->status(Booking::STATUS_CONFIRMED)->stay(BusinessDate::today()->addDays(2)->toDateString(), 3)->create();
    $far = Booking::factory()->status(Booking::STATUS_CONFIRMED)->stay(BusinessDate::today()->addDays(3)->toDateString(), 3)->create();

    expect($near->canRequestCancellation())->toBeFalse()
        ->and($far->canRequestCancellation())->toBeTrue();
});

it('records the request and keeps the seats held until the Director answers', function () {
    $booking = bookingIn(Booking::STATUS_CONFIRMED);

    expect($booking->requestCancellation('Our trip dates changed.'))->toBeTrue();

    $booking->refresh();

    expect($booking->status)->toBe(Booking::STATUS_CANCELLATION_REQUESTED)
        ->and($booking->status_before_request)->toBe(Booking::STATUS_CONFIRMED)
        ->and($booking->cancellation_reason)->toBe('Our trip dates changed.')
        ->and($booking->cancellation_requested_at)->not->toBeNull()
        ->and($booking->departure->seatsTaken())->toBe(3);
});

it('changes nothing when a cancellation request is not allowed', function () {
    $booking = bookingIn(Booking::STATUS_CANCELLED);

    expect($booking->requestCancellation('Please cancel.'))->toBeFalse()
        ->and($booking->fresh()->status)->toBe(Booking::STATUS_CANCELLED)
        ->and($booking->fresh()->cancellation_reason)->toBeNull();
});

// ---- the Director answers ----------------------------------------------------------------------

it('frees the seats when the Director approves a cancellation', function () {
    $booking = bookingIn(Booking::STATUS_CONFIRMED);
    $booking->requestCancellation('Our trip dates changed.');
    $director = director();

    expect($booking->approveCancellation($director, 'Sorry to see you go.'))->toBeTrue();

    $booking->refresh();

    expect($booking->status)->toBe(Booking::STATUS_CANCELLED)
        ->and($booking->cancellation_decision)->toBe('approved')
        ->and($booking->decided_by)->toBe($director->id)
        ->and($booking->decision_note)->toBe('Sorry to see you go.')
        ->and($booking->cancelled_at)->not->toBeNull()
        ->and($booking->cancellation_decided_at)->not->toBeNull()
        ->and($booking->departure->seatsTaken())->toBe(0);
});

it('puts the booking back as it was when the Director declines', function (string $before) {
    $booking = bookingIn($before);
    $booking->requestCancellation('Our trip dates changed.');

    expect($booking->rejectCancellation(director(), 'Too close to the departure.'))->toBeTrue();

    $booking->refresh();

    expect($booking->status)->toBe($before)
        ->and($booking->cancellation_decision)->toBe('rejected')
        ->and($booking->decision_note)->toBe('Too close to the departure.')
        ->and($booking->cancelled_at)->toBeNull()
        ->and($booking->departure->seatsTaken())->toBe(3);
})->with([Booking::STATUS_PENDING, Booking::STATUS_CONFIRMED]);

it('only decides a booking that has a cancellation request', function () {
    $booking = bookingIn(Booking::STATUS_CONFIRMED);

    expect($booking->approveCancellation(director()))->toBeFalse()
        ->and($booking->rejectCancellation(director()))->toBeFalse()
        ->and($booking->fresh()->status)->toBe(Booking::STATUS_CONFIRMED);
});

it('describes each status in plain words', function (string $status, string $label) {
    expect(Booking::factory()->status($status)->make()->statusLabel())->toBe($label);
})->with([
    [Booking::STATUS_UNVERIFIED, 'Waiting for email confirmation'],
    [Booking::STATUS_PENDING, 'Waiting for the Director'],
    [Booking::STATUS_CONFIRMED, 'Confirmed'],
    [Booking::STATUS_CANCELLATION_REQUESTED, 'Cancellation requested'],
    [Booking::STATUS_CANCELLED, 'Cancelled'],
]);

// ---- the history of a booking ------------------------------------------------------------------

it('writes every step of a booking into its history', function () {
    config(['booking.low_seats_threshold' => 7]);
    $booking = bookingIn(Booking::STATUS_UNVERIFIED, ['confirmation_expires_at' => now()->addHour()]);
    $director = director();

    $booking->confirmByEmail();
    $booking->confirmByDirector($director);
    $booking->requestCancellation('Our trip dates changed.');
    $booking->rejectCancellation($director, 'Too close to the departure.');
    $booking->requestCancellation('Please, we really cannot come.');
    $booking->approveCancellation($director, 'Understood.');

    $events = $booking->events()->get();

    expect($events->pluck('type')->all())->toBe([
        'email_confirmed', 'confirmed', 'cancellation_requested', 'cancellation_declined', 'cancellation_requested', 'cancellation_approved',
    ])
        ->and($events->get(1)->user_id)->toBe($director->id)
        ->and($events->get(2)->user_id)->toBeNull()
        ->and($events->get(2)->note)->toBe('Our trip dates changed.')
        ->and($events->get(3)->note)->toBe('Too close to the departure.')
        ->and($events->get(5)->label())->toBe('Cancellation approved');
});

it('does not write a history line for a step that did not happen', function () {
    $booking = bookingIn(Booking::STATUS_CANCELLED);

    $booking->confirmByEmail();
    $booking->confirmByDirector(director());
    $booking->requestCancellation('x reason');
    $booking->approveCancellation(director());

    expect($booking->events()->count())->toBe(0);
});

it('removes the history together with the booking', function () {
    $booking = bookingIn(Booking::STATUS_PENDING);
    $booking->record('booked');

    $booking->delete();

    expect(BookingEvent::count())->toBe(0);
});

// ---- the Director cancels or moves a booking ---------------------------------------------------

it('cancels a booking for the Director and frees its seats', function (string $status) {
    $booking = bookingIn($status);

    expect($booking->cancelByDirector(director(), 'The guide is unavailable.'))->toBeTrue()
        ->and($booking->status)->toBe(Booking::STATUS_CANCELLED)
        ->and($booking->decision_note)->toBe('The guide is unavailable.')
        ->and($booking->cancellation_decision)->toBe('director')
        ->and($booking->departure->seatsTaken())->toBe(0);
})->with([Booking::STATUS_PENDING, Booking::STATUS_CONFIRMED, Booking::STATUS_CANCELLATION_REQUESTED]);

it('moves a booking and says why when it cannot', function () {
    $booking = bookingIn(Booking::STATUS_CONFIRMED);
    $other = Departure::factory()->create([
        'itinerary_id' => $booking->itinerary_id, 'departs_on' => BusinessDate::today()->addDays(40)->toDateString(), 'seats' => 2,
    ]);
    $director = director();

    // 3 travellers do not fit in 2 seats.
    expect($booking->moveToDeparture($other, $director))->toBe('That departure has only 2 seats left.')
        ->and($booking->fresh()->departure_id)->not->toBe($other->id);

    $other->update(['seats' => 5]);

    expect($booking->moveToDeparture($other, $director, 'Better weather.'))->toBeNull()
        ->and($booking->departure_id)->toBe($other->id)
        ->and($booking->events()->where('event_type', 'rescheduled')->first()->note)->toContain('Better weather.');
});
