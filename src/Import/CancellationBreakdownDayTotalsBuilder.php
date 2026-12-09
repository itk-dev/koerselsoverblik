<?php

declare(strict_types=1);

namespace App\Import;

use App\Entity\CancellationBreakdownDayTotals;
use App\Entity\Route;
use App\Import\Mapping\StopType;
use App\Report\CancellationNoticeBand;
use App\Report\CancellationTimeBand;
use App\Repository\CancellationBreakdownDayTotalsRepository;
use App\Repository\StopRowRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Builds the cancelled stops of each route, day, location, stop type, time band and notice band of
 * a date range again from the stored stop rows. The rows are derived data, so they hold nothing
 * that the stop rows do not hold. See "Pipeline" in docs/architecture.md.
 */
final readonly class CancellationBreakdownDayTotalsBuilder
{
    /**
     * The number of rows to write before the entity manager forgets them, so that the memory use
     * does not grow with the range.
     */
    private const int GROUP_SIZE = 500;

    private const int SECONDS_IN_A_MINUTE = 60;

    /**
     * The lower edge of the fixed notice band from 3 hours. The notice limit must be less, else
     * the late band swallows the band up to 3 hours.
     */
    private const int THREE_HOURS_IN_MINUTES = 180;

    /**
     * @param int $noticeMinutes the value of APP_CANCELLATION_NOTICE_MINUTES
     */
    public function __construct(
        private CancellationBreakdownDayTotalsRepository $totals,
        private StopRowRepository $stopRows,
        private EntityManagerInterface $entityManager,
        #[Autowire(param: 'app.cancellation_notice_minutes')]
        private int $noticeMinutes,
    ) {
    }

    /**
     * Deletes the rows of the range, and builds one row for each route, date, location, stop type,
     * time band and notice band that has cancelled stops in the range.
     *
     * @return int the number of built rows
     *
     * @throws \LogicException if the notice limit is negative, or 3 hours or more
     */
    public function rebuild(ImportRangeDto $range): int
    {
        // A negative limit makes a cancellation after the planned time count as in time.
        if ($this->noticeMinutes < 0) {
            throw new \LogicException(\sprintf('APP_CANCELLATION_NOTICE_MINUTES must be 0 or more, not %d.', $this->noticeMinutes));
        }
        if ($this->noticeMinutes >= self::THREE_HOURS_IN_MINUTES) {
            throw new \LogicException(\sprintf('APP_CANCELLATION_NOTICE_MINUTES must be less than %d for the notice bands of the activity page, not %d.', self::THREE_HOURS_IN_MINUTES, $this->noticeMinutes));
        }

        $this->totals->deleteInRange($range);

        $groups = $this->groups($this->stopRows->findCancelledStopsForBreakdown($range));
        foreach (array_chunk($groups, self::GROUP_SIZE) as $group) {
            $this->write($group);
        }

        return \count($groups);
    }

    /**
     * Counts the stops of each group.
     *
     * @param list<array{route: int, serviceDate: \DateTimeImmutable, location: ?string, stopType: StopType, plannedTime: \DateTimeImmutable, notice: ?int}> $stops
     *
     * @return array<string, array{route: int, serviceDate: \DateTimeImmutable, location: ?string, stopType: StopType, timeBand: CancellationTimeBand, noticeBand: CancellationNoticeBand, cancelledStops: int}> keyed by the group
     */
    private function groups(array $stops): array
    {
        $lateSeconds = $this->noticeMinutes * self::SECONDS_IN_A_MINUTE;
        $groups = [];
        foreach ($stops as $stop) {
            $timeBand = CancellationTimeBand::fromPlannedTime($stop['plannedTime']);
            $noticeBand = CancellationNoticeBand::fromNotice($stop['notice'], $lateSeconds);
            // json_encode() and not a concatenation, so that no value can make two groups one key.
            $key = json_encode([$stop['route'], $stop['serviceDate']->format('Y-m-d'), $stop['location'], $stop['stopType']->value, $timeBand->value, $noticeBand->value], \JSON_THROW_ON_ERROR);
            $groups[$key] ??= [
                'route' => $stop['route'],
                'serviceDate' => $stop['serviceDate'],
                'location' => $stop['location'],
                'stopType' => $stop['stopType'],
                'timeBand' => $timeBand,
                'noticeBand' => $noticeBand,
                'cancelledStops' => 0,
            ];
            ++$groups[$key]['cancelledStops'];
        }

        return $groups;
    }

    /**
     * Saves the rows of a group, and then the entity manager forgets them. The routes stay managed.
     *
     * @param list<array{route: int, serviceDate: \DateTimeImmutable, location: ?string, stopType: StopType, timeBand: CancellationTimeBand, noticeBand: CancellationNoticeBand, cancelledStops: int}> $groups
     */
    private function write(array $groups): void
    {
        $rows = [];
        foreach ($groups as $group) {
            /** @var Route $route a stop row refers to the route, so the route exists */
            $route = $this->entityManager->getReference(Route::class, $group['route']);
            $row = new CancellationBreakdownDayTotals($route, $group['serviceDate'], $group['location'], $group['stopType'], $group['timeBand'], $group['noticeBand'], $group['cancelledStops'], $this->noticeMinutes);
            $this->entityManager->persist($row);
            $rows[] = $row;
        }
        $this->entityManager->flush();
        foreach ($rows as $row) {
            $this->entityManager->detach($row);
        }
    }
}
