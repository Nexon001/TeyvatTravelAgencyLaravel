<?php

use App\Models\Departure;
use App\Models\Itinerary;
use App\Models\Nation;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

it('never creates the demo login outside a local machine', function () {
    app()->detectEnvironment(fn () => 'production');

    // db:seed asks "Application in production, really run it?" unless it gets --force.
    $this->artisan('db:seed', ['--class' => DatabaseSeeder::class, '--force' => true])->assertSuccessful();

    expect(User::where('email', 'test@example.com')->exists())->toBeFalse()
        ->and(Nation::count())->toBe(7)
        // The itineraries are real content, so they are seeded everywhere; sample departures are not.
        ->and(Itinerary::count())->toBeGreaterThan(0)
        ->and(Departure::count())->toBe(0);
});

it('creates the demo login locally and can be run twice without duplicating it', function () {
    app()->detectEnvironment(fn () => 'local');

    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    $user = User::where('email', 'test@example.com')->first();

    expect(User::where('email', 'test@example.com')->count())->toBe(1)
        ->and($user->role)->toBe(User::ROLE_CUSTOMER)
        ->and(Hash::check('test123', $user->password))->toBeTrue()
        ->and(Itinerary::count())->toBe(Itinerary::query()->distinct()->count('slug'))
        // Something to book while developing.
        ->and(Departure::count())->toBeGreaterThan(0);
});

it('keeps the SQLite settings that stop "database is locked" errors', function () {
    expect(config('database.connections.sqlite.busy_timeout'))->toBe(5000)
        ->and(config('database.connections.sqlite.journal_mode'))->toBe('WAL')
        ->and(config('database.connections.sqlite.transaction_mode'))->toBe('IMMEDIATE');
});
