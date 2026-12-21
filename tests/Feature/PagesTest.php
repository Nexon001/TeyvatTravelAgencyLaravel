<?php

use App\Services\NationCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('serves every nation page from the catalog', function () {
    foreach (app(NationCatalog::class)->all() as $slug => $nation) {
        $this->get(route($slug))->assertOk()->assertSee($nation['name']);
    }
});

it('keeps the address of every nation page', function () {
    foreach (['mondstadt', 'liyue', 'inazuma', 'sumeru', 'fontaine', 'natlan', 'snezhnaya'] as $slug) {
        expect(route($slug, absolute: false))->toBe('/'.$slug);
    }
});

it('has no page for a nation that is not in the catalog', function () {
    $this->get('/atlantis')->assertNotFound();
});

it('lists every nation on the home page', function () {
    $page = $this->get(route('home'))->assertOk();

    foreach (app(NationCatalog::class)->all() as $nation) {
        $page->assertSee($nation['name']);
    }
});

it('finds a nation by its slug', function () {
    $catalog = app(NationCatalog::class);

    expect($catalog->find('liyue')['name'])->toBe('Liyue')
        ->and($catalog->find('nowhere'))->toBeNull();
});
