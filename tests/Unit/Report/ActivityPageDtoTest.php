<?php

declare(strict_types=1);

namespace App\Tests\Unit\Report;

use App\Report\ActivityPageDto;
use App\Report\CountTrendDto;
use App\Report\DayTotalsDto;
use App\Report\MonthDto;
use App\Report\ShareTrendDto;
use PHPUnit\Framework\TestCase;

/**
 * Checks the figures of the tiles of the activity page: the counts and the share of the cancelled
 * trips, with the change from the comparison period and the history of the months.
 */
final class ActivityPageDtoTest extends TestCase
{
    public function testCountsHaveTheChangeAndTheHistory(): void
    {
        $page = self::page(self::totals(10, 6, 3, 1, 4), self::totals(8, 7, 1, 0, 5));

        self::assertEquals(new CountTrendDto(10, 2, [null, 8.0]), $page->trips());
        self::assertEquals(new CountTrendDto(6, -1, [null, 7.0]), $page->completed());
        self::assertEquals(new CountTrendDto(4, -1, [null, 5.0]), $page->runs());
        // The sparkline needs floats: equal int values divide by zero in SparklineGeometry.
        self::assertSame([null, 8.0], $page->trips()->history);
    }

    /**
     * The share of the cancelled trips is of all trips. The change is in percentage points.
     */
    public function testCancelledShareIsOfAllTrips(): void
    {
        $page = self::page(self::totals(10, 6, 3, 1, 4), self::totals(8, 7, 2, 0, 5));

        self::assertEquals(new ShareTrendDto(30.0, 5.0, [null, 25.0]), $page->cancelled());
    }

    /**
     * The share of the late cancellations is of all trips, as the share of all cancelled trips. A
     * lower share is better, so the change is in percentage points.
     */
    public function testLateShareIsOfAllTrips(): void
    {
        $page = self::page(self::totals(10, 6, 3, 1, 4, inTime: 1, late: 2), self::totals(8, 7, 1, 0, 5, late: 1));

        self::assertEquals(new ShareTrendDto(20.0, 7.5, [null, 12.5]), $page->cancelledLate());
    }

    /**
     * The bar and the columns show the cancelled trips with no notice only when the selected
     * period or a month has some.
     */
    public function testCancelledTripsWithNoNotice(): void
    {
        self::assertFalse(self::page(self::totals(10, 6, 3, 1, 4, inTime: 1, late: 2), self::totals(8, 7, 1, 0, 5, late: 1))->hasCancelledWithNoNotice());
        self::assertTrue(self::page(self::totals(10, 6, 3, 1, 4, inTime: 1, late: 1), null)->hasCancelledWithNoNotice());
        self::assertTrue(self::page(DayTotalsDto::empty(), self::totals(8, 7, 1, 0, 5))->hasCancelledWithNoNotice());
    }

    /**
     * A period with no trips has no data, so its values are null, not 0.
     */
    public function testPeriodWithNoTripsHasNoValues(): void
    {
        $page = self::page(DayTotalsDto::empty(), self::totals(8, 7, 1, 0, 5));

        self::assertEquals(new CountTrendDto(null, null, [null, 8.0]), $page->trips());
        self::assertEquals(new CountTrendDto(null, null, [null, 5.0]), $page->runs());
        self::assertEquals(new ShareTrendDto(null, null, [null, 12.5]), $page->cancelled());
    }

    /**
     * A comparison period with no data gives no change.
     */
    public function testNoComparisonGivesNoChange(): void
    {
        $page = self::page(self::totals(10, 6, 3, 1, 4), null);

        self::assertNull($page->trips()->change);
        self::assertNull($page->cancelled()->change);
    }

    /**
     * A comparison period that starts before the data has fewer days. A change of a count then
     * only shows the extra days. A share has no such fault, so it is still compared.
     */
    public function testPartialComparisonComparesOnlyTheShare(): void
    {
        $page = self::page(self::totals(10, 6, 3, 1, 4), self::totals(8, 7, 2, 0, 5), comparisonIsPartial: true);

        self::assertNull($page->trips()->change);
        self::assertNull($page->completed()->change);
        self::assertNull($page->runs()->change);
        self::assertSame(5.0, $page->cancelled()->change);
    }

    /**
     * The no-shows come from the totals of the causes. They have the change from the comparison
     * period and the history of the months, as the other counts.
     */
    public function testNoShowsHaveTheChangeAndTheHistory(): void
    {
        $page = self::page(self::totals(10, 6, 3, 1, 4, late: 3), self::totals(8, 7, 2, 0, 5, late: 2), noShows: [0, 3], selectedNoShows: 1, comparisonNoShows: 3);

        self::assertEquals(new CountTrendDto(1, -2, [null, 3.0]), $page->noShows());
        self::assertSame([null, 3.0], $page->noShows()->history);
    }

    /**
     * A period with no trips has no no-shows, also when the totals of the causes have a value. A
     * comparison period that starts before the data gives no change.
     */
    public function testNoShowsFollowTheRulesOfTheCounts(): void
    {
        self::assertEquals(new CountTrendDto(null, null, [null, 3.0]), self::page(DayTotalsDto::empty(), self::totals(8, 7, 2, 0, 5, late: 2), noShows: [2, 3], selectedNoShows: 0, comparisonNoShows: 3)->noShows());
        self::assertNull(self::page(self::totals(10, 6, 3, 1, 4, late: 3), null, selectedNoShows: 1)->noShows()->change);
        self::assertNull(self::page(self::totals(10, 6, 3, 1, 4, late: 3), self::totals(8, 7, 2, 0, 5, late: 2), comparisonIsPartial: true, selectedNoShows: 1, comparisonNoShows: 3)->noShows()->change);
    }

    /**
     * A no-show is a late cancellation. If no cancelled trip of a period has a notice, the late
     * cancellations are not known, so the no-shows are not known. Then the period, and a month
     * of the history, has no value, not 0, and the change has no value.
     */
    public function testNoShowsWithNoNoticeAreNotKnown(): void
    {
        $noNotice = self::totals(10, 6, 3, 1, 4);
        $withNotice = self::totals(8, 7, 2, 0, 5, inTime: 2);

        // assertSame and not assertEquals, because assertEquals sees null and 0 as equal.
        $unknown = self::page($noNotice, $withNotice, noShows: [0, 0], comparisonNoShows: 0)->noShows();
        self::assertSame([null, null, [null, 0.0]], [$unknown->current, $unknown->change, $unknown->history]);
        $known = self::page($withNotice, $noNotice, noShows: [0, 0], comparisonNoShows: 0)->noShows();
        self::assertSame([0, null, [null, null]], [$known->current, $known->change, $known->history]);
    }

    /**
     * The selected period is the last month of the history. The month before it has no data.
     *
     * @param non-empty-list<int> $noShows the no-shows of each month
     */
    private static function page(DayTotalsDto $selected, ?DayTotalsDto $comparison, bool $comparisonIsPartial = false, array $noShows = [0, 0], int $selectedNoShows = 0, ?int $comparisonNoShows = null): ActivityPageDto
    {
        return new ActivityPageDto(
            [MonthDto::of(new \DateTimeImmutable('2025-12-01')), MonthDto::of(new \DateTimeImmutable('2026-01-01'))],
            [DayTotalsDto::empty(), $comparison ?? DayTotalsDto::empty()],
            $selected,
            $comparison,
            $comparisonIsPartial,
            $noShows,
            $selectedNoShows,
            $comparisonNoShows,
        );
    }

    private static function totals(int $trips, int $completed, int $cancelled, int $pending, int $runs, int $inTime = 0, int $late = 0): DayTotalsDto
    {
        $fields = ['trips', 'completedTrips', 'cancelledTrips', 'pendingTrips', 'notCancelledRuns', 'cancelledInTimeTrips', 'cancelledLateTrips'];

        return DayTotalsDto::fromRow(array_combine($fields, [$trips, $completed, $cancelled, $pending, $runs, $inTime, $late]), $fields);
    }
}
