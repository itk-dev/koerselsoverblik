<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\DriverChangeDayTotals;
use App\Report\DateRangeDto;
use App\Report\DriverChangeCountDto;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Adds the counts of the driver changes. Each query applies CountedRouteFilter, so the routes of an
 * ignored sub-agreement are left out, and the supplier filter applies. The counts are correct only
 * for the current rule of the fixed driver. See "Data model" in docs/architecture.md.
 *
 * @extends ServiceEntityRepository<DriverChangeDayTotals>
 */
class DriverChangeDayTotalsRepository extends ServiceEntityRepository
{
    /**
     * @param int $minTrips   the value of APP_FIXED_DRIVER_MIN_TRIPS
     * @param int $minPercent the value of APP_FIXED_DRIVER_MIN_PERCENT
     */
    public function __construct(
        ManagerRegistry $registry,
        private readonly CountedRouteFilter $countedRoutes,
        #[Autowire(param: 'app.fixed_driver_min_trips')]
        private readonly int $minTrips,
        #[Autowire(param: 'app.fixed_driver_min_percent')]
        private readonly int $minPercent,
    ) {
        parent::__construct($registry, DriverChangeDayTotals::class);
    }

    /**
     * Gives the sum of the range.
     *
     * @param ?int $supplierId the id of a supplier, or null for all suppliers
     *
     * @throws OtherSettingException if a row was built with another rule of the fixed driver
     */
    public function sum(DateRangeDto $range, ?int $supplierId = null): DriverChangeCountDto
    {
        /** @var array<string, int|string|null> $row */
        $row = $this->sumQuery($range, $supplierId)->getQuery()->getSingleResult();

        return $this->countOf($row);
    }

    /**
     * Gives the sum of each month in the range. A month with no rows has no item.
     *
     * @param ?int $supplierId the id of a supplier, or null for all suppliers
     *
     * @return array<string, DriverChangeCountDto> keyed by the month as YYYY-MM, as MonthDto::query()
     *
     * @throws OtherSettingException if a row was built with another rule of the fixed driver
     */
    public function sumByMonth(DateRangeDto $range, ?int $supplierId = null): array
    {
        /** @var list<array<string, int|string|null>> $rows */
        $rows = $this->sumQuery($range, $supplierId)
            ->addSelect(MonthKey::of('totals.serviceDate').' AS month')
            ->groupBy('month')
            ->getQuery()
            ->getArrayResult();

        $sums = [];
        foreach ($rows as $row) {
            $sums[(string) $row['month']] = $this->countOf($row);
        }

        return $sums;
    }

    /**
     * Gives the sum of each route in the range, for all suppliers. A route with no rows has no
     * item.
     *
     * @return array<int, DriverChangeCountDto> keyed by the route id
     *
     * @throws OtherSettingException if a row was built with another rule of the fixed driver
     */
    public function sumOfEachRoute(DateRangeDto $range): array
    {
        /** @var list<array<string, int|string|null>> $rows */
        $rows = $this->sumQuery($range, null)
            ->addSelect('IDENTITY(totals.route) AS route')
            ->groupBy('totals.route')
            ->getQuery()
            ->getArrayResult();

        $sums = [];
        foreach ($rows as $row) {
            // MariaDB can give an id as text.
            $sums[(int) $row['route']] = $this->countOf($row);
        }

        return $sums;
    }

    /**
     * Deletes the rows in the range.
     */
    public function deleteInRange(DateRangeDto $range): void
    {
        $this->createQueryBuilder('totals')
            ->delete()
            ->where('totals.serviceDate BETWEEN :first AND :last')
            ->setParameter('first', $range->firstDate, Types::DATE_IMMUTABLE)
            ->setParameter('last', $range->lastDate, Types::DATE_IMMUTABLE)
            ->getQuery()
            ->execute();
    }

    /**
     * Deletes all rows, before a build of all dates.
     */
    public function deleteAll(): void
    {
        $this->createQueryBuilder('totals')->delete()->getQuery()->execute();
    }

    /**
     * Makes the query of the sums. It also counts the rows with another rule, so that the check
     * needs no extra query.
     */
    private function sumQuery(DateRangeDto $range, ?int $supplierId): QueryBuilder
    {
        $builder = $this->createQueryBuilder('totals')
            ->select(
                'SUM(totals.regularTrips) AS regularTrips',
                'SUM(totals.fixedDriverTrips) AS fixedDriverTrips',
                'SUM(totals.driverChanges) AS driverChanges',
                'SUM(CASE WHEN totals.minTrips = :minTrips AND totals.minPercent = :minPercent THEN 0 ELSE 1 END) AS otherRule',
            )
            ->where('totals.serviceDate BETWEEN :first AND :last')
            ->setParameter('first', $range->firstDate, Types::DATE_IMMUTABLE)
            ->setParameter('last', $range->lastDate, Types::DATE_IMMUTABLE)
            ->setParameter('minTrips', $this->minTrips)
            ->setParameter('minPercent', $this->minPercent);

        return $this->countedRoutes->apply($builder, 'totals.route', $supplierId);
    }

    /**
     * @param array<string, int|string|null> $row
     *
     * @throws OtherSettingException if a row was built with another rule of the fixed driver
     */
    private function countOf(array $row): DriverChangeCountDto
    {
        // MariaDB can give a sum as text, and a sum of no rows is null.
        if (0 !== (int) $row['otherRule']) {
            throw OtherSettingException::fixedDriverRuleChanged();
        }

        return new DriverChangeCountDto((int) $row['regularTrips'], (int) $row['fixedDriverTrips'], (int) $row['driverChanges']);
    }
}
