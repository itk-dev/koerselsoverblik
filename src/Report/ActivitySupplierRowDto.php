<?php

declare(strict_types=1);

namespace App\Report;

/**
 * One row of the supplier table of the activity page: the totals of the routes of one supplier.
 */
final readonly class ActivitySupplierRowDto
{
    /**
     * @param ?string      $supplier the name of the supplier, or null for the routes with no supplier ("Ukendt")
     * @param DayTotalsDto $totals   the sum of the totals of the routes of the supplier
     */
    public function __construct(
        public ?string $supplier,
        public DayTotalsDto $totals,
    ) {
    }

    /**
     * Gives the completed trips for each route run with a citizen in the car, the base of "Reelt
     * solo", or null if there are no such runs. A run with no citizen does not make the value
     * lower.
     */
    public function completedPerRun(): ?float
    {
        return 0 === $this->totals->runs ? null : $this->totals->completedTrips / $this->totals->runs;
    }
}
