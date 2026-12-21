<?php

use App\Mail\BookingDecisionMail;
use App\Mail\BookingDeskNoticeMail;
use App\Models\Booking;
use App\Models\User;
use App\Support\BusinessDate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

function customer(array $overrides = []): User
{
    return User::factory()->create(array_merge(['email' => 'ana@example.com'], $overrides));
}

/** A booking of $user on a departure three weeks away. */
function ownedBooking(User $user, string $status = Booking::STATUS_CONFIRMED, array $overrides = []): Booking
{
    return Booking::factory()
        ->forDeparture(makeDeparture(), 2)
        ->status($status)
        ->create(array_merge(['user_id' => $user->id, 'email' => $user->email], $overrides));
}

// ---- who can open the page ---------------------------------------------------------------------

it('sends guests away', function () {
    $this->get(route('my-bookings'))->assertRedirect();
    $this->assertGuest();
});

it('asks an account with an unconfirmed email to confirm it first', function () {
    $user = customer()->forceFill(['email_verified_at' => null]);
    $user->save();

    $this->actingAs($user)->get(route('my-bookings'))->assertRedirect(route('verification.notice'));
});

it('shows a link to the dashboard to customers but not to the Director', function () {
    $this->actingAs(customer())->get(route('home'))->assertSee('href="'.route('portal.dashboard').'"', false);

    $director = customer(['email' => 'director@example.com']);
    $director->forceFill(['role' => User::ROLE_ADMIN])->save();

    $this->actingAs($director)->get(route('home'))->assertDontSee('href="'.route('portal.dashboard').'"', false);
});

// ---- the list ----------------------------------------------------------------------------------

it('shows the customer\'s own bookings with their status, dates, travellers and price', function () {
    $user = customer();
    $confirmed = ownedBooking($user, Booking::STATUS_CONFIRMED);
    $pending = ownedBooking($user, Booking::STATUS_PENDING);
    $requested = ownedBooking($user, Booking::STATUS_CANCELLATION_REQUESTED, ['cancellation_requested_at' => now()]);
    $cancelled = ownedBooking($user, Booking::STATUS_CANCELLED);

    $page = $this->actingAs($user)->get(route('my-bookings'))
        ->assertOk()
        ->assertSee($confirmed->reference)
        ->assertSee($pending->reference)
        ->assertSee($requested->reference)
        ->assertSee($cancelled->reference)
        ->assertSee('Confirmed')
        ->assertSee('Waiting for the Director')
        ->assertSee('Cancellation requested')
        ->assertSee('Cancelled')
        ->assertSee('25,000')
        ->assertSee('Liyue');
});

it('leaves out other people\'s bookings, bookings still waiting for their email link, and expired ones', function () {
    $user = customer();
    $stranger = customer(['email' => 'stranger@example.com']);
    $theirs = ownedBooking($stranger);
    $waiting = ownedBooking($user, Booking::STATUS_UNVERIFIED, ['confirmation_expires_at' => now()->addHour()]);
    $expired = ownedBooking($user, Booking::STATUS_UNVERIFIED, ['confirmation_expires_at' => now()->subHour()]);
    $guest = Booking::factory()->create(['user_id' => null, 'email' => $user->email]);

    $this->actingAs($user)->get(route('my-bookings'))
        ->assertOk()
        ->assertDontSee($theirs->reference)
        ->assertDontSee($waiting->reference)
        ->assertDontSee($expired->reference)
        ->assertDontSee($guest->reference)
        ->assertSee('You have no bookings yet.');
});

it('shows a custom route as quoted by the desk', function () {
    $user = customer();
    Booking::factory()->status(Booking::STATUS_PENDING)->create([
        'user_id' => $user->id, 'is_custom' => true, 'nation' => 'natlan', 'itinerary_title' => null, 'total_price' => null,
    ]);

    $this->actingAs($user)->get(route('my-bookings'))->assertSee('Custom route')->assertSee('Quoted by our desk');
});

it('shows desk payment instructions for a confirmed unpaid booking', function () {
    config(['agency.desk_payment_instructions' => 'Visit the travel desk with your booking reference.']);
    $user = customer();
    $booking = ownedBooking($user);

    $this->actingAs($user)->get(route('my-bookings'))
        ->assertOk()
        ->assertSee('Visit the travel desk with your booking reference.')
        ->assertSee('Payment%20instructions%20for%20'.$booking->reference, false);

    $mail = new BookingDecisionMail($booking, 'confirmed');
    expect($mail->render())->toContain('Visit the travel desk with your booking reference.');
});

// ---- asking to cancel --------------------------------------------------------------------------

it('lets the customer ask to cancel, and tells the Director\'s desk', function () {
    Mail::fake();
    $user = customer();
    $booking = ownedBooking($user);

    $this->actingAs($user)
        ->post(route('my-bookings.cancel', $booking), ['reason' => 'Our trip dates changed.', 'booking' => $booking->reference])
        ->assertRedirect()
        ->assertSessionHas('my_bookings_status');

    $booking->refresh();

    expect($booking->status)->toBe(Booking::STATUS_CANCELLATION_REQUESTED)
        ->and($booking->cancellation_reason)->toBe('Our trip dates changed.');

    Mail::assertSent(BookingDeskNoticeMail::class, fn ($mail) => $mail->hasTo(config('agency.desk_email'))
        && $mail->booking->is($booking)
        && $mail->headline === 'Cancellation requested');
});

it('keeps the request even if the heads-up email to the desk fails', function () {
    Mail::shouldReceive('to')->once()->andThrow(new RuntimeException('mail server is down'));
    $user = customer();
    $booking = ownedBooking($user);

    $this->actingAs($user)
        ->post(route('my-bookings.cancel', $booking), ['reason' => 'Our trip dates changed.'])
        ->assertSessionHas('my_bookings_status');

    expect($booking->fresh()->status)->toBe(Booking::STATUS_CANCELLATION_REQUESTED);
});

it('needs a reason of a reasonable length and keeps the booking as it was without one', function (?string $reason) {
    Mail::fake();
    $user = customer();
    $booking = ownedBooking($user);

    $this->actingAs($user)
        ->post(route('my-bookings.cancel', $booking), ['reason' => $reason, 'booking' => $booking->reference])
        ->assertSessionHasErrors('reason');

    expect($booking->fresh()->status)->toBe(Booking::STATUS_CONFIRMED);
    Mail::assertNothingSent();
})->with([
    'missing' => [null],
    'too short' => ['no'],
    'too long' => [str_repeat('a', 501)],
    'control characters' => ["Please cancel\x07 this"],
]);

it('does not let a customer touch somebody else\'s booking, or reveal that it exists', function () {
    Mail::fake();
    $user = customer();
    $theirs = ownedBooking(customer(['email' => 'stranger@example.com']));

    $this->actingAs($user)
        ->post(route('my-bookings.cancel', $theirs), ['reason' => 'Our trip dates changed.'])
        ->assertNotFound();

    $this->actingAs($user)
        ->post(route('my-bookings.cancel', ['booking' => 'TTS-NOSUCH']), ['reason' => 'Our trip dates changed.'])
        ->assertNotFound();

    expect($theirs->fresh()->status)->toBe(Booking::STATUS_CONFIRMED);
    Mail::assertNothingSent();
});

it('does not let a guest ask to cancel', function () {
    $booking = ownedBooking(customer());

    $this->post(route('my-bookings.cancel', $booking), ['reason' => 'Our trip dates changed.'])->assertRedirect();

    expect($booking->fresh()->status)->toBe(Booking::STATUS_CONFIRMED);
});

it('says so when it is too late to cancel online, and changes nothing', function () {
    Mail::fake();
    $user = customer();
    $booking = Booking::factory()->status(Booking::STATUS_CONFIRMED)
        ->stay(BusinessDate::today()->toDateString(), 3)
        ->create(['user_id' => $user->id, 'email' => $user->email]);

    $this->actingAs($user)
        ->post(route('my-bookings.cancel', $booking), ['reason' => 'Our trip dates changed.'])
        ->assertSessionHas('my_bookings_error');

    expect($booking->fresh()->status)->toBe(Booking::STATUS_CONFIRMED);
    Mail::assertNothingSent();
});

it('does not offer cancellation once it is requested, too late, or done', function () {
    $user = customer();
    ownedBooking($user, Booking::STATUS_CANCELLATION_REQUESTED, ['cancellation_requested_at' => now()]);
    ownedBooking($user, Booking::STATUS_CANCELLED);
    Booking::factory()->status(Booking::STATUS_CONFIRMED)->stay(BusinessDate::today()->toDateString(), 3)
        ->create(['user_id' => $user->id, 'email' => $user->email]);

    $this->actingAs($user)->get(route('my-bookings'))->assertOk()->assertDontSee('Ask to cancel this booking');
});

it('offers cancellation for a confirmed booking that is still ahead', function () {
    $user = customer();
    ownedBooking($user);

    $this->actingAs($user)->get(route('my-bookings'))->assertSee('Ask to cancel this booking');
});

it('tells the customer when a cancellation request was declined', function () {
    $user = customer();
    $booking = ownedBooking($user);
    $booking->requestCancellation('Our trip dates changed.');
    $director = User::factory()->create();
    $booking->rejectCancellation($director, 'Too close to the departure.');

    $this->actingAs($user)->get(route('my-bookings'))
        ->assertSee('Your cancellation request was declined: Too close to the departure.');
});
