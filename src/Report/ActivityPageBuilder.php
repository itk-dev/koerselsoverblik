<?php

declare(strict_types=1);

namespace App\Report;

use App\Repository\CancellationDayTotalsRepository;
use App\Repository\RouteDayTotalsRepository;

/**
 * Calculates the figures of the activity page: the selected period, the comparison period, and the
 * 12 months up to the period for the sparklines and the charts.
 */
final readonly class ActivityPageBuilder
{
    public function __construct(
        private RouteDayTotalsRepository $totals,
        private CancellationDayTotalsRepository $causes,
    ) {
    }

    public function build(PeriodSelectionDto $selection): ActivityPageDto
    {
        $supplier = $selection->filter->supplier;
        $totalsByMonth = $this->totals->sumByMonth($selection->monthsRange(), $supplier);
        $monthTotals = array_map(static fn (MonthDto $item): DayTotalsDto => $totalsByMonth[$item->query()] ?? DayTotalsDto::empty(), $selection->months);
        $noShowsByMonth = $this->causes->sumNoShowsByMonth($selection->monthsRange(), $supplier);
        $monthNoShows = array_map(static fn (MonthDto $item): int => $noShowsByMonth[$item->query()] ?? 0, $selection->months);
        $comparison = $selection->comparisonRange;

        return new ActivityPageDto(
            $selection->months,
            $monthTotals,
            $this->totalsOf($selection, $selection->selectedRange, $monthTotals),
            null === $comparison ? null : $this->totalsOf($selection, $comparison, $monthTotals),
            $selection->comparison->startsBeforeData,
            $monthNoShows,
            $this->noShowsOf($selection, $selection->selectedRange, $monthNoShows),
            null === $comparison ? null : $this->noShowsOf($selection, $comparison, $monthNoShows),
        );
    }

    /**
     * Gives the totals of a period. A period that is a month of the history uses the totals of
     * that month.
     *
     * @param list<DayTotalsDto> $monthTotals in the order of the months of the selection
     */
    private function totalsOf(PeriodSelectionDto $selection, DateRangeDto $range, array $monthTotals): DayTotalsDto
    {
        $month = $selection->monthIndexOf($range);

        return null === $month ? $this->totals->sum($range, $selection->filter->supplier) : $monthTotals[$month];
    }

    /**
     * Gives the no-shows of a period, as totalsOf() gives the totals.
     *
     * @param list<int> $monthNoShows in the order of the months of the selection
     */
    private function noShowsOf(PeriodSelectionDto $selection, DateRangeDto $range, array $monthNoShows): int
    {
        $month = $selection->monthIndexOf($range);

        return null === $month ? $this->causes->sumNoShows($range, $selection->filter->supplier) : $monthNoShows[$month];
    }
}
