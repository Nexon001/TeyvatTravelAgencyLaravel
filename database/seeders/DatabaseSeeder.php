<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database. Safe to run more than once.
     */
    public function run(): void
    {
        // The seven nations (needed by the contact form).
        $this->call([NationSeeder::class, ItinerarySeeder::class]);

        // A throw-away login for local development only. It must never exist on the live site:
        // its password is in this file, so anyone who read the code could sign in.
        if (app()->isLocal()) {
            User::updateOrCreate(
                ['email' => 'test@example.com'],
                ['name' => 'Test User', 'password' => 'test123'],
            );

            // Something to book while developing; on the live site the Director schedules departures.
            Artisan::call('departures:generate');
        }
    }
}
