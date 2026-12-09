<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\CancellationBreakdownDayTotals;
use App\Import\ImportRangeDto;
use App\Import\Mapping\StopType;
use App\Report\CancellationBreakdownCountDto;
use App\Report\CancellationNoticeBand;
use App\Report\CancellationTimeBand;
use App\Report\DateRangeDto;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Adds the cancelled stops of the locations, the stop types, the time bands and the notice bands.
 * The query applies CountedRouteFilter, so the routes of an ignored sub-agreement are left out, and
 * the supplier filter applies. The notice bands are correct only for the current notice limit, as
 * in CancellationDayTotalsRepository. See "Data model" in docs/architecture.md.
 *
 * @extends ServiceEntityRepository<CancellationBreakdownDayTotals>
 */
class CancellationBreakdownDayTotalsRepository extends ServiceEntityRepository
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
        parent::__construct($registry, CancellationBreakdownDayTotals::class);
    }

    /**
     * Gives the sum of each location, stop type, time band and notice band in the range. A group
     * with no rows has no item. The query also counts the rows with another notice limit, so that
     * the check needs no extra query.
     *
     * @param ?int $supplierId the id of a supplier, or null for all suppliers
     *
     * @return list<CancellationBreakdownCountDto> in no fixed order
     *
     * @throws OtherSettingException if a row was built with another notice limit
     */
    public function sumOfEachGroup(DateRangeDto $range, ?int $supplierId = null): array
    {
        $builder = $this->createQueryBuilder('totals')
            ->select(
                'totals.locationName AS location',
                'totals.stopType AS stopType',
                'totals.timeBand AS timeBand',
                'totals.noticeBand AS noticeBand',
                'SUM(totals.cancelledStops) AS cancelledStops',
                'SUM(CASE WHEN totals.noticeMinutes = :notice THEN 0 ELSE 1 END) AS otherNotice',
            )
            ->where('totals.serviceDate BETWEEN :first AND :last')
            ->groupBy('totals.locationName, totals.stopType, totals.timeBand, totals.noticeBand')
            ->setParameter('first', $range->firstDate, Types::DATE_IMMUTABLE)
            ->setParameter('last', $range->lastDate, Types::DATE_IMMUTABLE)
            ->setParameter('notice', $this->noticeMinutes);

        /** @var list<array{location: ?string, stopType: StopType, timeBand: CancellationTimeBand, noticeBand: CancellationNoticeBand, cancelledStops: int|string, otherNotice: int|string}> $rows */
        $rows = $this->countedRoutes->apply($builder, 'totals.route', $supplierId)->getQuery()->getArrayResult();

        $sums = [];
        foreach ($rows as $row) {
            // MariaDB can give a sum as text.
            if (0 !== (int) $row['otherNotice']) {
                throw new OtherSettingException(OtherSettingException::NOTICE, $this->noticeMinutes);
            }
            $sums[] = new CancellationBreakdownCountDto($row['location'], $row['stopType'], $row['timeBand'], $row['noticeBand'], (int) $row['cancelledStops']);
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
