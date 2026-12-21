<?php

use App\Models\Itinerary;
use App\Models\Booking;
use App\Services\NationCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('provides confirmed booking counts for popularity sorting', function () {
    $trip = Itinerary::factory()->inNation('liyue')->create(['slug' => 'liyue-popular']);
    Booking::factory()->count(2)->create(['itinerary_id' => $trip->id]);
    Booking::factory()->status(Booking::STATUS_CANCELLED)->create(['itinerary_id' => $trip->id]);

    $this->get(route('liyue'))->assertOk()->assertSee('data-popularity="2"', false);
    $catalog = app(NationCatalog::class)->all();
    expect(collect($catalog['liyue']['itineraries'])->firstWhere('id', 'liyue-popular')['popularity'])->toBe(2);
});

it('copies every itinerary from the data file into the database', function () {
    seedItineraries();

    $nations = include resource_path('data/nations.php');
    $inFile = collect($nations)->sum(fn ($nation) => count($nation['itineraries']));

    expect(Itinerary::count())->toBe($inFile)
        ->and(Itinerary::where('slug', 'liyue-0')->exists())->toBeTrue()
        ->and(Itinerary::where('slug', 'liyue-0')->first())
        ->nation->toBe('liyue')
        ->is_active->toBeTrue()
        ->seats->toBe((int) config('booking.default_seats'))
        ->min_travelers->toBe((int) config('booking.default_min_travelers'));
});

it('can be seeded twice without duplicating or overwriting edits', function () {
    seedItineraries();
    Itinerary::where('slug', 'liyue-0')->update(['itinerary_name' => 'Edited by the Director', 'price_per_person' => 99999]);

    seedItineraries();

    $nations = include resource_path('data/nations.php');

    expect(Itinerary::count())->toBe(collect($nations)->sum(fn ($nation) => count($nation['itineraries'])))
        ->and(Itinerary::where('slug', 'liyue-0')->value('itinerary_name'))->toBe('Edited by the Director')
        ->and(Itinerary::where('slug', 'liyue-0')->value('price_per_person'))->toBe(99999);
});

it('gives the nation pages the same itinerary shape the data file had', function () {
    seedItineraries();

    $first = app(NationCatalog::class)->all()['liyue']['itineraries'][0];

    expect($first)->toHaveKeys(['id', 'db_id', 'signature', 'title', 'days', 'nights', 'price', 'tags', 'stops', 'desc', 'image', 'seats', 'min_travelers'])
        ->and($first['id'])->toBe('liyue-0')
        ->and($first['nights'])->toBe($first['days'] - 1);
});

it('hides itineraries that are switched off and keeps the Director\'s order', function () {
    Itinerary::factory()->inNation('sumeru')->create(['slug' => 'sumeru-b', 'title' => 'Second', 'sort_order' => 2]);
    Itinerary::factory()->inNation('sumeru')->create(['slug' => 'sumeru-a', 'title' => 'First', 'sort_order' => 1]);
    Itinerary::factory()->inNation('sumeru')->inactive()->create(['slug' => 'sumeru-off', 'title' => 'Hidden']);

    $titles = collect(app(NationCatalog::class)->all()['sumeru']['itineraries'])->pluck('title')->all();

    expect($titles)->toBe(['First', 'Second']);
});

it('resolves itinerary ids, including the home page featured ids', function () {
    seedItineraries();
    $catalog = app(NationCatalog::class);

    expect($catalog->itinerary('liyue-1'))->toMatchArray(['id' => 'liyue-1', 'nation' => 'liyue', 'nation_name' => 'Liyue'])
        ->and($catalog->itinerary('liyue-featured')['id'])->toBe('liyue-0')
        ->and($catalog->itinerary('liyue-1'))->toHaveKeys(['db_id', 'title', 'days', 'price', 'seats', 'min_travelers'])
        ->and($catalog->itinerary('liyue-99'))->toBeNull()
        ->and($catalog->itinerary('nowhere-0'))->toBeNull()
        ->and($catalog->itinerary('Not A Slug!'))->toBeNull()
        ->and($catalog->itinerary(''))->toBeNull();
});

it('does not resolve an itinerary that is switched off', function () {
    Itinerary::factory()->inactive()->create(['slug' => 'liyue-off']);

    expect(app(NationCatalog::class)->itinerary('liyue-off'))->toBeNull();
});

it('shows a changed itinerary on its nation page straight away', function () {
    seedItineraries();
    Itinerary::where('slug', 'inazuma-0')->update(['itinerary_name' => 'A Brand New Title For Inazuma']);

    $this->get(route('inazuma'))->assertOk()->assertSee('A Brand New Title For Inazuma');
});

it('links each Book Now button to the itinerary by its slug', function () {
    seedItineraries();

    $this->get(route('liyue'))->assertOk()->assertSee('data-itinerary="liyue-0"', false);
});

it('knows the nations without touching the database', function () {
    $catalog = app(NationCatalog::class);

    expect($catalog->slugs())->toBe(['mondstadt', 'liyue', 'inazuma', 'sumeru', 'fontaine', 'natlan', 'snezhnaya'])
        ->and($catalog->name('liyue'))->toBe('Liyue')
        ->and($catalog->name('nowhere'))->toBeNull();
});
