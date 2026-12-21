<?php

use App\Models\Booking;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function portalBooking(User $user, string $status = Booking::STATUS_CONFIRMED): Booking
{
    return Booking::factory()->forDeparture(makeDeparture(), 2)->status($status)
        ->create(['user_id' => $user->id, 'email' => $user->email]);
}

it('shows the dashboard and creates one itemized invoice per booking', function () {
    $user = User::factory()->create();
    $booking = portalBooking($user);

    $this->actingAs($user)->get(route('portal.dashboard'))->assertOk()->assertSee('days to go')->assertSee('Payment deadlines');
    $this->actingAs($user)->get(route('portal.dashboard'))->assertOk();

    expect($booking->invoices()->count())->toBe(1)
        ->and($booking->invoices()->first()->items()->count())->toBe(1);
    $this->get(route('portal.invoice', $booking))->assertOk()->assertSee(number_format($booking->total_price));
});

it('saves passengers up to the number of travellers', function () {
    $user = User::factory()->create();
    $booking = portalBooking($user);
    $url = route('portal.passengers.update', $booking);

    $this->actingAs($user)->put($url, ['passengers' => [['first_name' => 'Ana'], ['first_name' => '']]])->assertRedirect();
    expect($booking->passengers()->count())->toBe(1);
    $this->get(route('portal.passengers', $booking))->assertOk()->assertSee('Ana');

    $this->put($url, ['passengers' => array_fill(0, 3, ['first_name' => 'X'])])->assertSessionHasErrors('passengers');
});

it('hides another customer’s invoice and passengers', function () {
    $booking = portalBooking(User::factory()->create());
    $this->actingAs(User::factory()->create());

    $this->get(route('portal.invoice', $booking))->assertNotFound();
    $this->get(route('portal.passengers', $booking))->assertNotFound();
    $this->put(route('portal.passengers.update', $booking), ['passengers' => [['first_name' => 'X']]])->assertNotFound();
});

it('filters packages by price and seats', function () {
    $title = makeDeparture()->itinerary->title;
    $this->actingAs(User::factory()->create());

    $this->get(route('portal.packages'))->assertOk()->assertSee($title);
    $this->get(route('portal.packages', ['max_price' => 1]))->assertOk()->assertDontSee($title);
});
