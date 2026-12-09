<?php

declare(strict_types=1);

namespace App\Tests\Unit\Report;

use App\Report\ActivitySupplierRowDto;
use App\Report\DayTotalsDto;
use PHPUnit\Framework\TestCase;

/**
 * Checks the completed trips for each run of one row of the supplier table of the activity page.
 * DayTotalsDtoTest checks the share of the cancelled trips.
 */
final class ActivitySupplierRowDtoTest extends TestCase
{
    /**
     * The runs are the runs with a citizen in the car, the base of "Reelt solo". A run with no
     * citizen does not make the value lower: 6 completed trips ÷ 3 runs, not ÷ 4.
     */
    public function testCompletedTripsForEachRunWithACitizen(): void
    {
        self::assertSame(2.0, self::row(completed: 6, runs: 3, notCancelledRuns: 4)->completedPerRun());
    }

    /**
     * No runs with a citizen gives no value, not 0, also when a run with no citizen exists.
     */
    public function testZeroGivesNoValue(): void
    {
        self::assertNull(self::row(completed: 0, runs: 0, notCancelledRuns: 0)->completedPerRun());
        self::assertNull(self::row(completed: 0, runs: 0, notCancelledRuns: 1)->completedPerRun());
    }

    private static function row(int $completed, int $runs, int $notCancelledRuns): ActivitySupplierRowDto
    {
        $fields = ['completedTrips', 'runs', 'notCancelledRuns'];

        return new ActivitySupplierRowDto('Vognmand A', DayTotalsDto::fromRow(array_combine($fields, [$completed, $runs, $notCancelledRuns]), $fields));
    }
}
