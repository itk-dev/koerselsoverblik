<?php

declare(strict_types=1);

namespace App\Tests\Integration\Import;

use App\Entity\CancellationDayTotals;
use App\Entity\ImportBatch;
use App\Entity\Route;
use App\Entity\StopRow;
use App\Entity\SubAgreement;
use App\Import\CancellationDayTotalsBuilder;
use App\Import\Extract\StopRowDto;
use App\Import\ImportRangeDto;
use App\Import\Mapping\StopStatus;
use App\Import\Mapping\StopType;
use App\Repository\CancellationDayTotalsRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Events;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Checks that the builder stores the cancelled trips of each route, day, channel and category of a
 * range.
 */
final class CancellationDayTotalsBuilderTest extends KernelTestCase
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
     * A cancelled trip is a cancelled pickup. A cancelled drop-off, a completed pickup and a
     * pickup with no registration are not counted, also with a channel. No channel and no
     * category are values of their own.
     */
    public function testEachRouteDateChannelAndCategoryHasOneRow(): void
    {
        $first = $this->route('A-01');
        $second = $this->route('B-01');
        $this->stop($first, '2026-01-05', StopType::Pickup, StopStatus::Cancelled, 'Driver app', 'NoShow');
        $this->stop($first, '2026-01-05', StopType::Pickup, StopStatus::Cancelled, 'Driver app', 'NoShow');
        $this->stop($first, '2026-01-05', StopType::Pickup, StopStatus::Cancelled, 'Driver app', null);
        $this->stop($first, '2026-01-05', StopType::Pickup, StopStatus::Cancelled, null, null);
        $this->stop($first, '2026-01-05', StopType::DropOff, StopStatus::Cancelled, 'Driver app', 'NoShow');
        $this->stop($first, '2026-01-05', StopType::Pickup, StopStatus::Completed, 'Driver app', 'NoShow');
        $this->stop($first, '2026-01-05', StopType::Pickup, StopStatus::Pending, 'Driver app', 'NoShow');
        $this->stop($second, '2026-01-06', StopType::Pickup, StopStatus::Cancelled, 'Driver app', 'NoShow');

        self::assertSame(4, $this->builder()->rebuild(self::range('2026-01-05', '2026-01-06')));

        self::assertSame([
            'A-01 2026-01-05 - -' => 1,
            'A-01 2026-01-05 Driver app -' => 1,
            'A-01 2026-01-05 Driver app NoShow' => 2,
            'B-01 2026-01-06 Driver app NoShow' => 1,
        ], $this->rows());
    }

    /**
     * The columns have a binary collation, so two values that differ only in capital letters are
     * two rows. PHP compares the values in the same way.
     */
    public function testValuesThatDifferInCapitalLettersAreTwoRows(): void
    {
        $route = $this->route('A-01');
        $this->stop($route, '2026-01-05', StopType::Pickup, StopStatus::Cancelled, 'Driver app', 'NoShow');
        $this->stop($route, '2026-01-05', StopType::Pickup, StopStatus::Cancelled, 'driver app', 'noshow');

        self::assertSame(2, $this->builder()->rebuild(self::range('2026-01-05', '2026-01-05')));

        self::assertSame([
            'A-01 2026-01-05 Driver app NoShow' => 1,
            'A-01 2026-01-05 driver app noshow' => 1,
        ], $this->rows());
    }

    /**
     * A rebuild deletes and builds the rows of its range only. A date with no cancelled trips
     * gets no row.
     */
    public function testRebuildChangesOnlyItsRange(): void
    {
        $route = $this->route('A-01');
        $this->stop($route, '2026-01-05', StopType::Pickup, StopStatus::Cancelled, 'System', null);
        $this->entityManager->persist(new CancellationDayTotals($route, new \DateTimeImmutable('2026-01-06'), 'System', null, 1));
        $this->entityManager->flush();

        self::assertSame(1, $this->builder()->rebuild(self::range('2026-01-05', '2026-01-05')));
        self::assertCount(2, $this->rows());

        self::assertSame(0, $this->builder()->rebuild(self::range('2026-01-06', '2026-01-06')));
        self::assertSame(['A-01 2026-01-05 System -'], array_keys($this->rows()));
    }

    /**
     * The builder writes the rows in groups, so the memory use does not grow with the range.
     */
    public function testMoreRowsThanOneGroupAreAllStored(): void
    {
        $route = $this->route('A-01');
        for ($number = 1; $number <= 600; ++$number) {
            $this->stop($route, '2026-01-05', StopType::Pickup, StopStatus::Cancelled, 'System', 'Reason '.$number);
        }
        $builder = $this->builder();
        $flushes = new FlushCounter();
        $this->entityManager->getEventManager()->addEventListener(Events::postFlush, $flushes);

        $built = $builder->rebuild(self::range('2026-01-05', '2026-01-05'));

        // One flush for the full group, and one for the rows after it.
        self::assertSame(2, $flushes->count);
        self::assertSame(600, $built);
        self::assertCount(600, $this->rows());
    }

    /**
     * The entity manager forgets the written rows, so that they use no memory. The test counts the
     * rows, because a failure message with the entities takes more than the Infection timeout.
     */
    public function testWrittenRowsAreForgotten(): void
    {
        $this->stop($this->route('A-01'), '2026-01-05', StopType::Pickup, StopStatus::Cancelled, 'System', null);

        self::assertSame(1, $this->builder()->rebuild(self::range('2026-01-05', '2026-01-05')));
        self::assertCount(0, $this->entityManager->getUnitOfWork()->getIdentityMap()[CancellationDayTotals::class] ?? []);
    }

    public function testDeleteAllDeletesAllRows(): void
    {
        $route = $this->route('A-01');
        $this->entityManager->persist(new CancellationDayTotals($route, new \DateTimeImmutable('2026-01-05'), 'System', null, 1));
        $this->entityManager->persist(new CancellationDayTotals($route, new \DateTimeImmutable('2027-06-01'), null, null, 1));
        $this->entityManager->flush();
        $totals = $this->entityManager->getRepository(CancellationDayTotals::class);
        self::assertInstanceOf(CancellationDayTotalsRepository::class, $totals);

        $totals->deleteAll();

        self::assertSame(0, $totals->count());
    }

    /**
     * @return array<string, int> keyed by the route, the date, the channel and the category, with "-" for no value
     */
    private function rows(): array
    {
        $this->entityManager->clear();
        $rows = [];
        foreach ($this->entityManager->getRepository(CancellationDayTotals::class)->findAll() as $row) {
            $key = \sprintf('%s %s %s %s', $row->getRoute()->getSourceKey(), $row->getServiceDate()->format('Y-m-d'), $row->getChannel() ?? '-', $row->getCategory() ?? '-');
            $rows[$key] = $row->getCancelledTrips();
        }
        ksort($rows);

        return $rows;
    }

    private function builder(): CancellationDayTotalsBuilder
    {
        $this->entityManager->flush();
        $builder = self::getContainer()->get(CancellationDayTotalsBuilder::class);
        self::assertInstanceOf(CancellationDayTotalsBuilder::class, $builder);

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
     * Stores one stop. The planned time is 07:00 on the date.
     */
    private function stop(Route $route, string $date, StopType $type, StopStatus $status, ?string $channel, ?string $category): void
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
            plannedTime: $serviceDate->setTime(7, 0),
            actualTime: null,
            plannedSolo: null,
            locationName: null,
            cancellationChannel: $channel,
            cancellationCategory: $category,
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
