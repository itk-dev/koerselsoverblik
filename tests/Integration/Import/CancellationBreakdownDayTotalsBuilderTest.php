<?php

declare(strict_types=1);

namespace App\Tests\Integration\Import;

use App\Entity\CancellationBreakdownDayTotals;
use App\Entity\ImportBatch;
use App\Entity\Route;
use App\Entity\StopRow;
use App\Entity\SubAgreement;
use App\Import\CancellationBreakdownDayTotalsBuilder;
use App\Import\Extract\StopRowDto;
use App\Import\ImportRangeDto;
use App\Import\Mapping\StopStatus;
use App\Import\Mapping\StopType;
use App\Repository\CancellationBreakdownDayTotalsRepository;
use App\Repository\StopRowRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Events;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Checks that the builder stores the cancelled stops of each route, day, location, stop type,
 * time band and notice band of a range.
 */
final class CancellationBreakdownDayTotalsBuilderTest extends KernelTestCase
{
    private EntityManagerInterface $entityManager;

    private ?ImportBatch $batch = null;

    private int $rowKey = 0;

    protected function setUp(): void
    {
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        self::assertInstanceOf(EntityManagerInterface::class, $entityManager);
        $this->entityManager = $entityManager;
    }

    /**
     * The builder counts the cancelled pickups and the cancelled drop-offs, also at a home (no
     * location). A completed stop and a stop with no registration are not counted. Two stops with
     * the same group are one row. The same group on another route is another row.
     */
    public function testEachGroupHasOneRow(): void
    {
        $first = $this->route('A-01');
        $second = $this->route('B-01');
        $this->stop($first, '2026-01-05', StopType::Pickup, StopStatus::Cancelled, null, '07:00');
        $this->stop($first, '2026-01-05', StopType::Pickup, StopStatus::Cancelled, null, '07:30');
        $this->stop($first, '2026-01-05', StopType::DropOff, StopStatus::Cancelled, 'Skole A', '07:45');
        $this->stop($first, '2026-01-05', StopType::Pickup, StopStatus::Cancelled, 'Skole A', '14:00');
        $this->stop($first, '2026-01-05', StopType::Pickup, StopStatus::Completed, 'Skole A', '14:00');
        $this->stop($first, '2026-01-05', StopType::Pickup, StopStatus::Pending, 'Skole A', '14:00');
        $this->stop($second, '2026-01-05', StopType::Pickup, StopStatus::Cancelled, null, '07:00');
        $this->stop($second, '2026-01-06', StopType::DropOff, StopStatus::Cancelled, 'Skole B', '08:00');

        self::assertSame(5, $this->builder()->rebuild(self::range('2026-01-05', '2026-01-06')));

        self::assertSame([
            'A-01 2026-01-05 - pickup morning unknown' => 2,
            'A-01 2026-01-05 Skole A drop_off morning unknown' => 1,
            'A-01 2026-01-05 Skole A pickup midday unknown' => 1,
            'B-01 2026-01-05 - pickup morning unknown' => 1,
            'B-01 2026-01-06 Skole B drop_off morning unknown' => 1,
        ], $this->rows());
    }

    /**
     * The notice band uses the limit of 60 minutes of the test environment, and each row keeps the
     * limit. The planned time is 07:00.
     */
    public function testNoticeBands(): void
    {
        $route = $this->route('A-01');
        foreach (['2026-01-05 07:10', '2026-01-05 06:00', '2026-01-05 05:59', '2026-01-05 03:00', '2026-01-04 18:00', null] as $cancelledAt) {
            $this->stop($route, '2026-01-05', StopType::Pickup, StopStatus::Cancelled, null, '07:00', $cancelledAt);
        }

        self::assertSame(6, $this->builder()->rebuild(self::range('2026-01-05', '2026-01-05')));

        $this->entityManager->clear();
        $bands = [];
        foreach ($this->entityManager->getRepository(CancellationBreakdownDayTotals::class)->findAll() as $row) {
            $bands[$row->getNoticeBand()->value] = [$row->getCancelledStops(), $row->getNoticeMinutes()];
        }
        ksort($bands);
        self::assertSame([
            'after_planned_time' => [1, 60],
            'late' => [1, 60],
            'more_than_12_hours' => [1, 60],
            'unknown' => [1, 60],
            'up_to_12_hours' => [1, 60],
            'up_to_3_hours' => [1, 60],
        ], $bands);
    }

    /**
     * A negative limit makes a cancellation after the planned time count as in time. The builder
     * changes no rows.
     */
    public function testNegativeLimitIsRefused(): void
    {
        $totals = self::getContainer()->get(CancellationBreakdownDayTotalsRepository::class);
        $stopRows = self::getContainer()->get(StopRowRepository::class);
        self::assertInstanceOf(CancellationBreakdownDayTotalsRepository::class, $totals);
        self::assertInstanceOf(StopRowRepository::class, $stopRows);
        $this->stop($this->route('A-01'), '2026-01-05', StopType::Pickup, StopStatus::Cancelled, null, '07:00');
        $this->entityManager->flush();
        $builder = new CancellationBreakdownDayTotalsBuilder($totals, $stopRows, $this->entityManager, -1);

        try {
            $builder->rebuild(self::range('2026-01-05', '2026-01-05'));
            self::fail('The builder accepted a negative limit.');
        } catch (\LogicException $exception) {
            self::assertSame('APP_CANCELLATION_NOTICE_MINUTES must be 0 or more, not -1.', $exception->getMessage());
        }
        self::assertCount(0, $this->rows());
    }

    /**
     * A limit of 0 is the lowest limit that the builder accepts.
     */
    public function testZeroLimitIsAccepted(): void
    {
        $totals = self::getContainer()->get(CancellationBreakdownDayTotalsRepository::class);
        $stopRows = self::getContainer()->get(StopRowRepository::class);
        self::assertInstanceOf(CancellationBreakdownDayTotalsRepository::class, $totals);
        self::assertInstanceOf(StopRowRepository::class, $stopRows);
        $this->stop($this->route('A-01'), '2026-01-05', StopType::Pickup, StopStatus::Cancelled, null, '07:00');
        $this->entityManager->flush();

        self::assertSame(1, new CancellationBreakdownDayTotalsBuilder($totals, $stopRows, $this->entityManager, 0)->rebuild(self::range('2026-01-05', '2026-01-05')));
    }

    /**
     * The notice bands have fixed edges at 3 and 12 hours. A limit of 3 hours or more swallows the
     * band up to 3 hours, so the builder refuses it, and changes no rows.
     */
    public function testLimitOfThreeHoursOrMoreIsRefused(): void
    {
        $totals = self::getContainer()->get(CancellationBreakdownDayTotalsRepository::class);
        $stopRows = self::getContainer()->get(StopRowRepository::class);
        self::assertInstanceOf(CancellationBreakdownDayTotalsRepository::class, $totals);
        self::assertInstanceOf(StopRowRepository::class, $stopRows);
        $this->stop($this->route('A-01'), '2026-01-05', StopType::Pickup, StopStatus::Cancelled, null, '07:00');
        $this->entityManager->flush();
        new CancellationBreakdownDayTotalsBuilder($totals, $stopRows, $this->entityManager, 179)->rebuild(self::range('2026-01-05', '2026-01-05'));
        self::assertCount(1, $this->rows());

        try {
            new CancellationBreakdownDayTotalsBuilder($totals, $stopRows, $this->entityManager, 180)->rebuild(self::range('2026-01-05', '2026-01-05'));
            self::fail('The builder accepted a limit of 3 hours.');
        } catch (\LogicException $exception) {
            self::assertSame('APP_CANCELLATION_NOTICE_MINUTES must be less than 180 for the notice bands of the activity page, not 180.', $exception->getMessage());
        }
        self::assertCount(1, $this->rows());
    }

    /**
     * A rebuild deletes and builds the rows of its range only. A date with no cancelled stops gets
     * no row.
     */
    public function testRebuildChangesOnlyItsRange(): void
    {
        $route = $this->route('A-01');
        $this->stop($route, '2026-01-05', StopType::Pickup, StopStatus::Cancelled, null, '07:00');
        $this->stop($route, '2026-01-06', StopType::Pickup, StopStatus::Cancelled, null, '07:00');
        self::assertSame(2, $this->builder()->rebuild(self::range('2026-01-05', '2026-01-06')));

        $this->entityManager->getConnection()->executeStatement('DELETE FROM stop_row WHERE service_date = ?', ['2026-01-06']);

        self::assertSame(0, $this->builder()->rebuild(self::range('2026-01-06', '2026-01-06')));
        self::assertSame(['A-01 2026-01-05 - pickup morning unknown'], array_keys($this->rows()));
    }

    /**
     * The builder writes the rows in groups, so the memory use does not grow with the range. The
     * entity manager forgets the written rows.
     */
    public function testMoreRowsThanOneGroupAreAllStoredAndForgotten(): void
    {
        $route = $this->route('A-01');
        for ($number = 1; $number <= 600; ++$number) {
            $this->stop($route, '2026-01-05', StopType::DropOff, StopStatus::Cancelled, 'Skole '.$number, '07:00');
        }
        $builder = $this->builder();
        $flushes = new FlushCounter();
        $this->entityManager->getEventManager()->addEventListener(Events::postFlush, $flushes);

        $built = $builder->rebuild(self::range('2026-01-05', '2026-01-05'));

        // One flush for the full group, and one for the rows after it.
        self::assertSame(2, $flushes->count);
        self::assertSame(600, $built);
        self::assertCount(0, $this->entityManager->getUnitOfWork()->getIdentityMap()[CancellationBreakdownDayTotals::class] ?? []);
        self::assertCount(600, $this->rows());
    }

    public function testDeleteAllDeletesAllRows(): void
    {
        $route = $this->route('A-01');
        $this->stop($route, '2026-01-05', StopType::Pickup, StopStatus::Cancelled, null, '07:00');
        $this->builder()->rebuild(self::range('2026-01-05', '2026-01-05'));
        $totals = $this->entityManager->getRepository(CancellationBreakdownDayTotals::class);
        self::assertInstanceOf(CancellationBreakdownDayTotalsRepository::class, $totals);

        $totals->deleteAll();

        self::assertSame(0, $totals->count());
    }

    /**
     * @return array<string, int> keyed by the route, the date, the location ("-" for none), the stop type, the time band and the notice band
     */
    private function rows(): array
    {
        $this->entityManager->clear();
        $rows = [];
        foreach ($this->entityManager->getRepository(CancellationBreakdownDayTotals::class)->findAll() as $row) {
            $key = \sprintf(
                '%s %s %s %s %s %s',
                $row->getRoute()->getSourceKey(),
                $row->getServiceDate()->format('Y-m-d'),
                $row->getLocationName() ?? '-',
                $row->getStopType()->value,
                $row->getTimeBand()->value,
                $row->getNoticeBand()->value,
            );
            $rows[$key] = $row->getCancelledStops();
        }
        ksort($rows);

        return $rows;
    }

    private function builder(): CancellationBreakdownDayTotalsBuilder
    {
        $this->entityManager->flush();
        $builder = self::getContainer()->get(CancellationBreakdownDayTotalsBuilder::class);
        self::assertInstanceOf(CancellationBreakdownDayTotalsBuilder::class, $builder);

        return $builder;
    }

    private static function range(string $firstDate, string $lastDate): ImportRangeDto
    {
        return ImportRangeDto::create(new \DateTimeImmutable($firstDate), new \DateTimeImmutable($lastDate), 31);
    }

    private function route(string $name): Route
    {
        $subAgreement = new SubAgreement()->setReference(substr($name, 0, 1));
        $this->entityManager->persist($subAgreement);
        $route = new Route($name, $subAgreement);
        $this->entityManager->persist($route);

        return $route;
    }

    /**
     * Stores one stop.
     *
     * @param ?string $location    the institution of the stop, or null for a home
     * @param string  $plannedTime the planned time on the date, as HH:MM
     * @param ?string $cancelledAt the date and the time of the cancellation, or null for none
     */
    private function stop(Route $route, string $date, StopType $type, StopStatus $status, ?string $location, string $plannedTime, ?string $cancelledAt = null): void
    {
        $serviceDate = new \DateTimeImmutable($date);
        $row = new StopRowDto(
            rowNumber: ++$this->rowKey,
            rowKey: 'S-'.$this->rowKey,
            route: $route->getSourceKey(),
            personId: 'P-'.$this->rowKey,
            serviceDate: $serviceDate,
            run: 1,
            stopType: $type,
            stopStatus: $status,
            passengersAfter: null,
            nextDistanceKm: null,
            nextDurationMin: null,
            plannedTime: new \DateTimeImmutable($date.' '.$plannedTime),
            actualTime: null,
            plannedSolo: null,
            locationName: $location,
            cancelledAt: null === $cancelledAt ? null : new \DateTimeImmutable($cancelledAt),
            cancellationChannel: null,
            cancellationCategory: null,
        );
        $this->entityManager->persist(new StopRow($row, 'default', $route, $this->batch()));
    }

    private function batch(): ImportBatch
    {
        if (null === $this->batch) {
            $this->batch = new ImportBatch('default', 'test.xlsx', null, new \DateTimeImmutable(), ImportRangeDto::create(new \DateTimeImmutable('2026-01-01'), new \DateTimeImmutable('2026-01-31'), 31));
            $this->entityManager->persist($this->batch);
        }

        return $this->batch;
    }
}
