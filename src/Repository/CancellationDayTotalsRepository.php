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
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Adds the cancelled trips of the channels and the categories. The query applies
 * CountedRouteFilter, so the routes of an ignored sub-agreement are left out, and the supplier
 * filter applies. The counts of the notice are correct only for the current notice limit, as in
 * RouteDayTotalsRepository. See "Data model" in docs/architecture.md.
 *
 * @extends ServiceEntityRepository<CancellationDayTotals>
 */
class CancellationDayTotalsRepository extends ServiceEntityRepository
{
    /**
     * @param int $noticeMinutes the value of APP_CANCELLATION_NOTICE_MINUTES
     */
    public function __construct(
        ManagerRegistry $registry,
        private readonly CountedRouteFilter $countedRoutes,
        #[Autowire(param: 'app.cancellation_notice_minutes')]
        private readonly int $noticeMinutes,
    ) {
        parent::__construct($registry, CancellationDayTotals::class);
    }

    /**
     * Gives the sum of each channel and category in the range. A channel and category with no
     * rows has no item. The query also counts the rows with another notice limit, so that the
     * check needs no extra query.
     *
     * @param ?int $supplierId the id of a supplier, or null for all suppliers
     *
     * @return list<CancellationCauseCountDto> in no fixed order
     *
     * @throws OtherSettingException if a row was built with another notice limit
     */
    public function sumOfEachCause(DateRangeDto $range, ?int $supplierId = null): array
    {
        $builder = $this->createQueryBuilder('totals')
            ->select(
                'totals.channel AS channel',
                'totals.category AS category',
                'SUM(totals.cancelledTrips) AS cancelledTrips',
                'SUM(totals.cancelledInTimeTrips) AS cancelledInTimeTrips',
                'SUM(totals.cancelledLateTrips) AS cancelledLateTrips',
                'SUM(CASE WHEN totals.noticeMinutes = :notice THEN 0 ELSE 1 END) AS otherNotice',
            )
            ->where('totals.serviceDate BETWEEN :first AND :last')
            ->groupBy('totals.channel, totals.category')
            ->setParameter('first', $range->firstDate, Types::DATE_IMMUTABLE)
            ->setParameter('last', $range->lastDate, Types::DATE_IMMUTABLE)
            ->setParameter('notice', $this->noticeMinutes);

        /** @var list<array{channel: ?string, category: ?string, cancelledTrips: int|string, cancelledInTimeTrips: int|string, cancelledLateTrips: int|string, otherNotice: int|string}> $rows */
        $rows = $this->countedRoutes->apply($builder, 'totals.route', $supplierId)->getQuery()->getArrayResult();

        $sums = [];
        foreach ($rows as $row) {
            // MariaDB can give a sum as text. The rows from before the counters of the notice have
            // the limit -1, so they also ask for a build.
            if (0 !== (int) $row['otherNotice']) {
                throw new OtherSettingException(OtherSettingException::NOTICE, $this->noticeMinutes);
            }
            $sums[] = new CancellationCauseCountDto($row['channel'], $row['category'], (int) $row['cancelledTrips'], (int) $row['cancelledInTimeTrips'], (int) $row['cancelledLateTrips']);
        }

        return $sums;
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
