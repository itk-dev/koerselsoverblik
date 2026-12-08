<?php

declare(strict_types=1);

namespace App\Report;

use App\Repository\DriverChangeDayTotalsRepository;
use App\Repository\OtherSettingException;
use App\Repository\RouteRepository;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Calculates the driver changes of the punctuality page from the totals of each route and day.
 * The import counts them. See "Driver changes" in docs/charts.md.
 */
final readonly class DriverChangeCalculator
{
    /**
     * @param int $minTrips   the value of APP_FIXED_DRIVER_MIN_TRIPS
     * @param int $minPercent the value of APP_FIXED_DRIVER_MIN_PERCENT
     */
    public function __construct(
        private DriverChangeDayTotalsRepository $totals,
        private RouteRepository $routes,
        #[Autowire(param: 'app.fixed_driver_min_trips')]
        private int $minTrips,
        #[Autowire(param: 'app.fixed_driver_min_percent')]
        private int $minPercent,
    ) {
    }

    /**
     * The supplier filter applies to the period, the comparison and the months. The sums of each
     * supplier are always of all suppliers, as in the other supplier tables.
     *
     * @throws OtherSettingException if a row was built with another rule of the fixed driver
     */
    public function calculate(PeriodSelectionDto $selection): DriverChangesDto
    {
        $supplier = $selection->filter->supplier;
        // One query gives all months, so that the page does not calculate each month by itself.
        $byMonth = $this->totals->sumByMonth($selection->monthsRange(), $supplier);
        $history = array_map(static fn (MonthDto $item): DriverChangeCountDto => $byMonth[$item->query()] ?? DriverChangeCountDto::empty(), $selection->months);

        return new DriverChangesDto(
            $this->totals->sum($selection->selectedRange, $supplier),
            $this->comparison($selection, $history),
            $history,
            $this->suppliers($selection->selectedRange),
            $this->minTrips,
            $this->minPercent,
        );
    }

    /**
     * @param non-empty-list<DriverChangeCountDto> $history
     */
    private function comparison(PeriodSelectionDto $selection, array $history): ?DriverChangeCountDto
    {
        $range = $selection->comparisonRange;
        if (null === $range) {
            return null;
        }
        $month = $selection->monthIndexOf($range);

        return null === $month ? $this->totals->sum($range, $selection->filter->supplier) : $history[$month];
    }

    /**
     * @return array<string, DriverChangeCountDto> keyed by the supplier name, or '' for "Unknown"
     */
    private function suppliers(DateRangeDto $range): array
    {
        $byRoute = $this->totals->sumOfEachRoute($range);
        $routes = $this->routes->findWithSuppliers(array_keys($byRoute));

        $bySupplier = [];
        foreach ($byRoute as $routeId => $count) {
            // The routes of a sub-agreement with no supplier count as "Unknown".
            $name = $routes[$routeId]->getSubAgreement()->getSupplier()?->getName() ?? '';
            $bySupplier[$name] = ($bySupplier[$name] ?? DriverChangeCountDto::empty())->add($count);
        }

        return $bySupplier;
    }
}
