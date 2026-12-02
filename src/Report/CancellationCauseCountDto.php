<?php

declare(strict_types=1);

namespace App\Report;

/**
 * The cancelled trips of one channel and category in a period.
 */
final readonly class CancellationCauseCountDto
{
    /**
     * @param ?string $channel              the channel as in the extract, or null if the stops have none
     * @param ?string $category             the category as in the extract, or null if the stops have none
     * @param int     $cancelledInTimeTrips the cancelled trips with a notice of more than the limit
     * @param int     $cancelledLateTrips   the cancelled trips with a notice of the limit or less
     */
    public function __construct(
        public ?string $channel,
        public ?string $category,
        public int $cancelledTrips,
        public int $cancelledInTimeTrips = 0,
        public int $cancelledLateTrips = 0,
    ) {
    }
}
