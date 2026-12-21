<?php

use App\Models\Inquiry;
use App\Support\BusinessDate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

/** The original day-by-day count, kept here as the reference the faster version must agree with. */
function naiveBusinessDaysOpen(Carbon $created, Carbon $now): int
{
    $day = $created->copy()->timezone(BusinessDate::zone())->startOfDay();
    $end = $now->copy()->timezone(BusinessDate::zone())->startOfDay();
    $count = 0;

    while ($day->lt($end)) {
        $day = $day->addDay();

        if ($day->isWeekday()) {
            $count++;
        }
    }

    return $count;
}

it('uses the agency timezone to decide which day it is', function () {
    // 17:00 UTC on Dec 6 is already 01:00 on Dec 7 in Manila.
    $this->travelTo(Carbon::parse('2026-12-06 17:00:00', 'UTC'));

    expect(BusinessDate::today()->toDateString())->toBe('2026-12-07')
        ->and(BusinessDate::today()->timezoneName)->toBe('Asia/Manila')
        ->and(BusinessDate::today()->format('H:i'))->toBe('00:00');
});

it('reads a Y-m-d string as midnight in the agency timezone', function () {
    $date = BusinessDate::parse('2026-12-07');

    expect($date->toDateString())->toBe('2026-12-07')
        ->and($date->format('H:i'))->toBe('00:00')
        ->and($date->timezoneName)->toBe('Asia/Manila');
});

it('counts business days exactly like a day-by-day count, for any age and any hour', function () {
    $now = Carbon::parse('2026-12-09 09:30:00', 'UTC');

    foreach (range(0, 130) as $daysAgo) {
        foreach ([0, 5, 13, 20] as $hoursAgo) {
            $created = $now->copy()->subDays($daysAgo)->subHours($hoursAgo);

            $inquiry = Inquiry::factory()->make(['created_at' => $created]);

            expect($inquiry->businessDaysOpen($now))
                ->toBe(naiveBusinessDaysOpen($created, $now), 'created '.$created->toDateTimeString());
        }
    }
});

it('counts zero business days for a message that arrived today or in the future', function () {
    $now = Carbon::parse('2026-12-09 09:30:00', 'UTC');

    expect(Inquiry::factory()->make(['created_at' => $now])->businessDaysOpen($now))->toBe(0)
        ->and(Inquiry::factory()->make(['created_at' => $now->copy()->addDay()])->businessDaysOpen($now))->toBe(0);
});
