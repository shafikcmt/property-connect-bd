<?php

declare(strict_types=1);

namespace App\Support;

use Carbon\CarbonImmutable;

/**
 * When the public can ask for a site visit: Fridays only, from the next Friday on, in two fixed slots.
 * The Jummah Prayer Break (12:40–14:00) is never offered. Dates are computed in Bangladesh time because the app clock is UTC.
 */
final class VisitSchedule
{
    public const TIMEZONE = 'Asia/Dhaka';

    /** Shown next to the slots so visitors see why nothing can be booked in the middle of the day. */
    public const BREAK = 'Jummah Prayer Break: 12:40 PM – 2:00 PM (no appointments). Booking resumes from 2:00 PM.';

    public const WEEKS_AHEAD = 8;

    /** Slot key (stored in site_visits.preferred_window) => English label (translated in the views). */
    public const SLOTS = ['morning' => 'Morning: 10:00 AM – 12:40 PM', 'afternoon' => 'Afternoon: 2:00 PM – 5:00 PM'];

    /** Visitor choices: stored number => label. 4 means "4 or more". */
    public const VISITORS = [1 => '1 Person', 2 => '2 Persons', 3 => '3 Persons', 4 => '4+ Persons'];

    /** @return array<int, string> Y-m-d of each upcoming Friday, strictly after today (Bangladesh time). */
    public static function fridays(?CarbonImmutable $now = null): array
    {
        $today = ($now ?? CarbonImmutable::now())->setTimezone(self::TIMEZONE)->startOfDay();
        $first = $today->next(CarbonImmutable::FRIDAY);

        return array_map(fn (int $i) => $first->addWeeks($i)->toDateString(), range(0, self::WEEKS_AHEAD - 1));
    }

    public static function isBookableDate(string $date, ?CarbonImmutable $now = null): bool
    {
        return in_array($date, self::fridays($now), true);
    }
}
