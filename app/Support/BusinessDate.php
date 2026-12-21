<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/**
 * "Today" as the agency sees it (config('agency.timezone'), Manila by default).
 *
 * The server clock and the database stay in UTC. Anything that decides which calendar day it is
 * (the booking window, the "overdue" count) must go through this class, otherwise between midnight
 * and 8 AM Manila time the site would still think it is yesterday.
 */
final class BusinessDate
{
    public static function zone(): string
    {
        return (string) config('agency.timezone');
    }

    public static function now(): CarbonImmutable
    {
        return CarbonImmutable::now(self::zone());
    }

    public static function today(): CarbonImmutable
    {
        return self::now()->startOfDay();
    }

    /** A Y-m-d string as midnight of that day in the agency timezone. */
    public static function parse(string $date): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('!Y-m-d', $date, self::zone());
    }
}
