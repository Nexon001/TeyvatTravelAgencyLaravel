<?php

use App\Mail\BookingDecisionMail;
use App\Models\Booking;
use App\Models\Departure;
use App\Models\Itinerary;
use App\Models\User;
use App\Support\BusinessDate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

function dayFromNow(int $days): string
{
    return BusinessDate::today()->addDays($days)->toDateString();
}

/** A departure that is past its booking cutoff with only 1 of the 3 travellers it needs. */
function shortDeparture(string $title = 'Short Of Travellers'): Departure
{
    $departure = makeDeparture(['departs_on' => dayFromNow(5), 'cutoff_days' => 7, 'min_travelers' => 3, 'seats' => 10], ['title' => $title]);
    Booking::factory()->forDeparture($departure, 1)->create();

    return $departure;
}

function newDeparturePayload(Itinerary $itinerary, array $overrides = []): array
{
    return array_merge([
        'itinerary_id' => $itinerary->id,
        'departs_on' => dayFromNow(60),
        'seats' => 8,
        'min_travelers' => 3,
        'cutoff_days' => 5,
    ], $overrides);
}

// ---- who can use it ----------------------------------------------------------------------------

it('keeps guests and customers away from departure management', function () {
    $departure = makeDeparture();
    $customer = User::factory()->create();

    $this->get(route('admin.departures.show', $departure))->assertRedirect();
    $this->actingAs($customer)->get(route('admin.departures.show', $departure))->assertForbidden();
    $this->actingAs($customer)->post(route('admin.departures.cancel', $departure), ['confirm' => 1])->assertForbidden();
    $this->actingAs($customer)->post(route('admin.departures.store'), newDeparturePayload($departure->itinerary))->assertForbidden();

    expect($departure->fresh()->status)->toBe(Departure::STATUS_OPEN)
        ->and(Departure::count())->toBe(1);
});

// ---- the Departures tab ------------------------------------------------------------------------

it('lists what is coming up with seats and how close each departure is to running', function () {
    makeDeparture(['seats' => 10, 'min_travelers' => 4], ['title' => 'Needs Travellers']);
    $running = makeDeparture(['seats' => 10, 'min_travelers' => 2], ['title' => 'Will Run']);
    Booking::factory()->forDeparture($running, 3)->create();

    $this->actingAs(deskAdmin())->get(route('admin.dashboard', ['tab' => 'departures']))
        ->assertOk()
        ->assertSee('Needs Travellers')
        ->assertSee('Needs 4 more')
        ->assertSee('Will Run')
        ->assertSee('3 / 10')
        ->assertSee('Will run');
});

it('flags a departure that closed to bookings short of its minimum group', function () {
    $short = shortDeparture('Short Of Travellers');
    makeDeparture(['min_travelers' => 2], ['title' => 'Comfortably Far Away']);

    $admin = deskAdmin();

    $this->actingAs($admin)->get(route('admin.dashboard', ['dfilter' => 'attention']))
        ->assertSee('Short Of Travellers')
        ->assertSee('Needs your decision')
        ->assertSee('2 short of 3')
        ->assertViewHas('departures', fn ($rows) => $rows->count() === 1 && $rows->first()->is($short));

    $this->actingAs($admin)->get(route('admin.dashboard'))
        ->assertSee('<span class="admin-tab__badge">1</span>', false)
        ->assertSee('1 departure needs your decision');
});

it('filters departures by what they are and by itinerary', function () {
    $open = makeDeparture([], ['title' => 'Open One']);
    $closed = makeDeparture(['status' => Departure::STATUS_CLOSED], ['title' => 'Closed One']);
    $cancelled = makeDeparture(['status' => Departure::STATUS_CANCELLED], ['title' => 'Cancelled One']);
    $past = makeDeparture(['departs_on' => dayFromNow(-4)], ['title' => 'Past One']);
    $admin = deskAdmin();

    // Itinerary names also appear in the filter dropdown. Check the results collection.
    $only = fn (Departure $departure) => fn ($rows) => $rows->count() === 1 && $rows->first()->is($departure);

    $this->actingAs($admin)->get(route('admin.dashboard', ['dfilter' => 'upcoming']))
        ->assertSee('Open One')->assertSee('Closed One')
        ->assertViewHas('departures', fn ($rows) => $rows->count() === 2
            && $rows->contains($open) && $rows->contains($closed));

    $this->actingAs($admin)->get(route('admin.dashboard', ['dfilter' => 'closed']))
        ->assertSee('Closed One')->assertViewHas('departures', $only($closed));
    $this->actingAs($admin)->get(route('admin.dashboard', ['dfilter' => 'cancelled']))
        ->assertSee('Cancelled One')->assertViewHas('departures', $only($cancelled));
    $this->actingAs($admin)->get(route('admin.dashboard', ['dfilter' => 'past']))
        ->assertSee('Past One')->assertViewHas('departures', $only($past));
    $this->actingAs($admin)->get(route('admin.dashboard', ['ditinerary' => $open->itinerary->slug]))
        ->assertSee('Open One')->assertViewHas('departures', $only($open));
    $this->actingAs($admin)->get(route('admin.dashboard', ['dfilter' => 'nonsense']))
        ->assertOk()->assertViewHas('departures', fn ($rows) => $rows->contains($open));
});

it('opens the Departures tab after a filter', function () {
    $this->actingAs(deskAdmin())->get(route('admin.dashboard', ['dfilter' => 'past']))
        ->assertSee('<span hidden data-admin-start-tab="departures"></span>', false);
});

// ---- scheduling a departure --------------------------------------------------------------------

it('schedules a departure and goes back to the Departures tab', function () {
    $itinerary = Itinerary::factory()->create();

    $this->actingAs(deskAdmin())->post(route('admin.departures.store'), newDeparturePayload($itinerary))
        ->assertRedirect(route('admin.dashboard', ['tab' => 'departures']))
        ->assertSessionHas('admin_status');

    $departure = Departure::first();

    expect($departure->itinerary_id)->toBe($itinerary->id)
        ->and($departure->departs_on)->toBe(dayFromNow(60))
        ->and($departure->seats)->toBe(8)
        ->and($departure->min_travelers)->toBe(3)
        ->and($departure->cutoff_days)->toBe(5)
        ->and($departure->status)->toBe(Departure::STATUS_OPEN);
});

it('refuses a departure that does not make sense', function (array $overrides, string $field) {
    $itinerary = Itinerary::factory()->create();
    $inactive = Itinerary::factory()->inactive()->create();
    Departure::factory()->create(['itinerary_id' => $itinerary->id, 'departs_on' => dayFromNow(90)]);

    $dates = [
        'YESTERDAY' => dayFromNow(-1),
        'FAR' => BusinessDate::today()->addYears(2)->addDays(2)->toDateString(),
        'DUPLICATE' => dayFromNow(90),
    ];
    $overrides = array_map(fn ($value) => $value === '{inactive}' ? $inactive->id : ($dates[$value] ?? $value), $overrides);

    $this->actingAs(deskAdmin())->post(route('admin.departures.store'), newDeparturePayload($itinerary, $overrides))
        ->assertSessionHasErrors($field);

    expect(Departure::count())->toBe(1);
})->with([
    'no itinerary' => [['itinerary_id' => null], 'itinerary_id'],
    'unknown itinerary' => [['itinerary_id' => 999999], 'itinerary_id'],
    'itinerary switched off' => [['itinerary_id' => '{inactive}'], 'itinerary_id'],
    'a date in the past' => [['departs_on' => 'YESTERDAY'], 'departs_on'],
    'too far ahead' => [['departs_on' => 'FAR'], 'departs_on'],
    'not a date' => [['departs_on' => 'next friday'], 'departs_on'],
    'the same itinerary on the same day' => [['departs_on' => 'DUPLICATE'], 'departs_on'],
    'no seats' => [['seats' => 0], 'seats'],
    'too many seats' => [['seats' => 201], 'seats'],
    'minimum above the seats' => [['seats' => 4, 'min_travelers' => 5], 'min_travelers'],
    'minimum of zero' => [['min_travelers' => 0], 'min_travelers'],
    'cutoff too long' => [['cutoff_days' => 61], 'cutoff_days'],
    'negative cutoff' => [['cutoff_days' => -1], 'cutoff_days'],
]);

it('schedules a departure for today or two years ahead but not beyond', function () {
    $itinerary = Itinerary::factory()->create();
    $admin = deskAdmin();

    $this->actingAs($admin)->post(route('admin.departures.store'), newDeparturePayload($itinerary, ['departs_on' => dayFromNow(0)]))->assertSessionDoesntHaveErrors();
    $this->actingAs($admin)->post(route('admin.departures.store'), newDeparturePayload($itinerary, ['departs_on' => BusinessDate::today()->addYears(2)->toDateString()]))->assertSessionDoesntHaveErrors();

    expect(Departure::count())->toBe(2);
});

it('lets the same date be used by two different itineraries', function () {
    $first = Itinerary::factory()->create();
    $second = Itinerary::factory()->create();
    $admin = deskAdmin();

    $this->actingAs($admin)->post(route('admin.departures.store'), newDeparturePayload($first))->assertSessionDoesntHaveErrors();
    $this->actingAs($admin)->post(route('admin.departures.store'), newDeparturePayload($second))->assertSessionDoesntHaveErrors();

    expect(Departure::count())->toBe(2);
});

// ---- one departure -----------------------------------------------------------------------------

it('shows a departure with its travellers', function () {
    $departure = makeDeparture(['seats' => 10, 'min_travelers' => 2]);
    $booking = Booking::factory()->forDeparture($departure, 3)->create(['name' => 'Ana Reyes']);
    Booking::factory()->forDeparture($departure, 5)->status(Booking::STATUS_CANCELLED)->create(['name' => 'Gone Away']);

    $this->actingAs(deskAdmin())->get(route('admin.departures.show', $departure))
        ->assertOk()
        ->assertSee($departure->itinerary->title)
        ->assertSee('3 taken of 10')
        ->assertSee('reached, this departure will run')
        ->assertSee($booking->reference)
        ->assertSee('Ana Reyes')
        ->assertDontSee('Gone Away');
});

it('explains what to decide when a departure is short of travellers', function () {
    $departure = shortDeparture();

    $this->actingAs(deskAdmin())->get(route('admin.departures.show', $departure))
        ->assertSee('only 1 of the 3 travellers needed have booked')
        ->assertSee('Cancel this departure');
});

it('says so when nobody has booked yet', function () {
    $this->actingAs(deskAdmin())->get(route('admin.departures.show', makeDeparture()))->assertSee('Nobody has booked this departure yet.');
});

it('changes seats, minimum group and cutoff, but never below the travellers already booked', function () {
    $departure = makeDeparture(['seats' => 10, 'min_travelers' => 2, 'cutoff_days' => 7]);
    Booking::factory()->forDeparture($departure, 4)->create();
    $admin = deskAdmin();

    $this->actingAs($admin)->patch(route('admin.departures.update', $departure), ['seats' => 3, 'min_travelers' => 2, 'cutoff_days' => 7])
        ->assertSessionHasErrors(['seats' => 'There are already 4 travellers booked, so there must be at least 4 seats.']);

    $this->actingAs($admin)->patch(route('admin.departures.update', $departure), ['seats' => 6, 'min_travelers' => 7, 'cutoff_days' => 7])
        ->assertSessionHasErrors('min_travelers');

    expect($departure->fresh()->seats)->toBe(10);

    $this->actingAs($admin)->patch(route('admin.departures.update', $departure), ['seats' => 4, 'min_travelers' => 3, 'cutoff_days' => 3])
        ->assertRedirect(route('admin.departures.show', $departure))
        ->assertSessionHas('admin_status');

    expect($departure->fresh())->seats->toBe(4)->min_travelers->toBe(3)->cutoff_days->toBe(3);
});

it('closes a departure to new bookings and opens it again, without touching existing bookings', function () {
    $departure = makeDeparture();
    $booking = Booking::factory()->forDeparture($departure, 2)->create();
    $admin = deskAdmin();

    $this->actingAs($admin)->post(route('admin.departures.close', $departure))->assertSessionHas('admin_status');

    expect($departure->fresh()->status)->toBe(Departure::STATUS_CLOSED)
        ->and($departure->fresh()->isBookable())->toBeFalse()
        ->and($booking->fresh()->status)->toBe(Booking::STATUS_CONFIRMED);

    // A closed departure disappears from the public list, and cannot be closed twice.
    $this->getJson(route('booking.departures', $departure->itinerary->slug))->assertJsonCount(0, 'departures');
    $this->actingAs($admin)->post(route('admin.departures.close', $departure))->assertSessionHas('admin_error');

    $this->actingAs($admin)->post(route('admin.departures.reopen', $departure))->assertSessionHas('admin_status');

    expect($departure->fresh()->status)->toBe(Departure::STATUS_OPEN);
    $this->getJson(route('booking.departures', $departure->itinerary->slug))->assertJsonCount(1, 'departures');
    $this->actingAs($admin)->post(route('admin.departures.reopen', $departure))->assertSessionHas('admin_error');
});

// ---- cancelling a departure --------------------------------------------------------------------

it('cancels a departure with all its bookings, frees the seats and emails the travellers', function () {
    Mail::fake();
    $departure = makeDeparture(['seats' => 10]);
    $confirmed = Booking::factory()->forDeparture($departure, 2)->create();
    $pending = Booking::factory()->forDeparture($departure, 1)->status(Booking::STATUS_PENDING)->create();
    $requested = Booking::factory()->forDeparture($departure, 1)->status(Booking::STATUS_CANCELLATION_REQUESTED)->create();
    $waiting = Booking::factory()->forDeparture($departure, 1)->status(Booking::STATUS_UNVERIFIED)->create(['confirmation_expires_at' => now()->addHour()]);
    $alreadyCancelled = Booking::factory()->forDeparture($departure, 1)->status(Booking::STATUS_CANCELLED)->create();

    $this->actingAs(deskAdmin())
        ->post(route('admin.departures.cancel', $departure), ['confirm' => 1, 'note' => 'Not enough travellers.'])
        ->assertRedirect(route('admin.departures.show', $departure))
        ->assertSessionHas('admin_status', fn ($message) => str_contains($message, 'with 3 bookings') && str_contains($message, 'emailed'));

    expect($departure->fresh()->status)->toBe(Departure::STATUS_CANCELLED)
        ->and($departure->seatsTaken())->toBe(0)
        ->and($confirmed->fresh()->status)->toBe(Booking::STATUS_CANCELLED)
        ->and($pending->fresh()->status)->toBe(Booking::STATUS_CANCELLED)
        ->and($requested->fresh()->status)->toBe(Booking::STATUS_CANCELLED)
        ->and($waiting->fresh()->status)->toBe(Booking::STATUS_CANCELLED)
        ->and($confirmed->fresh()->decision_note)->toContain('Not enough travellers.');

    foreach ([$confirmed, $pending, $requested] as $booking) {
        Mail::assertSent(BookingDecisionMail::class, fn ($mail) => $mail->kind === 'cancelled' && $mail->hasTo($booking->email) && str_contains((string) $mail->note, 'The departure was cancelled.') && str_contains((string) $mail->note, 'Not enough travellers.'));
    }
    // Nobody to write to for a booking whose email was never confirmed, or one that was already cancelled.
    Mail::assertSent(BookingDecisionMail::class, 3);
});

it('needs the box ticked before it cancels a departure', function () {
    Mail::fake();
    $departure = makeDeparture();
    $booking = Booking::factory()->forDeparture($departure, 2)->create();

    $this->actingAs(deskAdmin())->post(route('admin.departures.cancel', $departure), ['note' => 'x ok'])->assertSessionHasErrors('confirm');

    expect($departure->fresh()->status)->toBe(Departure::STATUS_OPEN)
        ->and($booking->fresh()->status)->toBe(Booking::STATUS_CONFIRMED);
    Mail::assertNothingSent();
});

it('cannot cancel a departure twice', function () {
    $departure = makeDeparture(['status' => Departure::STATUS_CANCELLED]);

    $this->actingAs(deskAdmin())->post(route('admin.departures.cancel', $departure), ['confirm' => 1])->assertSessionHas('admin_error');
});

it('says how many traveller emails could not be sent when it cancels a departure', function () {
    Mail::shouldReceive('to')->twice()->andThrow(new RuntimeException('mail server is down'));
    $departure = makeDeparture();
    Booking::factory()->forDeparture($departure, 1)->create();
    Booking::factory()->forDeparture($departure, 1)->create();

    $this->actingAs(deskAdmin())->post(route('admin.departures.cancel', $departure), ['confirm' => 1])
        ->assertSessionHas('admin_status', fn ($message) => str_contains($message, '2 traveller emails could not be sent'));

    expect($departure->fresh()->status)->toBe(Departure::STATUS_CANCELLED);
});

// ---- moving everyone to another departure ------------------------------------------------------

it('moves every traveller to another departure and emails them', function () {
    Mail::fake();
    $from = makeDeparture(['seats' => 10]);
    $to = Departure::factory()->create(['itinerary_id' => $from->itinerary_id, 'departs_on' => dayFromNow(40), 'seats' => 10]);
    $one = Booking::factory()->forDeparture($from, 2)->create();
    $two = Booking::factory()->forDeparture($from, 3)->status(Booking::STATUS_PENDING)->create();
    $waiting = Booking::factory()->forDeparture($from, 1)->status(Booking::STATUS_UNVERIFIED)->create(['confirmation_expires_at' => now()->addHour()]);
    $admin = deskAdmin();

    $this->actingAs($admin)->post(route('admin.departures.move', $from), ['target_id' => $to->id, 'note' => 'Joining another group.'])
        ->assertRedirect(route('admin.departures.show', $from))
        ->assertSessionHas('admin_status', fn ($message) => str_contains($message, 'Moved 2 bookings'));

    expect($from->seatsTaken())->toBe(0)
        ->and($to->seatsTaken())->toBe(6)
        ->and($one->fresh()->departure_id)->toBe($to->id)
        ->and($one->fresh()->check_in)->toBe($to->departs_on)
        ->and($waiting->fresh()->departure_id)->toBe($to->id)
        ->and($two->fresh()->status)->toBe(Booking::STATUS_PENDING)
        ->and($one->fresh()->events()->where('event_type', 'rescheduled')->where('user_id', $admin->id)->exists())->toBeTrue();

    Mail::assertSent(BookingDecisionMail::class, 2);
    Mail::assertSent(BookingDecisionMail::class, fn ($mail) => $mail->kind === 'rescheduled' && $mail->hasTo($one->email) && $mail->note === 'Joining another group.');
});

it('moves nobody when the other departure cannot take everyone, or is not a fair target', function (string $case) {
    Mail::fake();
    $from = makeDeparture(['seats' => 10]);
    $a = Booking::factory()->forDeparture($from, 3)->create();
    $b = Booking::factory()->forDeparture($from, 3)->create();
    $other = fn (array $attributes) => Departure::factory()->create(array_merge(['itinerary_id' => $from->itinerary_id, 'departs_on' => dayFromNow(40), 'seats' => 10], $attributes));

    $target = match ($case) {
        'not enough room for all' => $other(['seats' => 5]),
        'closed' => $other(['status' => Departure::STATUS_CLOSED]),
        'cancelled' => $other(['status' => Departure::STATUS_CANCELLED]),
        'in the past' => $other(['departs_on' => dayFromNow(-3)]),
        'another itinerary' => makeDeparture(),
        'the same departure' => $from,
    };

    $this->actingAs(deskAdmin())->post(route('admin.departures.move', $from), ['target_id' => $target->id])->assertSessionHas('admin_error');

    expect($a->fresh()->departure_id)->toBe($from->id)
        ->and($b->fresh()->departure_id)->toBe($from->id);
    Mail::assertNothingSent();
})->with(['not enough room for all', 'closed', 'cancelled', 'in the past', 'another itinerary', 'the same departure']);

it('has nothing to move on an empty departure, and needs a target', function () {
    $from = makeDeparture();
    $to = Departure::factory()->create(['itinerary_id' => $from->itinerary_id, 'departs_on' => dayFromNow(40)]);
    $admin = deskAdmin();

    $this->actingAs($admin)->post(route('admin.departures.move', $from), ['target_id' => $to->id])->assertSessionHas('admin_error');
    $this->actingAs($admin)->post(route('admin.departures.move', $from), [])->assertSessionHasErrors('target_id');
    $this->actingAs($admin)->post(route('admin.departures.move', $from), ['target_id' => 999999])->assertSessionHas('admin_error');
});

it('offers only departures with room for everyone as places to move to', function () {
    $from = makeDeparture(['seats' => 10]);
    Booking::factory()->forDeparture($from, 4)->create();
    $roomy = Departure::factory()->create(['itinerary_id' => $from->itinerary_id, 'departs_on' => dayFromNow(40), 'seats' => 10]);
    $small = Departure::factory()->create(['itinerary_id' => $from->itinerary_id, 'departs_on' => dayFromNow(50), 'seats' => 3]);

    $html = $this->actingAs(deskAdmin())->get(route('admin.departures.show', $from))->assertOk()->getContent();

    expect($html)->toContain('value="'.$roomy->id.'"')->and($html)->not->toContain('value="'.$small->id.'"');
});

it('says when no other departure has room', function () {
    $from = makeDeparture(['seats' => 10]);
    Booking::factory()->forDeparture($from, 4)->create();

    $this->actingAs(deskAdmin())->get(route('admin.departures.show', $from))->assertSee('No other open departure of this itinerary has room for all 4 travellers.');
});

// ---- the rule for "needs a decision" -----------------------------------------------------------

it('only needs a decision once bookings have closed and the minimum is still not reached', function (int $daysAway, int $booked, string $status, bool $needs) {
    $departure = makeDeparture(['departs_on' => dayFromNow($daysAway), 'cutoff_days' => 7, 'min_travelers' => 3, 'status' => $status]);

    if ($booked > 0) {
        Booking::factory()->forDeparture($departure, $booked)->create();
    }

    expect($departure->needsDecision())->toBe($needs);
})->with([
    'still open for bookings' => [20, 0, 'open', false],
    'closed to bookings and short' => [5, 1, 'open', true],
    'closed to bookings but guaranteed' => [5, 3, 'open', false],
    'already departed' => [-2, 1, 'open', false],
    'shut by the Director' => [5, 1, 'closed', false],
    'cancelled' => [5, 1, 'cancelled', false],
]);
