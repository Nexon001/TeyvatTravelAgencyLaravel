<?php

namespace App\Services;

use App\Models\Booking;
use App\Support\BusinessDate;
use Carbon\CarbonImmutable;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

class BookingAvailability
{
    public function earliestBookable(): CarbonImmutable
    {
        return BusinessDate::today()->addDays((int) config('booking.lead_days'));
    }

    public function latestBookable(): CarbonImmutable
    {
        return BusinessDate::today()->addMonths((int) config('booking.horizon_months'));
    }

    /**
     * Slots still free on each day from $from to $to (inclusive), keyed by Y-m-d.
     *
     * Days are plain Y-m-d strings stepped in UTC, so this stays cheap however many bookings overlap the range.
     *
     * @return array<string, int>
     */
    public function remainingByDate(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $capacity = (int) config('booking.daily_capacity');
        $fromDate = $from->toDateString();
        $toDate = $to->toDateString();
        $taken = [];

        $stays = Booking::query()
            ->active()
            ->overlapping($fromDate, $toDate)
            ->toBase()
            ->get(['check_in', 'check_out']);

        foreach ($stays as $stay) {
            $last = strtotime(min((string) $stay->check_out, $toDate).' UTC');

            for ($t = strtotime(max((string) $stay->check_in, $fromDate).' UTC'); $t <= $last; $t += 86400) {
                $key = gmdate('Y-m-d', $t);
                $taken[$key] = ($taken[$key] ?? 0) + 1;
            }
        }

        $remaining = [];
        $end = strtotime($toDate.' UTC');

        for ($t = strtotime($fromDate.' UTC'); $t <= $end; $t += 86400) {
            $key = gmdate('Y-m-d', $t);
            $remaining[$key] = max(0, $capacity - ($taken[$key] ?? 0));
        }

        return $remaining;
    }

    /**
     * Throws a validation error on "check_in" when any day of the stay is
     * fully booked or outside the booking window. Every day of the stay,
     * including the check-out day, needs a free slot.
     *
     * @throws ValidationException
     */
    public function ensureAvailable(CarbonImmutable $checkIn, int $days): void
    {
        $checkOut = $checkIn->addDays($days - 1);
        $earliest = $this->earliestBookable();
        $latest = $this->latestBookable();

        $full = [];
        $outside = false;

        foreach ($this->remainingByDate($checkIn, $checkOut) as $date => $left) {
            // Y-m-d strings sort in date order, so they can be compared directly.
            if ($date < $earliest->toDateString() || $date > $latest->toDateString()) {
                $outside = true;
            } elseif ($left <= 0) {
                $full[] = BusinessDate::parse($date)->format('M j');
            }
        }

        if ($outside) {
            throw ValidationException::withMessages([
                'check_in' => 'Those dates are outside the booking window. Choose dates from '
                    .$earliest->format('M j, Y').' to '.$latest->format('M j, Y').'.',
            ]);
        }

        if ($full !== []) {
            throw ValidationException::withMessages([
                'check_in' => Arr::join($full, ', ', ' and ').(count($full) === 1 ? ' is' : ' are')
                    .' fully booked. Choose a shorter stay or different dates.',
            ]);
        }
    }
}
