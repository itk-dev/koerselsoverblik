<?php

declare(strict_types=1);

namespace App\Report;

/**
 * The cancelled trips of one channel and category in a period.
 */
final readonly class CancellationCauseCountDto
{
    /**
     * @param ?string $channel  the channel as in the extract, or null if the stops have none
     * @param ?string $category the category as in the extract, or null if the stops have none
     */
    public function __construct(
        public ?string $channel,
        public ?string $category,
        public int $cancelledTrips,
    ) {
    }
}
