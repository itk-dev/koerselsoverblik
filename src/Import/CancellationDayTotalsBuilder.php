<?php

declare(strict_types=1);

namespace App\Import;

use App\Entity\CancellationDayTotals;
use App\Entity\Route;
use App\Repository\CancellationDayTotalsRepository;
use App\Repository\StopRowRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Builds the cancelled trips of each route, day, channel and category of a date range again from
 * the stored stop rows. The rows are derived data, so they hold nothing that the stop rows do not
 * hold. See "Pipeline" in docs/architecture.md.
 */
final readonly class CancellationDayTotalsBuilder
{
    /**
     * The number of rows to write before the entity manager forgets them, so that the memory use
     * does not grow with the range.
     */
    private const int GROUP_SIZE = 500;

    private const int SECONDS_IN_A_MINUTE = 60;

    /**
     * @param int $noticeMinutes the value of APP_CANCELLATION_NOTICE_MINUTES
     */
    public function __construct(
        private CancellationDayTotalsRepository $totals,
        private StopRowRepository $stopRows,
        private EntityManagerInterface $entityManager,
        #[Autowire(param: 'app.cancellation_notice_minutes')]
        private int $noticeMinutes,
    ) {
    }

    /**
     * Deletes the rows of the range, and builds one row for each route, date, channel and
     * category that has cancelled trips in the range.
     *
     * @return int the number of built rows
     *
     * @throws \LogicException if the notice limit is negative
     */
    public function rebuild(ImportRangeDto $range): int
    {
        // A negative limit makes a cancellation after the planned time count as in time, and -1
        // is the value of the rows from before the counters of the notice.
        if ($this->noticeMinutes < 0) {
            throw new \LogicException(\sprintf('APP_CANCELLATION_NOTICE_MINUTES must be 0 or more, not %d.', $this->noticeMinutes));
        }

        $this->totals->deleteInRange($range);

        $counts = $this->stopRows->countCancellationDayTotals($range, $this->noticeMinutes * self::SECONDS_IN_A_MINUTE);
        foreach (array_chunk($counts, self::GROUP_SIZE) as $group) {
            $this->write($group);
        }

        return \count($counts);
    }

    /**
     * Saves the rows of a group, and then the entity manager forgets them. The routes stay managed.
     *
     * @param list<array{route: int, serviceDate: \DateTimeImmutable, channel: ?string, category: ?string, cancelledTrips: int, cancelledInTimeTrips: int, cancelledLateTrips: int}> $counts
     */
    private function write(array $counts): void
    {
        $rows = [];
        foreach ($counts as $count) {
            /** @var Route $route a stop row refers to the route, so the route exists */
            $route = $this->entityManager->getReference(Route::class, $count['route']);
            $row = new CancellationDayTotals($route, $count['serviceDate'], $count['channel'], $count['category'], $count['cancelledTrips'], $count['cancelledInTimeTrips'], $count['cancelledLateTrips'], $this->noticeMinutes);
            $this->entityManager->persist($row);
            $rows[] = $row;
        }
        $this->entityManager->flush();
        foreach ($rows as $row) {
            $this->entityManager->detach($row);
        }
    }
}
