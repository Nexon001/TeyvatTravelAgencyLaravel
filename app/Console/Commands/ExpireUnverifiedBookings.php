<?php

namespace App\Console\Commands;

use App\Models\Booking;
use Illuminate\Console\Command;

class ExpireUnverifiedBookings extends Command
{
    protected $signature = 'bookings:expire-unverified';

    protected $description = 'Cancel bookings whose email confirmation link was never opened in time';

    /**
     * Expired bookings already stop holding a slot by themselves (see Booking::scopeActive), so this is only
     * tidying: it marks them cancelled so the records are not left looking like they are still waiting.
     */
    public function handle(): int
    {
        $count = Booking::query()
            ->expiredUnconfirmed()
            ->update(['status' => Booking::STATUS_CANCELLED, 'confirmation_expires_at' => null, 'updated_at' => now()]);

        $this->components->info($count.' unconfirmed '.($count === 1 ? 'booking' : 'bookings').' cancelled.');

        return self::SUCCESS;
    }
}
