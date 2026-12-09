<?php

declare(strict_types=1);

namespace App\Report;

/**
 * The two tables of the panel "Hvem aflyser, og hvorfor?". A period with no cancelled trips has
 * no rows.
 */
final readonly class CancellationCausesDto
{
    /**
     * @param list<CancellationCauseRowDto> $channels   who cancelled, the most first
     * @param list<CancellationCauseRowDto> $categories why, the most first
     */
    public function __construct(
        public array $channels,
        public array $categories,
    ) {
    }
}
