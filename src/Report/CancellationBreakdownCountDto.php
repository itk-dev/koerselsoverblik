<?php

declare(strict_types=1);

namespace App\Report;

use App\Import\Mapping\StopType;

/**
 * The cancelled stops of one location, stop type, time band and notice band in a range.
 */
final readonly class CancellationBreakdownCountDto
{
    /**
     * @param ?string $location the institution of the stops, or null for a stop at a home
     */
    public function __construct(
        public ?string $location,
        public StopType $stopType,
        public CancellationTimeBand $timeBand,
        public CancellationNoticeBand $noticeBand,
        public int $cancelledStops,
    ) {
    }
}
