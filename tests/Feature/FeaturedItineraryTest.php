<?php

use App\Models\Itinerary;
use App\Services\NationCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('makes the chosen active itinerary the featured trip for its nation', function () {
    $first = Itinerary::factory()->inNation('liyue')->create(['sort_order' => 1]);
    $chosen = Itinerary::factory()->inNation('liyue')->create(['sort_order' => 2]);
    $other = Itinerary::factory()->inNation('natlan')->create(['sort_order' => 1]);

    $this->actingAs(deskAdmin())->post(route('admin.itineraries.feature', $chosen))
        ->assertRedirect()->assertSessionHas('admin_status');

    expect(app(NationCatalog::class)->itinerary('liyue-featured')['id'])->toBe($chosen->slug)
        ->and(app(NationCatalog::class)->itinerary('natlan-featured')['id'])->toBe($other->slug)
        ->and($first->fresh()->sort_order)->toBeGreaterThan($chosen->fresh()->sort_order);
    $this->get(route('admin.dashboard', ['tab' => 'itineraries']))
        ->assertOk()->assertSee('Featured on home');
});

it('does not feature an inactive itinerary', function () {
    $first = Itinerary::factory()->inNation('liyue')->create(['sort_order' => 1]);
    $inactive = Itinerary::factory()->inNation('liyue')->inactive()->create(['sort_order' => 2]);
    $this->actingAs(deskAdmin())->post(route('admin.itineraries.feature', $inactive))
        ->assertRedirect()->assertSessionHas('admin_error');
    expect(app(NationCatalog::class)->itinerary('liyue-featured')['id'])->toBe($first->slug);
});
