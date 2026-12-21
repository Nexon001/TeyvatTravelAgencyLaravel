<?php

use App\Models\Booking;
use App\Models\Departure;
use App\Models\Itinerary;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('deletes an itinerary and its unused departures', function () {
    $itinerary = Itinerary::factory()->create();
    $departure = Departure::factory()->create(['itinerary_id' => $itinerary->id]);

    $this->actingAs(deskAdmin())->delete(route('admin.itineraries.destroy', $itinerary))
        ->assertRedirect()->assertSessionHas('admin_status');
    $this->assertModelMissing($itinerary);
    $this->assertModelMissing($departure);
});

it('warns and preserves an itinerary that has booking history', function () {
    $departure = makeDeparture();
    $itinerary = $departure->itinerary;
    $booking = Booking::factory()->forDeparture($departure)->status(Booking::STATUS_CANCELLED)->create();
    $admin = deskAdmin();

    $this->actingAs($admin)->get(route('admin.dashboard', ['tab' => 'itineraries']))
        ->assertOk()->assertSee('Booking history exists');
    $this->delete(route('admin.itineraries.destroy', $itinerary))
        ->assertRedirect()->assertSessionHas('admin_error');
    $this->assertModelExists($itinerary);
    $this->assertModelExists($departure);
    $this->assertModelExists($booking);
});
