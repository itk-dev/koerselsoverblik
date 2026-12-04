<?php

declare(strict_types=1);

namespace App\Report;

/**
 * The band of the time of day of a planned pickup, for the panel "Hvor og hvornår kommer
 * aflysningerne?". The order of the cases is the order on the page. See "Cancellation places" in
 * the open decisions of docs/architecture.md.
 */
enum CancellationTimeBand: string
{
    case Morning = 'morning';
    case Forenoon = 'forenoon';
    case Midday = 'midday';
    case Afternoon = 'afternoon';
    /**
     * Before 6 and from 18, so that each cancelled trip is in a band.
     */
    case Other = 'other';

    /**
     * Gives the band of a planned time. A time on the edge of two bands is in the later band, so
     * 09:00 is the forenoon. A time after midnight of the service day has an hour before 6, so it
     * is in the band of the other times.
     */
    public static function fromPlannedTime(\DateTimeImmutable $plannedTime): self
    {
        return match (intdiv((int) $plannedTime->format('G'), 3)) {
            2 => self::Morning,
            3 => self::Forenoon,
            4 => self::Midday,
            5 => self::Afternoon,
            default => self::Other,
        };
    }
}
