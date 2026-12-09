<?php

declare(strict_types=1);

namespace App\Report;

/**
 * One row of a table of the panel "Hvem aflyser, og hvorfor?": a channel or a category, with its
 * cancelled trips and the trips of them that were cancelled too late.
 */
final readonly class CancellationCauseRowDto
{
    /**
     * @param ?string $value              the value of the extract, or null if the stops have none
     * @param ?string $labelKey           the translation key of the label, or null to show the value as it is
     * @param float   $share              the share of all cancelled trips of the period, in percent
     * @param ?int    $cancelledLateTrips the cancelled trips that were cancelled too late, or null if no cancelled trip of the period has a notice
     */
    public function __construct(
        public ?string $value,
        public ?string $labelKey,
        public int $cancelledTrips,
        public float $share,
        public ?int $cancelledLateTrips = null,
    ) {
    }
}
