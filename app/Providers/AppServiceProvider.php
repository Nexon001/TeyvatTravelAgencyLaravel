<?php

namespace App\Providers;

use App\Listeners\ClaimGuestBookings;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Bookings made as a guest with an address become the account's once that address is verified.
        Event::listen(Verified::class, ClaimGuestBookings::class);

        // One password policy for every sign-up. Administrators get a stricter one in `php artisan admin:create`.
        Password::defaults(fn () => Password::min(10)
            ->mixedCase()
            ->numbers()
            // Checks the password against known data leaks. Skipped outside production so local work and tests need no internet.
            ->when(app()->isProduction(), fn (Password $rule) => $rule->uncompromised()));
    }
}
