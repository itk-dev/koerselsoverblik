<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\CancellationDayTotals;
use App\Import\ImportRangeDto;
use App\Report\CancellationCauseCountDto;
use App\Report\DateRangeDto;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\Persistence\ManagerRegistry;

/**
 * Adds the cancelled trips of the channels and the categories. The query applies
 * CountedRouteFilter, so the routes of an ignored sub-agreement are left out, and the supplier
 * filter applies. See "Data model" in docs/architecture.md.
 *
 * @extends ServiceEntityRepository<CancellationDayTotals>
 */
class CancellationDayTotalsRepository extends ServiceEntityRepository
{
    public function __construct(
        ManagerRegistry $registry,
        private readonly CountedRouteFilter $countedRoutes,
    ) {
        parent::__construct($registry, CancellationDayTotals::class);
    }

    /**
     * Gives the sum of each channel and category in the range. A channel and category with no
     * rows has no item.
     *
     * @param ?int $supplierId the id of a supplier, or null for all suppliers
     *
     * @return list<CancellationCauseCountDto> in no fixed order
     */
    public function sumOfEachCause(DateRangeDto $range, ?int $supplierId = null): array
    {
        $builder = $this->createQueryBuilder('totals')
            ->select('totals.channel AS channel', 'totals.category AS category', 'SUM(totals.cancelledTrips) AS cancelledTrips')
            ->where('totals.serviceDate BETWEEN :first AND :last')
            ->groupBy('totals.channel, totals.category')
            ->setParameter('first', $range->firstDate, Types::DATE_IMMUTABLE)
            ->setParameter('last', $range->lastDate, Types::DATE_IMMUTABLE);

        /** @var list<array{channel: ?string, category: ?string, cancelledTrips: int|string}> $rows */
        $rows = $this->countedRoutes->apply($builder, 'totals.route', $supplierId)->getQuery()->getArrayResult();

        // MariaDB can give a sum as text.
        return array_map(static fn (array $row): CancellationCauseCountDto => new CancellationCauseCountDto($row['channel'], $row['category'], (int) $row['cancelledTrips']), $rows);
    }

    /**
     * Deletes the rows in the range.
     */
    public function deleteInRange(ImportRangeDto $range): void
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
}
