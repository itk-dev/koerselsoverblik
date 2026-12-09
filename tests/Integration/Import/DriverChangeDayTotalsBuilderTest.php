<?php

declare(strict_types=1);

namespace App\Tests\Integration\Import;

use App\Entity\DriverChangeDayTotals;
use App\Entity\ImportBatch;
use App\Entity\Route;
use App\Entity\StopRow;
use App\Entity\SubAgreement;
use App\Entity\Supplier;
use App\Import\DriverChangeDayTotalsBuilder;
use App\Import\Extract\StopRowDto;
use App\Import\ImportRangeDto;
use App\Import\Mapping\StopStatus;
use App\Import\Mapping\StopType;
use App\Report\DateRangeDto;
use App\Report\DriverChangeCountDto;
use App\Repository\DriverChangeDayTotalsRepository;
use App\Repository\OtherSettingException;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Checks the driver changes of each route and day: the trips that count, the fixed driver of each
 * month, the filters of the repository, and the build of full months. The settings are the
 * defaults: 8 trips and 60 %.
 *
 * In January, P-1 goes to the institution 7 times on A-01 with D-1, and 3 times on B-01 with D-2.
 * Thus D-1 is the fixed driver, and the 3 trips on B-01 are driver changes. P-2 goes home 8 times
 * on the ignored route I-01 with D-3, and has no driver change. In February, P-1 goes 8 times on
 * B-01 with D-2, so D-2 is the fixed driver of February.
 */
final class DriverChangeDayTotalsBuilderTest extends KernelTestCase
{
    private EntityManagerInterface $entityManager;

    private int $rowKey = 0;

    private ?ImportBatch $batch = null;

    private Supplier $supplierA;

    private Supplier $supplierB;

    private Route $routeA;

    private Route $routeB;

    protected function setUp(): void
    {
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        self::assertInstanceOf(EntityManagerInterface::class, $entityManager);
        $this->entityManager = $entityManager;

        $this->supplierA = $this->supplier('Vognmand A');
        $this->supplierB = $this->supplier('Vognmand B');
        $this->routeA = $this->route('A-01', $this->subAgreement('A', $this->supplierA));
        $this->routeB = $this->route('B-01', $this->subAgreement('B', $this->supplierB));
        $ignored = $this->route('I-01', $this->subAgreement('I', $this->supplierA)->setIgnored(true));
        foreach ([5, 6, 7, 8, 9, 12, 13] as $day) {
            $this->trip($this->routeA, \sprintf('2026-01-%02d', $day), 'P-1', 'D-1');
        }
        foreach ([14, 15, 16] as $day) {
            $this->trip($this->routeB, \sprintf('2026-01-%02d', $day), 'P-1', 'D-2');
        }
        foreach (range(5, 12) as $day) {
            $this->trip($ignored, \sprintf('2026-01-%02d', $day), 'P-2', 'D-3', 'Skole A');
        }
        foreach (range(2, 9) as $day) {
            $this->trip($this->routeB, \sprintf('2026-02-%02d', $day), 'P-1', 'D-2');
        }
        $this->entityManager->flush();
    }

    public function testFixedDriverAndDriverChangesOfAMonth(): void
    {
        $this->builder()->rebuild(self::range('2026-01-05', '2026-01-05'));

        // The entity manager forgets the built rows, so that the memory use does not grow.
        self::assertCount(0, $this->entityManager->getUnitOfWork()->getIdentityMap()[DriverChangeDayTotals::class] ?? []);
        self::assertEquals(new DriverChangeCountDto(10, 10, 3), $this->repository()->sum(self::january()));
        self::assertEquals(new DriverChangeCountDto(7, 7, 0), $this->repository()->sum(self::january(), $this->supplierA->getId()));
        self::assertEquals(new DriverChangeCountDto(3, 3, 3), $this->repository()->sum(self::january(), $this->supplierB->getId()));
    }

    /**
     * A period that is not a month counts its trips against the fixed driver of their month.
     */
    public function testWeekUsesTheFixedDriverOfItsMonth(): void
    {
        $this->builder()->rebuild(self::january());

        self::assertEquals(new DriverChangeCountDto(2, 2, 2), $this->repository()->sum(self::range('2026-01-14', '2026-01-15')));
        self::assertEquals(new DriverChangeCountDto(5, 5, 0), $this->repository()->sum(self::range('2026-01-05', '2026-01-11')));
    }

    /**
     * Each month has its own fixed driver: D-2 is a change in January, and the fixed driver in
     * February.
     */
    public function testEachMonthHasItsOwnFixedDriver(): void
    {
        // January has 18 rows with the ignored route, and February has 8.
        self::assertSame(18 + 8, $this->builder()->rebuildAll());

        $months = $this->repository()->sumByMonth(self::range('2026-01-01', '2026-02-28'));

        self::assertEquals(['2026-01' => new DriverChangeCountDto(10, 10, 3), '2026-02' => new DriverChangeCountDto(8, 8, 0)], $months);
    }

    /**
     * The trips of an ignored sub-agreement are in the table, so that a change of the flag needs no
     * build, but the sums leave them out.
     */
    public function testIgnoredSubAgreementIsInTheTableButNotInTheSums(): void
    {
        $this->builder()->rebuild(self::january());

        $rows = $this->entityManager->getRepository(DriverChangeDayTotals::class)->findAll();
        self::assertSame(18, array_sum(array_map(static fn (DriverChangeDayTotals $row): int => $row->getRegularTrips(), $rows)));
        self::assertSame(10, $this->repository()->sum(self::january())->regularTrips);
    }

    /**
     * A cancelled trip, a drop-off, a trip with a driver profile or with no driver, and a trip with
     * no person id do not count. They do not make P-3 a regular citizen.
     */
    public function testTripsThatDoNotCount(): void
    {
        foreach (range(19, 25) as $day) {
            $this->trip($this->routeA, \sprintf('2026-01-%02d', $day), 'P-3', 'D-1');
        }
        $this->trip($this->routeA, '2026-01-26', 'P-3', 'D-1', status: StopStatus::Cancelled);
        $this->trip($this->routeA, '2026-01-26', 'P-3', 'D-1', type: StopType::DropOff);
        $this->trip($this->routeA, '2026-01-27', 'P-3', '999', driverType: 'Profile');
        $this->trip($this->routeA, '2026-01-28', 'P-3', null, driverType: null);
        $this->trip($this->routeA, '2026-01-29', null, 'D-1');
        $this->entityManager->flush();

        $this->builder()->rebuild(self::january());

        self::assertEquals(new DriverChangeCountDto(7, 7, 0), $this->repository()->sum(self::january(), $this->supplierA->getId()));
    }

    /**
     * A pickup with no registration counts, as for the citizens.
     */
    public function testTripWithNoRegistrationCounts(): void
    {
        $this->trip($this->routeA, '2026-01-19', 'P-1', 'D-4', status: StopStatus::Pending);
        $this->entityManager->flush();

        $this->builder()->rebuild(self::january());

        self::assertEquals(new DriverChangeCountDto(11, 11, 4), $this->repository()->sum(self::january()));
    }

    /**
     * A build of one date builds the full month again, and keeps the other months.
     */
    public function testRebuildBuildsTheFullMonthsOfTheRange(): void
    {
        $this->builder()->rebuildAll();
        $this->entityManager->createQuery('UPDATE '.DriverChangeDayTotals::class.' totals SET totals.driverChanges = 99')->execute();

        $built = $this->builder()->rebuild(self::range('2026-01-31', '2026-01-31'));

        self::assertSame(10 + 8, $built);
        self::assertSame(3, $this->repository()->sum(self::january())->driverChanges);
        self::assertSame(8 * 99, $this->repository()->sum(self::range('2026-02-01', '2026-02-28'))->driverChanges);
    }

    /**
     * A build of all dates first deletes all rows, also of a month with no stop rows now.
     */
    public function testRebuildAllDeletesTheMonthsWithNoStopRows(): void
    {
        $this->builder()->rebuildAll();
        $this->entityManager->createQuery('DELETE FROM '.StopRow::class.' row WHERE row.serviceDate >= :february')
            ->setParameter('february', new \DateTimeImmutable('2026-02-01'))
            ->execute();

        $this->builder()->rebuildAll();

        self::assertSame(['2026-01'], array_keys($this->repository()->sumByMonth(self::range('2026-01-01', '2026-02-28'))));
    }

    /**
     * A build of all dates with no stop rows deletes all rows and builds none.
     */
    public function testRebuildAllWithNoStopRowsBuildsNoRows(): void
    {
        $this->builder()->rebuildAll();
        $this->entityManager->createQuery('DELETE FROM '.StopRow::class.' row')->execute();

        self::assertSame(0, $this->builder()->rebuildAll());
        self::assertSame([], $this->repository()->sumByMonth(self::range('2026-01-01', '2026-02-28')));
    }

    public function testSumOfEachRoute(): void
    {
        $this->builder()->rebuild(self::january());

        $routes = $this->repository()->sumOfEachRoute(self::january());

        self::assertEquals([(int) $this->routeA->getId() => new DriverChangeCountDto(7, 7, 0), (int) $this->routeB->getId() => new DriverChangeCountDto(3, 3, 3)], $routes);
    }

    public function testRangeWithNoRowsHasNoTrips(): void
    {
        self::assertEquals(DriverChangeCountDto::empty(), $this->repository()->sum(self::january()));
        self::assertSame([], $this->repository()->sumByMonth(self::january()));
    }

    /**
     * @param 'minTrips'|'minPercent' $setting
     */
    #[TestWith(['minTrips'])]
    #[TestWith(['minPercent'])]
    public function testRowsWithAnotherRuleGiveAnError(string $setting): void
    {
        $this->builder()->rebuild(self::january());
        $this->entityManager->createQuery(\sprintf('UPDATE %s totals SET totals.%s = 70 WHERE totals.route = :route', DriverChangeDayTotals::class, $setting))
            ->setParameter('route', $this->routeB)
            ->execute();

        foreach ([
            fn (): mixed => $this->repository()->sum(self::january()),
            fn (): mixed => $this->repository()->sumByMonth(self::january()),
            fn (): mixed => $this->repository()->sumOfEachRoute(self::january()),
        ] as $sum) {
            try {
                $sum();
                self::fail('The sum must fail.');
            } catch (OtherSettingException $exception) {
                self::assertSame(OtherSettingException::FIXED_DRIVER, $exception->setting);
                self::assertSame('Some totals were built with other values of APP_FIXED_DRIVER_MIN_TRIPS and APP_FIXED_DRIVER_MIN_PERCENT. Run "app:driving-data:rebuild-totals".', $exception->getMessage());
            }
        }
        // The rows of supplier A have the current rule.
        self::assertSame(7, $this->repository()->sum(self::january(), $this->supplierA->getId())->regularTrips);
    }

    private function builder(): DriverChangeDayTotalsBuilder
    {
        $builder = self::getContainer()->get(DriverChangeDayTotalsBuilder::class);
        self::assertInstanceOf(DriverChangeDayTotalsBuilder::class, $builder);

        return $builder;
    }

    private function repository(): DriverChangeDayTotalsRepository
    {
        $repository = $this->entityManager->getRepository(DriverChangeDayTotals::class);
        self::assertInstanceOf(DriverChangeDayTotalsRepository::class, $repository);

        return $repository;
    }

    private static function january(): DateRangeDto
    {
        return self::range('2026-01-01', '2026-01-31');
    }

    private static function range(string $firstDate, string $lastDate): DateRangeDto
    {
        return DateRangeDto::create(new \DateTimeImmutable($firstDate), new \DateTimeImmutable($lastDate));
    }

    private function supplier(string $name): Supplier
    {
        $supplier = new Supplier()->setName($name);
        $this->entityManager->persist($supplier);

        return $supplier;
    }

    private function subAgreement(string $reference, ?Supplier $supplier): SubAgreement
    {
        $subAgreement = new SubAgreement()->setReference($reference)->setSupplier($supplier);
        $this->entityManager->persist($subAgreement);

        return $subAgreement;
    }

    private function route(string $name, SubAgreement $subAgreement): Route
    {
        $route = new Route($name, $subAgreement);
        $this->entityManager->persist($route);

        return $route;
    }

    /**
     * @param ?string $location the institution at the pickup, so that the trip goes home
     */
    private function trip(Route $route, string $date, ?string $person, ?string $driver, ?string $location = null, StopStatus $status = StopStatus::Completed, StopType $type = StopType::Pickup, ?string $driverType = 'Person'): void
    {
        $serviceDate = new \DateTimeImmutable($date);
        $row = new StopRowDto(
            rowNumber: ++$this->rowKey,
            rowKey: 'S-'.$this->rowKey,
            route: $route->getSourceKey(),
            personId: $person,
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
            locationName: $location,
            driverId: $driver,
            driverType: $driverType,
        );
        $this->entityManager->persist(new StopRow($row, 'default', $route, $this->batch()));
    }

    private function batch(): ImportBatch
    {
        if (null === $this->batch) {
            $this->batch = new ImportBatch('default', 'test.xlsx', null, new \DateTimeImmutable(), ImportRangeDto::create(new \DateTimeImmutable('2026-01-01'), new \DateTimeImmutable('2026-03-31'), 90));
            $this->entityManager->persist($this->batch);
        }

        return $this->batch;
    }
}
