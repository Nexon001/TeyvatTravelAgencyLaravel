<?php

namespace App\Listeners;

use App\Models\Booking;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Str;

/**
 * When an account proves it owns its email address, the bookings earlier made as a guest with that same
 * address become its bookings, so they appear in "My bookings".
 */
class ClaimGuestBookings
{
    public function handle(Verified $event): void
    {
        Booking::query()
            ->whereNull('user_id')
            ->where('contact_email', Str::lower($event->user->email))
            ->update(['user_id' => $event->user->getAuthIdentifier()]);
    }
}
