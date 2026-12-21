<?php

namespace App\Console\Commands;

use App\Models\Departure;
use App\Models\Itinerary;
use App\Support\BusinessDate;
use Illuminate\Console\Command;

class GenerateDepartures extends Command
{
    protected $signature = 'departures:generate
        {--months=3 : How many months ahead to schedule}
        {--every=14 : Days between two departures of the same itinerary}
        {--from= : First possible departure date (Y-m-d). Default: two weeks from today}';

    protected $description = 'Schedule departures for every active itinerary (existing ones are left alone)';

    /**
     * A quick way to fill the calendar until the Director schedules departures by hand: every active itinerary
     * gets a departure every N days, spread over the week so they do not all fall on the same day.
     * Seats and the minimum group come from each itinerary; the booking cutoff from config/booking.php.
     */
    public function handle(): int
    {
        $months = max(1, (int) $this->option('months'));
        $every = max(1, (int) $this->option('every'));
        $from = $this->option('from') ? BusinessDate::parse((string) $this->option('from')) : BusinessDate::today()->addDays(14);
        $until = BusinessDate::today()->addMonths($months);

        $created = 0;

        foreach (Itinerary::query()->active()->ordered()->get() as $itinerary) {
            for ($date = $from->addDays($itinerary->id % 7); $date->lte($until); $date = $date->addDays($every)) {
                $departure = Departure::query()->firstOrCreate(
                    ['itinerary_id' => $itinerary->id, 'departure_date' => $date->toDateString()],
                    [
                        'seats' => $itinerary->seats,
                        'min_travelers' => $itinerary->min_travelers,
                        'cutoff_days' => (int) config('booking.default_cutoff_days'),
                        'status' => Departure::STATUS_OPEN,
                    ],
                );

                $created += $departure->wasRecentlyCreated ? 1 : 0;
            }
        }

        $this->info($created.' '.($created === 1 ? 'departure' : 'departures').' scheduled.');

        return self::SUCCESS;
    }
}
