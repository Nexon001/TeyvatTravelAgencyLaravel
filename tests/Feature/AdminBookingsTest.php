<?php

use App\Mail\BookingDecisionMail;
use App\Models\Booking;
use App\Models\Departure;
use App\Models\User;
use App\Support\BusinessDate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

/** A booking of 2 travellers on a new departure, in the given status. */
function deskBooking(string $status = Booking::STATUS_PENDING, array $overrides = [], ?Departure $departure = null): Booking
{
    return Booking::factory()
        ->forDeparture($departure ?? makeDeparture(['seats' => 10]), 2)
        ->status($status)
        ->create($overrides);
}

function sentDecision(string $kind, Booking $booking): Closure
{
    return fn (BookingDecisionMail $mail) => $mail->kind === $kind && $mail->hasTo($booking->email) && $mail->booking->is($booking);
}

// ---- who can use it ----------------------------------------------------------------------------

it('keeps guests and customers away from the booking pages and actions', function () {
    $booking = deskBooking();
    $customer = User::factory()->create();

    $this->get(route('admin.bookings.show', $booking))->assertRedirect();
    $this->post(route('admin.bookings.confirm', $booking))->assertRedirect();

    $this->actingAs($customer)->get(route('admin.bookings.show', $booking))->assertForbidden();
    $this->actingAs($customer)->post(route('admin.bookings.confirm', $booking))->assertForbidden();
    $this->actingAs($customer)->post(route('admin.bookings.cancel', $booking))->assertForbidden();

    expect($booking->fresh()->status)->toBe(Booking::STATUS_PENDING);
});

// ---- the Bookings tab --------------------------------------------------------------------------

it('lists bookings with those waiting for the Director first, and hides unconfirmed emails', function () {
    $pending = deskBooking(Booking::STATUS_PENDING);
    $confirmed = deskBooking(Booking::STATUS_CONFIRMED);
    $waiting = deskBooking(Booking::STATUS_UNVERIFIED, ['confirmation_expires_at' => now()->addHour()]);
    $cancelled = deskBooking(Booking::STATUS_CANCELLED);

    $html = $this->actingAs(deskAdmin())->get(route('admin.dashboard', ['tab' => 'bookings']))->assertOk()->getContent();

    expect(strpos($html, $pending->reference))->toBeLessThan(strpos($html, $confirmed->reference))
        ->and($html)->toContain($cancelled->reference)
        ->and($html)->not->toContain($waiting->reference)
        ->and($html)->toContain(route('admin.bookings.show', $pending));
});

it('shows a badge with the number of bookings that need a decision', function () {
    deskBooking(Booking::STATUS_PENDING);
    deskBooking(Booking::STATUS_CANCELLATION_REQUESTED);
    deskBooking(Booking::STATUS_CONFIRMED);

    $this->actingAs(deskAdmin())->get(route('admin.dashboard'))
        ->assertSee('<span class="admin-tab__badge">2</span>', false)
        ->assertSee('2 need your decision');
});

it('filters bookings by status', function (string $filter, array $shown, array $hidden) {
    $bookings = [
        'pending' => deskBooking(Booking::STATUS_PENDING),
        'confirmed' => deskBooking(Booking::STATUS_CONFIRMED),
        'requested' => deskBooking(Booking::STATUS_CANCELLATION_REQUESTED),
        'cancelled' => deskBooking(Booking::STATUS_CANCELLED),
        'waiting' => deskBooking(Booking::STATUS_UNVERIFIED, ['confirmation_expires_at' => now()->addHour()]),
    ];

    $page = $this->actingAs(deskAdmin())->get(route('admin.dashboard', ['bstatus' => $filter]))->assertOk();

    foreach ($shown as $key) {
        $page->assertSee($bookings[$key]->reference);
    }
    foreach ($hidden as $key) {
        $page->assertDontSee($bookings[$key]->reference);
    }
})->with([
    'needs my decision' => ['attention', ['pending', 'requested'], ['confirmed', 'cancelled', 'waiting']],
    'only confirmed' => ['confirmed', ['confirmed'], ['pending', 'requested', 'cancelled', 'waiting']],
    'only cancelled' => ['cancelled', ['cancelled'], ['pending', 'confirmed', 'requested', 'waiting']],
    'waiting for email' => ['unverified', ['waiting'], ['pending', 'confirmed', 'requested', 'cancelled']],
    'everything' => ['all', ['pending', 'confirmed', 'requested', 'cancelled', 'waiting'], []],
    'an unknown value is ignored' => ['bogus', ['pending', 'confirmed', 'requested', 'cancelled'], ['waiting']],
]);

it('searches bookings by reference, name or email, and treats % and _ literally', function () {
    $ana = deskBooking(Booking::STATUS_CONFIRMED, ['name' => 'Ana Reyes', 'email' => 'ana.reyes@example.com']);
    $bea = deskBooking(Booking::STATUS_CONFIRMED, ['name' => 'Bea Cruz', 'email' => 'bea_cruz@example.com']);
    $cy = deskBooking(Booking::STATUS_CONFIRMED, ['name' => 'Cy Santos', 'email' => 'beaXcruz@example.com']);
    $admin = deskAdmin();

    $this->actingAs($admin)->get(route('admin.dashboard', ['bq' => 'Reyes']))->assertSee($ana->reference)->assertDontSee($bea->reference);
    $this->actingAs($admin)->get(route('admin.dashboard', ['bq' => $bea->reference]))->assertSee($bea->reference)->assertDontSee($ana->reference);
    $this->actingAs($admin)->get(route('admin.dashboard', ['bq' => 'bea_cruz']))->assertSee($bea->reference)->assertDontSee($cy->reference);
    $this->actingAs($admin)->get(route('admin.dashboard', ['bq' => '%']))->assertSee('No booking matches these filters.');
});

it('opens the Bookings tab after a search, and ignores malformed values', function () {
    $admin = deskAdmin();

    $this->actingAs($admin)->get(route('admin.dashboard', ['bq' => 'x']))
        ->assertSee('<span hidden data-admin-start-tab="bookings"></span>', false);

    $this->actingAs($admin)->get('/admin?bq[]=x&bstatus[]=all&dfilter[]=past&ditinerary[]=x')->assertOk();
});

it('pages the bookings fifteen at a time', function () {
    Booking::factory()->count(17)->create();

    $this->actingAs(deskAdmin())->get(route('admin.dashboard', ['tab' => 'bookings']))->assertSee('Page 1 of 2');
    $this->actingAs(deskAdmin())->get(route('admin.dashboard', ['bookings_page' => 2]))
        ->assertSee('Page 2 of 2')
        ->assertSee('<span hidden data-admin-start-tab="bookings"></span>', false);
});

// ---- one booking -------------------------------------------------------------------------------

it('shows everything about a booking, including its history', function () {
    $booking = deskBooking(Booking::STATUS_PENDING, ['name' => 'Ana Reyes', 'email' => 'ana@example.com', 'confirmed_at' => now()]);
    $booking->record('booked');
    $booking->record('email_confirmed');

    $this->actingAs(deskAdmin())->get(route('admin.bookings.show', $booking))
        ->assertOk()
        ->assertSee($booking->reference)
        ->assertSee('Ana Reyes')
        ->assertSee('ana@example.com')
        ->assertSee('Waiting for the Director')
        ->assertSee('25,000')
        ->assertSee('Confirm booking')
        ->assertSee('Booking made')
        ->assertSee('Traveller confirmed their email');
});

it('offers only the actions that fit the status', function (string $status, array $see, array $dontSee) {
    $booking = deskBooking($status, ['cancellation_reason' => $status === 'cancellation_requested' ? 'Dates changed.' : null]);

    $page = $this->actingAs(deskAdmin())->get(route('admin.bookings.show', $booking))->assertOk();

    foreach ($see as $text) {
        $page->assertSee($text);
    }
    foreach ($dontSee as $text) {
        $page->assertDontSee($text);
    }
})->with([
    'pending' => [Booking::STATUS_PENDING, ['Confirm booking', 'Cancel booking'], ['Approve cancellation']],
    'confirmed' => [Booking::STATUS_CONFIRMED, ['Cancel booking'], ['Confirm this booking', 'Approve cancellation']],
    'cancellation requested' => [Booking::STATUS_CANCELLATION_REQUESTED, ['Approve cancellation', 'Decline cancellation', 'Dates changed.'], ['Confirm this booking']],
    'cancelled' => [Booking::STATUS_CANCELLED, ['this booking is cancelled'], ['Confirm this booking', 'Cancel booking']],
]);

it('lists only departures of the same itinerary that have room as places to move a booking', function () {
    $current = makeDeparture(['seats' => 10]);
    $booking = deskBooking(Booking::STATUS_CONFIRMED, [], $current);
    $roomy = Departure::factory()->create(['itinerary_id' => $current->itinerary_id, 'departs_on' => BusinessDate::today()->addDays(40)->toDateString(), 'seats' => 10]);
    $tooSmall = Departure::factory()->create(['itinerary_id' => $current->itinerary_id, 'departs_on' => BusinessDate::today()->addDays(50)->toDateString(), 'seats' => 1]);
    $closed = Departure::factory()->closed()->create(['itinerary_id' => $current->itinerary_id, 'departs_on' => BusinessDate::today()->addDays(60)->toDateString()]);
    $elsewhere = makeDeparture(['departs_on' => BusinessDate::today()->addDays(70)->toDateString()]);

    $html = $this->actingAs(deskAdmin())->get(route('admin.bookings.show', $booking))->assertOk()->getContent();

    expect($html)->toContain('value="'.$roomy->id.'"')
        ->and($html)->not->toContain('value="'.$tooSmall->id.'"')
        ->and($html)->not->toContain('value="'.$closed->id.'"')
        ->and($html)->not->toContain('value="'.$elsewhere->id.'"')
        ->and($html)->not->toContain('value="'.$current->id.'"');
});

// ---- the Director confirms ---------------------------------------------------------------------

it('confirms a pending booking, records who did it, and emails the traveller', function () {
    Mail::fake();
    $admin = deskAdmin();
    $booking = deskBooking(Booking::STATUS_PENDING);

    $this->actingAs($admin)->post(route('admin.bookings.confirm', $booking))
        ->assertRedirect(route('admin.bookings.show', $booking))
        ->assertSessionHas('admin_status', fn ($message) => str_contains($message, 'Booking confirmed.') && str_contains($message, 'emailed'));

    $booking->refresh();

    expect($booking->status)->toBe(Booking::STATUS_CONFIRMED)
        ->and($booking->confirmed_by)->toBe($admin->id)
        ->and($booking->events()->where('event_type', 'confirmed')->where('user_id', $admin->id)->exists())->toBeTrue();
    Mail::assertSent(BookingDecisionMail::class, sentDecision('confirmed', $booking));
});

it('refuses to confirm a booking that is not waiting for confirmation', function (string $status) {
    Mail::fake();
    $booking = deskBooking($status);

    $this->actingAs(deskAdmin())->post(route('admin.bookings.confirm', $booking))->assertSessionHas('admin_error');

    expect($booking->fresh()->status)->toBe($status);
    Mail::assertNothingSent();
})->with([Booking::STATUS_UNVERIFIED, Booking::STATUS_CONFIRMED, Booking::STATUS_CANCELLED]);

it('keeps the decision and says so when the email to the traveller fails', function () {
    Mail::shouldReceive('to')->once()->andThrow(new RuntimeException('mail server is down'));
    $booking = deskBooking(Booking::STATUS_PENDING);

    $this->actingAs(deskAdmin())->post(route('admin.bookings.confirm', $booking))
        ->assertSessionHas('admin_status', fn ($message) => str_contains($message, 'could not be sent'));

    expect($booking->fresh()->status)->toBe(Booking::STATUS_CONFIRMED);
});

// ---- cancellation requests ---------------------------------------------------------------------

it('approves a cancellation request, frees the seats and emails the traveller with the note', function () {
    Mail::fake();
    $departure = makeDeparture(['seats' => 10]);
    $booking = deskBooking(Booking::STATUS_CONFIRMED, [], $departure);
    $booking->requestCancellation('Our trip dates changed.');

    $this->actingAs(deskAdmin())
        ->post(route('admin.bookings.approve-cancellation', $booking), ['note' => 'Sorry to see you go.'])
        ->assertRedirect(route('admin.bookings.show', $booking));

    expect($booking->fresh()->status)->toBe(Booking::STATUS_CANCELLED)
        ->and($departure->seatsTaken())->toBe(0);
    Mail::assertSent(BookingDecisionMail::class, fn ($mail) => $mail->kind === 'cancellation_approved' && $mail->note === 'Sorry to see you go.' && $mail->hasTo($booking->email));
});

it('declines a cancellation request and puts the booking back as it was', function () {
    Mail::fake();
    $booking = deskBooking(Booking::STATUS_CONFIRMED);
    $booking->requestCancellation('Our trip dates changed.');

    $this->actingAs(deskAdmin())
        ->post(route('admin.bookings.decline-cancellation', $booking), ['note' => 'Too close to the departure.'])
        ->assertSessionHas('admin_status');

    expect($booking->fresh()->status)->toBe(Booking::STATUS_CONFIRMED)
        ->and($booking->fresh()->cancellation_decision)->toBe('rejected');
    Mail::assertSent(BookingDecisionMail::class, fn ($mail) => $mail->kind === 'cancellation_declined' && $mail->note === 'Too close to the departure.');
});

it('has nothing to approve or decline when there is no request', function () {
    Mail::fake();
    $booking = deskBooking(Booking::STATUS_CONFIRMED);
    $admin = deskAdmin();

    $this->actingAs($admin)->post(route('admin.bookings.approve-cancellation', $booking))->assertSessionHas('admin_error');
    $this->actingAs($admin)->post(route('admin.bookings.decline-cancellation', $booking))->assertSessionHas('admin_error');

    expect($booking->fresh()->status)->toBe(Booking::STATUS_CONFIRMED);
    Mail::assertNothingSent();
});

// ---- the Director cancels ----------------------------------------------------------------------

it('lets the Director cancel a booking, with a reason the traveller receives', function (string $status) {
    Mail::fake();
    $departure = makeDeparture(['seats' => 10]);
    $booking = deskBooking($status, [], $departure);

    $this->actingAs(deskAdmin())->post(route('admin.bookings.cancel', $booking), ['note' => 'The guide is unavailable.'])->assertSessionHas('admin_status');

    expect($booking->fresh()->status)->toBe(Booking::STATUS_CANCELLED)
        ->and($booking->fresh()->events()->where('event_type', 'cancelled')->exists())->toBeTrue()
        ->and($departure->seatsTaken())->toBe(0);
    Mail::assertSent(BookingDecisionMail::class, fn ($mail) => $mail->kind === 'cancelled' && $mail->note === 'The guide is unavailable.');
})->with([Booking::STATUS_PENDING, Booking::STATUS_CONFIRMED, Booking::STATUS_CANCELLATION_REQUESTED]);

it('cannot cancel what is already cancelled or still waiting for the email', function (string $status) {
    Mail::fake();
    $booking = deskBooking($status);

    $this->actingAs(deskAdmin())->post(route('admin.bookings.cancel', $booking))->assertSessionHas('admin_error');

    expect($booking->fresh()->status)->toBe($status);
    Mail::assertNothingSent();
})->with([Booking::STATUS_CANCELLED, Booking::STATUS_UNVERIFIED]);

it('refuses a note that is too long or has control characters', function (string $note) {
    Mail::fake();
    $booking = deskBooking(Booking::STATUS_PENDING);

    $this->actingAs(deskAdmin())->post(route('admin.bookings.cancel', $booking), ['note' => $note])->assertSessionHasErrors('note');

    expect($booking->fresh()->status)->toBe(Booking::STATUS_PENDING);
    Mail::assertNothingSent();
})->with(['too long' => [str_repeat('a', 501)], 'control character' => ["Please\x07 cancel"]]);

// ---- moving a booking --------------------------------------------------------------------------

it('moves a booking to another departure, freeing the old seats and emailing the new dates', function () {
    Mail::fake();
    $from = makeDeparture(['seats' => 10]);
    $to = Departure::factory()->create(['itinerary_id' => $from->itinerary_id, 'departs_on' => BusinessDate::today()->addDays(40)->toDateString(), 'seats' => 10]);
    $booking = deskBooking(Booking::STATUS_CONFIRMED, [], $from);
    $admin = deskAdmin();

    $this->actingAs($admin)->post(route('admin.bookings.reschedule', $booking), ['departure_id' => $to->id, 'note' => 'Better weather.'])
        ->assertRedirect(route('admin.bookings.show', $booking))
        ->assertSessionHas('admin_status');

    $booking->refresh();

    expect($booking->departure_id)->toBe($to->id)
        ->and($booking->check_in)->toBe($to->departs_on)
        ->and($booking->check_out)->toBe($to->endsOn())
        ->and($booking->status)->toBe(Booking::STATUS_CONFIRMED)
        ->and($from->seatsTaken())->toBe(0)
        ->and($to->seatsTaken())->toBe(2)
        ->and($booking->events()->where('event_type', 'rescheduled')->where('user_id', $admin->id)->exists())->toBeTrue();
    Mail::assertSent(BookingDecisionMail::class, fn ($mail) => $mail->kind === 'rescheduled' && $mail->note === 'Better weather.');
});

it('refuses to move a booking to a departure that cannot take it', function (string $case) {
    Mail::fake();
    $from = makeDeparture(['seats' => 10]);
    $booking = deskBooking(Booking::STATUS_CONFIRMED, [], $from);
    $other = fn (array $attributes) => Departure::factory()->create(array_merge([
        'itinerary_id' => $from->itinerary_id, 'departs_on' => BusinessDate::today()->addDays(45)->toDateString(), 'seats' => 10,
    ], $attributes));

    $target = match ($case) {
        'full' => tap($other(['seats' => 3]), fn ($departure) => Booking::factory()->forDeparture($departure, 2)->create()),
        'closed' => $other(['status' => Departure::STATUS_CLOSED]),
        'cancelled' => $other(['status' => Departure::STATUS_CANCELLED]),
        'another itinerary' => makeDeparture(),
        'the same departure' => $from,
        'already started' => $other(['departs_on' => BusinessDate::today()->subDays(2)->toDateString()]),
    };

    $this->actingAs(deskAdmin())->post(route('admin.bookings.reschedule', $booking), ['departure_id' => $target->id])->assertSessionHas('admin_error');

    expect($booking->fresh()->departure_id)->toBe($from->id);
    Mail::assertNothingSent();
})->with(['full', 'closed', 'cancelled', 'another itinerary', 'the same departure', 'already started']);

it('cannot move a custom route, a cancelled booking, or an unknown departure', function (string $case) {
    Mail::fake();
    $target = makeDeparture();

    $booking = match ($case) {
        'custom' => Booking::factory()->status(Booking::STATUS_PENDING)->create(['is_custom' => true]),
        'cancelled' => deskBooking(Booking::STATUS_CANCELLED, [], makeDeparture()),
        'unknown departure' => deskBooking(Booking::STATUS_PENDING),
    };
    $id = $case === 'unknown departure' ? 999999 : $target->id;

    $this->actingAs(deskAdmin())->post(route('admin.bookings.reschedule', $booking), ['departure_id' => $id])->assertSessionHas('admin_error');

    Mail::assertNothingSent();
})->with(['custom', 'cancelled', 'unknown departure']);

it('needs a departure to move a booking to', function () {
    $booking = deskBooking(Booking::STATUS_PENDING);

    $this->actingAs(deskAdmin())->post(route('admin.bookings.reschedule', $booking), [])->assertSessionHasErrors('departure_id');
});

// ---- the email ---------------------------------------------------------------------------------

it('words each decision email for the traveller', function (string $kind, string $phrase) {
    $booking = deskBooking(Booking::STATUS_CONFIRMED, ['name' => 'Ana Reyes']);

    (new BookingDecisionMail($booking, $kind, 'Because of the weather.'))
        ->assertSeeInText('Hello Ana Reyes')
        ->assertSeeInText($phrase)
        ->assertSeeInText('Because of the weather.')
        ->assertSeeInText($booking->reference)
        ->assertSeeInText('PHP 25,000');
})->with([
    ['confirmed', 'the Director has confirmed your booking'],
    ['cancellation_approved', 'approved your request to cancel'],
    ['cancellation_declined', 'could not approve your request to cancel'],
    ['cancelled', 'has been cancelled by the Director'],
    ['rescheduled', 'moved to another departure'],
]);

it('puts the decision in the subject line', function () {
    $booking = deskBooking(Booking::STATUS_CONFIRMED);

    (new BookingDecisionMail($booking, 'confirmed'))->assertHasSubject('Your booking '.$booking->reference.' is confirmed');
    (new BookingDecisionMail($booking, 'rescheduled'))->assertHasSubject('Your booking '.$booking->reference.' has new dates');
});
