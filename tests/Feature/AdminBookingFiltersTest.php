<?php

use App\Models\Booking;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('filters bookings by nation, itinerary and inclusive travel dates together', function () {
    $liyue = makeDeparture(['departs_on' => '2035-06-10'], ['nation' => 'liyue']);
    $otherTrip = makeDeparture(['departs_on' => '2035-06-11'], ['nation' => 'liyue']);
    $otherNation = makeDeparture(['departs_on' => '2035-06-10'], ['nation' => 'natlan']);
    $later = makeDeparture(['departs_on' => '2035-06-20'], ['nation' => 'liyue']);
    $match = Booking::factory()->forDeparture($liyue)->create();
    Booking::factory()->forDeparture($otherTrip)->create();
    Booking::factory()->forDeparture($otherNation)->create();
    Booking::factory()->forDeparture($later)->create();

    $this->actingAs(deskAdmin())->get(route('admin.dashboard', [
        'tab' => 'bookings', 'bnation' => 'liyue', 'bitinerary' => $liyue->itinerary->slug,
        'bfrom' => '2035-06-10', 'bto' => '2035-06-10',
    ]))->assertOk()->assertViewHas('bookings', fn ($rows) => $rows->total() === 1 && $rows->first()->is($match));
});

it('filters by travel date boundaries and ignores malformed dates', function () {
    $early = Booking::factory()->create(['check_in' => '2035-06-09', 'check_out' => '2035-06-10']);
    $late = Booking::factory()->create(['check_in' => '2035-06-12', 'check_out' => '2035-06-13']);
    $this->actingAs(deskAdmin())->get(route('admin.dashboard', [
        'tab' => 'bookings', 'bfrom' => '2035-06-10', 'bto' => '2035-06-12',
    ]))->assertOk()->assertViewHas('bookings', fn ($rows) => $rows->total() === 1 && $rows->first()->is($late));
    $this->get(route('admin.dashboard', ['tab' => 'bookings', 'bfrom' => '2035-02-31']))
        ->assertOk()->assertViewHas('bookings', fn ($rows) => $rows->total() === 2);
});

it('filters nation and itinerary independently', function () {
    $liyue = makeDeparture([], ['nation' => 'liyue']);
    $anotherLiyue = makeDeparture([], ['nation' => 'liyue']);
    $natlan = makeDeparture([], ['nation' => 'natlan']);
    $first = Booking::factory()->forDeparture($liyue)->create();
    $second = Booking::factory()->forDeparture($anotherLiyue)->create();
    Booking::factory()->forDeparture($natlan)->create();

    $this->actingAs(deskAdmin())->get(route('admin.dashboard', ['bnation' => 'liyue']))
        ->assertOk()->assertViewHas('bookings', fn ($rows) => $rows->total() === 2
            && $rows->getCollection()->contains($first) && $rows->getCollection()->contains($second));
    $this->get(route('admin.dashboard', ['bitinerary' => $liyue->itinerary->slug]))
        ->assertOk()->assertViewHas('bookings', fn ($rows) => $rows->total() === 1 && $rows->first()->is($first));
});

it('combines booking status and travel dates and tolerates array query values', function () {
    $confirmed = Booking::factory()->create(['check_in' => '2035-06-10']);
    Booking::factory()->status(Booking::STATUS_PENDING)->create(['check_in' => '2035-06-10']);
    Booking::factory()->create(['check_in' => '2035-06-20']);

    $this->actingAs(deskAdmin())->get(route('admin.dashboard', [
        'bstatus' => 'confirmed', 'bto' => '2035-06-10',
    ]))->assertOk()->assertViewHas('bookings', fn ($rows) => $rows->total() === 1 && $rows->first()->is($confirmed));
    $this->get('/admin?bnation[]=x&bitinerary[]=x&bfrom[]=x&bto[]=x')
        ->assertOk()->assertViewHas('bookings', fn ($rows) => $rows->total() === 3);
});
