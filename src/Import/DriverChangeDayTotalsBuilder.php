<?php

declare(strict_types=1);

namespace App\Import;

use App\Entity\DriverChangeDayTotals;
use App\Entity\Route;
use App\Report\DateRangeDto;
use App\Repository\DriverChangeDayTotalsRepository;
use App\Repository\StopRowRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Builds the driver changes of each route and day again from the stored stop rows. The rule finds
 * the fixed driver from the trips of a whole calendar month, so the builder always builds full
 * months. The rows are derived data, and hold no person id and no driver id. See "Pipeline" in
 * docs/architecture.md.
 *
 * @phpstan-import-type DayCount from FixedDriverCalculator
 */
final readonly class DriverChangeDayTotalsBuilder
{
    /**
     * The number of rows to write before the entity manager forgets them, so that the memory use
     * does not grow with the range.
     */
    private const int GROUP_SIZE = 500;

    /**
     * @param int $minTrips   the value of APP_FIXED_DRIVER_MIN_TRIPS
     * @param int $minPercent the value of APP_FIXED_DRIVER_MIN_PERCENT
     */
    public function __construct(
        private DriverChangeDayTotalsRepository $totals,
        private StopRowRepository $stopRows,
        private EntityManagerInterface $entityManager,
        #[Autowire(param: 'app.fixed_driver_min_trips')]
        private int $minTrips,
        #[Autowire(param: 'app.fixed_driver_min_percent')]
        private int $minPercent,
    ) {
    }

    /**
     * Builds the full months of the range: from the first day of the month of the first date to
     * the last day of the month of the last date.
     *
     * @return int the number of built rows
     *
     * @throws \LogicException if a setting of the rule is not valid
     */
    public function rebuild(DateRangeDto $range): int
    {
        $calculator = new FixedDriverCalculator($this->minTrips, $this->minPercent);
        $months = DateRangeDto::create(
            $range->firstDate->modify('first day of this month'),
            $range->lastDate->modify('last day of this month'),
        );
        $this->totals->deleteInRange($months);

        return $this->write($calculator, $months);
    }

    /**
     * Builds all months of the stored stop rows. It first deletes all rows, so that no month with
     * no stop rows keeps a count.
     *
     * @return int the number of built rows
     *
     * @throws \LogicException if a setting of the rule is not valid
     */
    public function rebuildAll(): int
    {
        $calculator = new FixedDriverCalculator($this->minTrips, $this->minPercent);
        $this->totals->deleteAll();
        $span = $this->stopRows->dateSpan();

        return null === $span ? 0 : $this->write($calculator, DateRangeDto::create(
            $span[0]->modify('first day of this month'),
            $span[1]->modify('last day of this month'),
        ));
    }

    /**
     * Counts one month at a time, so that the memory use does not grow with the range.
     *
     * @param DateRangeDto $months full months
     */
    private function write(FixedDriverCalculator $calculator, DateRangeDto $months): int
    {
        $built = 0;
        for ($first = $months->firstDate; $first <= $months->lastDate; $first = $first->modify('first day of next month')) {
            $month = DateRangeDto::create($first, $first->modify('last day of this month'));
            $days = $calculator->count($this->stopRows->findTripsForDriverChanges($month));
            foreach (array_chunk($days, self::GROUP_SIZE) as $group) {
                $this->writeGroup($group);
            }
            $built += \count($days);
        }

        return $built;
    }

    /**
     * Saves the rows of a group, and then the entity manager forgets them. The routes stay managed.
     *
     * @param list<DayCount> $days
     */
    private function writeGroup(array $days): void
    {
        $rows = [];
        foreach ($days as $day) {
            /** @var Route $route a stop row refers to the route, so the route exists */
            $route = $this->entityManager->getReference(Route::class, $day['route']);
            $row = new DriverChangeDayTotals($route, $day['serviceDate'], $day['regularTrips'], $day['fixedDriverTrips'], $day['driverChanges'], $this->minTrips, $this->minPercent);
            $this->entityManager->persist($row);
            $rows[] = $row;
        }
        $this->entityManager->flush();
        foreach ($rows as $row) {
            $this->entityManager->detach($row);
        }
    }
}
