<?php

declare(strict_types=1);

namespace App\Report;

/**
 * One row of a table of the panel "Hvem aflyser, og hvorfor?": a channel or a category, with its
 * cancelled trips.
 */
final readonly class CancellationCauseRowDto
{
    /**
     * @param ?string $value    the value of the extract, or null if the stops have none
     * @param ?string $labelKey the translation key of the label, or null to show the value as it is
     * @param float   $share    the share of all cancelled trips of the period, in percent
     */
    public function __construct(
        public ?string $value,
        public ?string $labelKey,
        public int $cancelledTrips,
        public float $share,
    ) {
    }
}
