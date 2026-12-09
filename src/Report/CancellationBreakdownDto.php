<?php

declare(strict_types=1);

namespace App\Report;

/**
 * The panel "Hvor og hvornår kommer aflysningerne?" of the activity page.
 */
final readonly class CancellationBreakdownDto
{
    /**
     * @param list<CancellationShareRowDto> $locations      the named locations, the most cancelled stops first
     * @param int                           $leftOut        the locations with fewer cancelled stops than the minimum
     * @param int                           $minimum        the value of APP_CANCELLATION_LOCATION_MIN
     * @param list<CancellationShareRowDto> $directions     the cancelled stops at a location from and to the institution
     * @param list<CancellationShareRowDto> $timeBands      the cancelled trips in each band of the time of day
     * @param list<CancellationShareRowDto> $noticeBands    the cancelled trips in each band of the notice
     * @param int                           $cancelledTrips the cancelled pickups, as the tile "Aflyste ture"
     * @param int                           $placedStops    the cancelled stops at a location
     */
    public function __construct(
        public array $locations,
        public int $leftOut,
        public int $minimum,
        public array $directions,
        public array $timeBands,
        public array $noticeBands,
        public int $cancelledTrips,
        public int $placedStops,
    ) {
    }

    /**
     * Tells if the period has no cancelled stops.
     */
    public function isEmpty(): bool
    {
        return 0 === $this->cancelledTrips && 0 === $this->placedStops;
    }
}
