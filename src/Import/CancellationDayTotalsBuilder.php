<?php

declare(strict_types=1);

namespace App\Import;

use App\Entity\CancellationDayTotals;
use App\Entity\Route;
use App\Repository\CancellationDayTotalsRepository;
use App\Repository\StopRowRepository;
use Doctrine\ORM\EntityManagerInterface;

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

    public function __construct(
        private CancellationDayTotalsRepository $totals,
        private StopRowRepository $stopRows,
        private EntityManagerInterface $entityManager,
    ) {
    }

    /**
     * Deletes the rows of the range, and builds one row for each route, date, channel and
     * category that has cancelled trips in the range.
     *
     * @return int the number of built rows
     */
    public function rebuild(ImportRangeDto $range): int
    {
        $this->totals->deleteInRange($range);

        $counts = $this->stopRows->countCancellationDayTotals($range);
        foreach (array_chunk($counts, self::GROUP_SIZE) as $group) {
            $this->write($group);
        }

        return \count($counts);
    }

    /**
     * Saves the rows of a group, and then the entity manager forgets them. The routes stay managed.
     *
     * @param list<array{route: int, serviceDate: \DateTimeImmutable, channel: ?string, category: ?string, cancelledTrips: int}> $counts
     */
    private function write(array $counts): void
    {
        $rows = [];
        foreach ($counts as $count) {
            /** @var Route $route a stop row refers to the route, so the route exists */
            $route = $this->entityManager->getReference(Route::class, $count['route']);
            $row = new CancellationDayTotals($route, $count['serviceDate'], $count['channel'], $count['category'], $count['cancelledTrips']);
            $this->entityManager->persist($row);
            $rows[] = $row;
        }
        $this->entityManager->flush();
        foreach ($rows as $row) {
            $this->entityManager->detach($row);
        }
    }
}
