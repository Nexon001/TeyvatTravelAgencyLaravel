<?php

use App\Models\Booking;
use App\Models\BookingEvent;
use App\Models\Customer;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

/** A customer account with its traveller profile. */
function travellerAccount(string $email = 'ana@example.com', string $name = 'Ana Reyes'): Customer
{
    $user = User::factory()->create([
        'name' => $name,
        'email' => $email,
        'password' => Hash::make('right-pass-1'),
    ]);
    $user->forceFill(['role' => 'customer'])->save();

    return Customer::factory()->create([
        'user_id' => $user->id,
        'first_name' => explode(' ', $name)[0],
        'last_name' => explode(' ', $name, 2)[1] ?? null,
        'email' => $email,
    ]);
}

function ownBooking(Customer $customer, array $state = []): Booking
{
    return Booking::factory()->create(array_merge(['customer_id' => $customer->id, 'nation' => 'liyue', 'itinerary_title' => 'Harbour and Lanterns'], $state));
}

// ---------- access ----------

it('sends visitors who are not logged in away from the dashboard', function () {
    foreach (['account.dashboard', 'account.bookings', 'account.profile'] as $route) {
        $this->get(route($route))->assertRedirect(route('login'));
    }
});

it('sends an administrator to the admin dashboard instead', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['role' => 'admin'])->save();

    $this->actingAs($admin)->get(route('account.dashboard'))->assertRedirect(route('admin.dashboard'));
});

it('shows a dashboard link in the menu for customers only', function () {
    $this->actingAs(travellerAccount()->user)->get(route('home'))->assertSee('My dashboard');

    $admin = User::factory()->create();
    $admin->forceFill(['role' => 'admin'])->save();
    $this->actingAs($admin)->get(route('home'))->assertDontSee('My dashboard');
});

// ---------- overview ----------

it('greets the customer and shows an empty state when there are no bookings', function () {
    $this->actingAs(travellerAccount()->user)
        ->get(route('account.dashboard'))
        ->assertOk()
        ->assertSee('Welcome back, Ana')
        ->assertSee('No trip booked yet');
});

it('shows the next upcoming trip as a ticket and counts the rest', function () {
    $customer = travellerAccount();
    $soon = ownBooking($customer, ['reference' => 'TTS-SOON01'] + Booking::factory()->stay(CarbonImmutable::today()->addDays(5)->toDateString(), 3)->make()->getAttributes());
    ownBooking($customer, ['reference' => 'TTS-LATER1'] + Booking::factory()->stay(CarbonImmutable::today()->addDays(30)->toDateString(), 2)->make()->getAttributes());
    ownBooking($customer, ['status' => 'cancelled']);

    $this->actingAs($customer->user)
        ->get(route('account.dashboard'))
        ->assertOk()
        ->assertSee('TTS-SOON01')
        ->assertSee('Starts in 5 days')
        ->assertSee('Liyue');
});

it('derives a "Completed" label for stays that are over', function () {
    $customer = travellerAccount();
    $past = ownBooking($customer, Booking::factory()->stay(CarbonImmutable::today()->subDays(20)->toDateString(), 3)->make()->getAttributes());

    expect($past->statusLabel())->toBe('Completed');
});

// ---------- FR-23 my bookings ----------

it('lists only the customer\'s own bookings', function () {
    $ana = travellerAccount();
    $ben = travellerAccount('ben@example.com', 'Ben Cruz');
    ownBooking($ana, ['reference' => 'TTS-ANA001']);
    ownBooking($ben, ['reference' => 'TTS-BEN001']);
    Booking::factory()->create(['reference' => 'TTS-GUEST1', 'customer_id' => null, 'email' => 'ana@example.com']);

    $this->actingAs($ana->user)
        ->get(route('account.bookings', ['show' => 'all']))
        ->assertOk()
        ->assertSee('TTS-ANA001')
        ->assertDontSee('TTS-BEN001')
        ->assertDontSee('TTS-GUEST1');
});

it('filters the list by upcoming, past and cancelled', function () {
    $c = travellerAccount();
    ownBooking($c, ['reference' => 'TTS-UPCOM1'] + Booking::factory()->stay(CarbonImmutable::today()->addDays(8)->toDateString(), 2)->make()->getAttributes());
    ownBooking($c, ['reference' => 'TTS-PAST01'] + Booking::factory()->stay(CarbonImmutable::today()->subDays(30)->toDateString(), 2)->make()->getAttributes());
    ownBooking($c, ['reference' => 'TTS-CANC01', 'status' => 'cancelled']);

    $this->actingAs($c->user)->get(route('account.bookings'))
        ->assertSee('TTS-UPCOM1')->assertDontSee('TTS-PAST01')->assertDontSee('TTS-CANC01');

    $this->actingAs($c->user)->get(route('account.bookings', ['show' => 'past']))
        ->assertSee('TTS-PAST01')->assertDontSee('TTS-UPCOM1');

    $this->actingAs($c->user)->get(route('account.bookings', ['show' => 'cancelled']))
        ->assertSee('TTS-CANC01')->assertDontSee('TTS-UPCOM1');
});

it('shows a booking with its history', function () {
    $c = travellerAccount();
    $booking = ownBooking($c, ['reference' => 'TTS-SHOW01']);
    $booking->events()->create(['type' => 'booked', 'note' => 'Ready-made package: confirmed automatically.']);

    $this->actingAs($c->user)->get(route('account.bookings.show', 'TTS-SHOW01'))
        ->assertOk()
        ->assertSee('Booking received')
        ->assertSee('Ready-made package: confirmed automatically.');
});

it('shows a history entry for bookings made before history was kept', function () {
    $c = travellerAccount();
    ownBooking($c, ['reference' => 'TTS-OLD001']);

    $this->actingAs($c->user)->get(route('account.bookings.show', 'TTS-OLD001'))->assertOk()->assertSee('Booking received');
});

it('gives a 404 for another traveller\'s booking and for a guest booking', function () {
    $ana = travellerAccount();
    $ben = travellerAccount('ben@example.com', 'Ben Cruz');
    ownBooking($ben, ['reference' => 'TTS-BEN002']);
    Booking::factory()->create(['reference' => 'TTS-GUEST2', 'customer_id' => null]);

    $this->actingAs($ana->user)->get(route('account.bookings.show', 'TTS-BEN002'))->assertNotFound();
    $this->actingAs($ana->user)->get(route('account.bookings.show', 'TTS-GUEST2'))->assertNotFound();
});

it('escapes booking text on the dashboard', function () {
    $c = travellerAccount();
    ownBooking($c, ['reference' => 'TTS-XSS001', 'name' => '<script>alert(1)</script>']);

    $this->actingAs($c->user)->get(route('account.bookings.show', 'TTS-XSS001'))
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertSee('&lt;script&gt;', false);
});

// ---------- FR-24 cancel ----------

it('cancels a pending booking, frees its slot and logs the event', function () {
    $c = travellerAccount();
    $booking = ownBooking($c, ['reference' => 'TTS-CANCEL', 'status' => 'pending', 'is_custom' => true]
        + Booking::factory()->stay(CarbonImmutable::today()->addDays(10)->toDateString(), 3)->make()->getAttributes());

    $this->actingAs($c->user)
        ->post(route('account.bookings.cancel', 'TTS-CANCEL'), ['reason' => 'Plans changed'])
        ->assertRedirect(route('account.bookings.show', 'TTS-CANCEL'))
        ->assertSessionHas('account_status');

    expect($booking->fresh()->status)->toBe('cancelled')
        ->and(Booking::query()->active()->whereKey($booking->id)->exists())->toBeFalse();

    $event = BookingEvent::query()->where('booking_id', $booking->id)->sole();
    expect($event->type)->toBe('cancelled')
        ->and($event->note)->toBe('Plans changed')
        ->and($event->user_id)->toBe($c->user_id);
});

it('offers the cancel button only while the booking is cancellable', function () {
    $c = travellerAccount();
    $future = Booking::factory()->stay(CarbonImmutable::today()->addDays(10)->toDateString(), 3)->make()->getAttributes();
    ownBooking($c, ['reference' => 'TTS-PEND01', 'status' => 'pending'] + $future);
    ownBooking($c, ['reference' => 'TTS-CONF01', 'status' => 'confirmed'] + $future);

    $this->actingAs($c->user)->get(route('account.bookings.show', 'TTS-PEND01'))->assertSee('Cancel this booking');
    $this->actingAs($c->user)->get(route('account.bookings.show', 'TTS-CONF01'))
        ->assertDontSee('Cancel this booking')
        ->assertSee('already confirmed');
});

it('refuses to cancel a confirmed booking and leaves it untouched', function () {
    $c = travellerAccount();
    $booking = ownBooking($c, ['reference' => 'TTS-CONF02', 'status' => 'confirmed']
        + Booking::factory()->stay(CarbonImmutable::today()->addDays(10)->toDateString(), 3)->make()->getAttributes());

    $this->actingAs($c->user)->post(route('account.bookings.cancel', 'TTS-CONF02'))
        ->assertRedirect(route('account.bookings.show', 'TTS-CONF02'))
        ->assertSessionHas('account_error');

    expect($booking->fresh()->status)->toBe('confirmed')->and($booking->events()->count())->toBe(0);
});

it('lets the desk allow online cancelling of confirmed bookings through config', function () {
    config(['booking.customer_cancel_statuses' => ['pending', 'confirmed']]);
    $c = travellerAccount();
    $booking = ownBooking($c, ['reference' => 'TTS-CONF03', 'status' => 'confirmed']
        + Booking::factory()->stay(CarbonImmutable::today()->addDays(10)->toDateString(), 3)->make()->getAttributes());

    $this->actingAs($c->user)->post(route('account.bookings.cancel', 'TTS-CONF03'))->assertSessionHas('account_status');

    expect($booking->fresh()->status)->toBe('cancelled');
});

it('does not cancel a pending booking whose stay has already started', function () {
    $c = travellerAccount();
    $booking = ownBooking($c, ['reference' => 'TTS-LATE01', 'status' => 'pending']
        + Booking::factory()->stay(CarbonImmutable::today()->toDateString(), 3)->make()->getAttributes());

    $this->actingAs($c->user)->post(route('account.bookings.cancel', 'TTS-LATE01'))->assertSessionHas('account_error');

    expect($booking->fresh()->status)->toBe('pending');
});

it('cannot cancel twice and logs one event only', function () {
    $c = travellerAccount();
    $booking = ownBooking($c, ['reference' => 'TTS-TWICE1', 'status' => 'pending']
        + Booking::factory()->stay(CarbonImmutable::today()->addDays(10)->toDateString(), 3)->make()->getAttributes());

    $this->actingAs($c->user)->post(route('account.bookings.cancel', 'TTS-TWICE1'));
    $this->actingAs($c->user)->post(route('account.bookings.cancel', 'TTS-TWICE1'))->assertSessionHas('account_error');

    expect($booking->events()->where('type', 'cancelled')->count())->toBe(1);
});

it('cannot cancel another traveller\'s booking', function () {
    $ana = travellerAccount();
    $ben = travellerAccount('ben@example.com', 'Ben Cruz');
    $booking = ownBooking($ben, ['reference' => 'TTS-BEN003', 'status' => 'pending']
        + Booking::factory()->stay(CarbonImmutable::today()->addDays(10)->toDateString(), 3)->make()->getAttributes());

    $this->actingAs($ana->user)->post(route('account.bookings.cancel', 'TTS-BEN003'))->assertNotFound();

    expect($booking->fresh()->status)->toBe('pending');
});

// ---------- bookings are linked to the account ----------

function dashboardBookingPayload(array $overrides = []): array
{
    return array_merge([
        'name' => 'Ana Reyes',
        'email' => 'ana@example.com',
        'phone' => '+63 917 123 4567',
        'nation' => 'mondstadt',
        'itinerary' => 'custom',
        'check_in' => CarbonImmutable::today()->addDays(12)->toDateString(),
        'days' => 3,
    ], $overrides);
}

it('links a booking made while logged in to the customer and starts its history', function () {
    $c = travellerAccount();

    $this->actingAs($c->user)->postJson(route('booking.store'), dashboardBookingPayload())->assertCreated();

    $booking = Booking::sole();
    expect($booking->customer_id)->toBe($c->id)
        ->and($booking->events()->sole()->type)->toBe('booked')
        ->and($booking->events()->sole()->user_id)->toBe($c->user_id);
});

it('keeps a guest booking unlinked', function () {
    $this->postJson(route('booking.store'), dashboardBookingPayload())->assertCreated();

    $booking = Booking::sole();
    expect($booking->customer_id)->toBeNull()->and($booking->events()->sole()->user_id)->toBeNull();
});

it('does not link a guest booking to an account that has the same email', function () {
    $c = travellerAccount('ana@example.com');

    $this->postJson(route('booking.store'), dashboardBookingPayload(['email' => 'ana@example.com']))->assertCreated();

    expect(Booking::sole()->customer_id)->toBeNull();
    $this->actingAs($c->user)->get(route('account.bookings', ['show' => 'all']))->assertDontSee(Booking::sole()->reference);
});

it('fills the booking form with the customer\'s details', function () {
    $c = travellerAccount();
    $c->update(['phone' => '+63 917 555 0101']);

    $this->actingAs($c->user)->get(route('booking'))
        ->assertOk()
        ->assertSee('value="Ana Reyes"', false)
        ->assertSee('value="ana@example.com"', false)
        ->assertSee('value="+63 917 555 0101"', false);
});

it('creates the traveller profile when someone registers', function () {
    $this->postJson(route('register.store'), [
        'name' => 'Maria Clara Santos',
        'email' => 'maria@example.com',
        'password' => 'long-secret-1',
        'password_confirmation' => 'long-secret-1',
    ])->assertOk();

    $customer = User::where('email', 'maria@example.com')->firstOrFail()->customer;
    expect($customer->first_name)->toBe('Maria')->and($customer->last_name)->toBe('Clara Santos')->and($customer->email)->toBe('maria@example.com');
});

it('makes the profile on first visit for an account that does not have one', function () {
    $user = User::factory()->create(['name' => 'Old Account']);
    $user->forceFill(['role' => 'customer'])->save();

    $this->actingAs($user)->get(route('account.dashboard'))->assertOk()->assertSee('Welcome back, Old');

    expect($user->fresh()->customer->last_name)->toBe('Account');
});

// ---------- profile ----------

it('saves the name and phone to the account and the traveller profile', function () {
    $c = travellerAccount();

    $this->actingAs($c->user)->patch(route('account.profile.update'), ['name' => 'Ana Maria Reyes', 'phone' => '+63 917 222 3333'])
        ->assertRedirect(route('account.profile'))
        ->assertSessionHas('account_status');

    expect($c->user->fresh()->name)->toBe('Ana Maria Reyes')
        ->and($c->fresh()->first_name)->toBe('Ana')
        ->and($c->fresh()->last_name)->toBe('Maria Reyes')
        ->and($c->fresh()->phone)->toBe('+63 917 222 3333');
});

it('validates the profile and never changes the login email', function () {
    $c = travellerAccount();

    $this->actingAs($c->user)->patch(route('account.profile.update'), ['name' => '', 'phone' => 'call me'])
        ->assertSessionHasErrors(['name', 'phone']);

    $this->actingAs($c->user)->patch(route('account.profile.update'), ['name' => 'Ana R', 'email' => 'hacker@example.com', 'role' => 'admin']);

    expect($c->user->fresh()->email)->toBe('ana@example.com')->and($c->user->fresh()->role)->toBe('customer');
});

// ---------- FR-02 change password ----------

it('changes the password when the current one is right', function () {
    $c = travellerAccount();

    $this->actingAs($c->user)->put(route('account.profile.password'), [
        'current_password' => 'right-pass-1',
        'password' => 'brand-new-pass-2',
        'password_confirmation' => 'brand-new-pass-2',
    ])->assertRedirect(route('account.profile'))->assertSessionHas('account_status');

    $fresh = $c->user->fresh();
    expect(Hash::check('brand-new-pass-2', $fresh->password))->toBeTrue()
        ->and(Hash::check('right-pass-1', $fresh->password))->toBeFalse();
});

it('lets the customer log in with the new password and not the old one', function () {
    $c = travellerAccount();
    $this->actingAs($c->user)->put(route('account.profile.password'), [
        'current_password' => 'right-pass-1', 'password' => 'brand-new-pass-2', 'password_confirmation' => 'brand-new-pass-2',
    ]);
    auth()->logout();

    $this->postJson(route('login.store'), ['email' => 'ana@example.com', 'password' => 'right-pass-1'])->assertUnprocessable();
    $this->postJson(route('login.store'), ['email' => 'ana@example.com', 'password' => 'brand-new-pass-2'])->assertOk();
});

it('rejects a wrong current password, a weak or unconfirmed new one, and a reused one', function () {
    $c = travellerAccount();
    $this->actingAs($c->user);

    $this->put(route('account.profile.password'), ['current_password' => 'nope', 'password' => 'brand-new-pass-2', 'password_confirmation' => 'brand-new-pass-2'])
        ->assertSessionHasErrors('current_password', errorBag: 'password');
    $this->put(route('account.profile.password'), ['current_password' => 'right-pass-1', 'password' => 'short', 'password_confirmation' => 'short'])
        ->assertSessionHasErrors('password', errorBag: 'password');
    $this->put(route('account.profile.password'), ['current_password' => 'right-pass-1', 'password' => 'brand-new-pass-2', 'password_confirmation' => 'different-3'])
        ->assertSessionHasErrors('password', errorBag: 'password');
    $this->put(route('account.profile.password'), ['current_password' => 'right-pass-1', 'password' => 'right-pass-1', 'password_confirmation' => 'right-pass-1'])
        ->assertSessionHasErrors('password', errorBag: 'password');

    expect(Hash::check('right-pass-1', $c->user->fresh()->password))->toBeTrue();
});

it('keeps the account pages out of search engines and the browser cache', function () {
    $response = $this->actingAs(travellerAccount()->user)->get(route('account.dashboard'));

    $response->assertSee('name="robots" content="noindex, nofollow"', false);
    expect($response->headers->get('Cache-Control'))->toContain('no-store');
});
