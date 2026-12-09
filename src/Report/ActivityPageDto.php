<?php

declare(strict_types=1);

namespace App\Report;

/**
 * The figures of the activity page: the totals of the selected period, of the comparison period,
 * and of the 12 months up to the period for the sparklines and the charts.
 */
final readonly class ActivityPageDto
{
    /**
     * @param non-empty-list<MonthDto>     $months              the months of the history, the oldest first
     * @param non-empty-list<DayTotalsDto> $monthTotals         the totals of each month, in the order of the months
     * @param DayTotalsDto                 $selected            the totals of the selected period
     * @param ?DayTotalsDto                $comparison          the totals of the comparison period, or null if it has no data
     * @param bool                         $comparisonIsPartial true if the comparison period starts before the data, so that its counts are not compared
     * @param non-empty-list<int>          $monthNoShows        the no-shows of each month, in the order of the months
     * @param int                          $selectedNoShows     the no-shows of the selected period
     * @param ?int                         $comparisonNoShows   the no-shows of the comparison period, or null if it has no data
     */
    public function __construct(
        public array $months,
        public array $monthTotals,
        public DayTotalsDto $selected,
        public ?DayTotalsDto $comparison,
        public bool $comparisonIsPartial,
        public array $monthNoShows,
        public int $selectedNoShows,
        public ?int $comparisonNoShows,
    ) {
    }

    public function trips(): CountTrendDto
    {
        return $this->trend(static fn (DayTotalsDto $totals): int => $totals->trips);
    }

    public function completed(): CountTrendDto
    {
        return $this->trend(static fn (DayTotalsDto $totals): int => $totals->completedTrips);
    }

    /**
     * The route runs that are not cancelled, also a run with no citizen in the car.
     */
    public function runs(): CountTrendDto
    {
        return $this->trend(static fn (DayTotalsDto $totals): int => $totals->notCancelledRuns);
    }

    /**
     * Gives the share of the cancelled trips of all trips, with the change in percentage points.
     */
    public function cancelled(): ShareTrendDto
    {
        return $this->share(static fn (DayTotalsDto $totals): ?float => $totals->cancelledPercent());
    }

    /**
     * Gives the share of the trips that were cancelled too late, of all trips, with the change in
     * percentage points.
     */
    public function cancelledLate(): ShareTrendDto
    {
        return $this->share(static fn (DayTotalsDto $totals): ?float => $totals->cancelledLatePercent());
    }

    /**
     * The trips where the car came, but the citizen was not there. They are a part of the trips
     * that were cancelled too late. Fewer no-shows are better.
     */
    public function noShows(): CountTrendDto
    {
        // The no-shows come from other totals, so a period with no trips has no value, as in
        // trend(). A no-show is late, so a period with unknown late cancellations has no value.
        $valueOf = static fn (?DayTotalsDto $totals, ?int $noShows): ?int => null === $totals || 0 === $totals->trips || null === $totals->knownCancelledLateTrips() ? null : $noShows;

        return $this->countTrend(
            $valueOf($this->selected, $this->selectedNoShows),
            $this->comparisonIsPartial ? null : $valueOf($this->comparison, $this->comparisonNoShows),
            array_map($valueOf, $this->monthTotals, $this->monthNoShows),
        );
    }

    /**
     * Tells if the selected period or a month has cancelled trips with no notice. Only then do
     * the bar and the columns show them as a part.
     */
    public function hasCancelledWithNoNotice(): bool
    {
        return array_any([$this->selected, ...$this->monthTotals], static fn (DayTotalsDto $totals): bool => $totals->cancelledUnknownTrips() > 0);
    }

    /**
     * A share is also compared with a comparison period that starts before the data.
     *
     * @param \Closure(DayTotalsDto): ?float $value
     */
    private function share(\Closure $value): ShareTrendDto
    {
        $current = $value($this->selected);
        $before = null === $this->comparison ? null : $value($this->comparison);

        return new ShareTrendDto(
            $current,
            null === $current || null === $before ? null : $current - $before,
            array_map($value, $this->monthTotals),
        );
    }

    /**
     * A period with no trips has no data, so its value is null, not 0.
     *
     * @param \Closure(DayTotalsDto): int $value
     */
    private function trend(\Closure $value): CountTrendDto
    {
        $valueOf = static fn (?DayTotalsDto $totals): ?int => null === $totals || 0 === $totals->trips ? null : $value($totals);

        return $this->countTrend(
            $valueOf($this->selected),
            $this->comparisonIsPartial ? null : $valueOf($this->comparison),
            array_map($valueOf, $this->monthTotals),
        );
    }

    /**
     * @param list<?int> $history the count of each month, or null if the month has no data
     */
    private function countTrend(?int $current, ?int $before, array $history): CountTrendDto
    {
        return new CountTrendDto(
            $current,
            null === $current || null === $before ? null : $current - $before,
            // No return type: then only the cast makes the values floats, and a test can see it.
            array_map(static fn (?int $item) => null === $item ? null : (float) $item, $history),
        );
    }
}
