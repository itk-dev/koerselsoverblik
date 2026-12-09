<?php

declare(strict_types=1);

namespace App\Tests\Integration\Import;

use App\DataFixtures\DrivingData\ExtractRow;
use App\DataFixtures\DrivingData\ExtractWriter;
use App\DataFixtures\DrivingData\ScenarioLoader;
use App\Entity\Route;
use App\Entity\RouteDayTotals;
use App\Entity\SubAgreement;
use App\Import\DrivingDataImporter;
use App\Import\ImportRangeDto;
use App\Import\Mapping\MappingProvider;
use App\Import\RouteDayTotalsBuilder;
use App\Report\DayTotalsDto;
use App\Repository\RouteDayTotalsRepository;
use App\Repository\RouteRunRepository;
use App\Repository\StopRowRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Events;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Checks that the builder stores the counters of each route and day of a range. The base scenario
 * has the routes R-01 and R-02 of the sub-agreement "R", and one route of "BOOKED", on 5 January.
 */
final class RouteDayTotalsBuilderTest extends KernelTestCase
{
    private const string SCENARIOS = __DIR__.'/../../fixtures/driving_data';

    private EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        self::assertInstanceOf(EntityManagerInterface::class, $entityManager);
        $this->entityManager = $entityManager;
    }

    /**
     * Each route and date has one row with the counters of the stops and of the runs, and the
     * tolerance and the notice limit of the build. The trips and the runs are in the "expected"
     * section of the scenario.
     */
    public function testEachRouteAndDateHasOneRow(): void
    {
        $this->importBase();

        $rows = $this->rows();

        self::assertCount(3, $rows);
        self::assertSame([5, 5, 5], array_map(static fn (RouteDayTotals $row): int => $row->getToleranceMinutes(), $rows));
        self::assertSame([60, 60, 60], array_map(static fn (RouteDayTotals $row): int => $row->getNoticeMinutes(), $rows));
        self::assertSame(['2026-01-05'], array_values(array_unique(array_map(static fn (RouteDayTotals $row): string => $row->getServiceDate()->format('Y-m-d'), $rows))));
        $sum = array_reduce($rows, static fn (DayTotalsDto $sum, RouteDayTotals $row): DayTotalsDto => $sum->add($row->getTotals()), DayTotalsDto::empty());
        self::assertSame([7, 1, 4, 2, 4], [$sum->trips, $sum->cancelledTrips, $sum->runs, $sum->soloRuns, $sum->notCancelledRuns]);
        self::assertGreaterThan(0, $sum->lastDropMeasured);
        self::assertGreaterThan(0, $sum->pickupMeasured);
    }

    /**
     * The table has the routes of an ignored sub-agreement too, because the queries apply the
     * flag. A change of the flag then needs no rebuild.
     */
    public function testIgnoredSubAgreementIsStored(): void
    {
        $this->importBase();
        $subAgreement = $this->entityManager->getRepository(SubAgreement::class)->findOneBy(['reference' => 'BOOKED']);
        self::assertInstanceOf(SubAgreement::class, $subAgreement);
        $subAgreement->setIgnored(true);
        $this->entityManager->flush();

        $this->builder()->rebuild(self::range('2026-01-05', '2026-01-05'));

        self::assertCount(3, $this->rows());
    }

    /**
     * A rebuild deletes and builds the rows of its range only. A date with no stop rows and no
     * runs gets no row.
     */
    public function testRebuildChangesOnlyItsRange(): void
    {
        $this->importBase();
        $route = $this->entityManager->getRepository(Route::class)->findOneBy([]);
        self::assertInstanceOf(Route::class, $route);
        $this->entityManager->persist(new RouteDayTotals($route, new \DateTimeImmutable('2026-01-06'), 5, 60, DayTotalsDto::empty()));
        $this->entityManager->flush();

        self::assertSame(3, $this->builder()->rebuild(self::range('2026-01-05', '2026-01-05')));
        self::assertCount(4, $this->rows());

        self::assertSame(0, $this->builder()->rebuild(self::range('2026-01-06', '2026-01-06')));
        self::assertCount(3, $this->rows());
    }

    /**
     * A negative notice limit makes a cancellation after the planned time count as in time, so
     * the builder stops before it deletes rows.
     */
    public function testNegativeNoticeLimitIsRejected(): void
    {
        $this->importBase();
        $container = self::getContainer();
        $totals = $container->get(RouteDayTotalsRepository::class);
        $stopRows = $container->get(StopRowRepository::class);
        $routeRuns = $container->get(RouteRunRepository::class);
        self::assertInstanceOf(RouteDayTotalsRepository::class, $totals);
        self::assertInstanceOf(StopRowRepository::class, $stopRows);
        self::assertInstanceOf(RouteRunRepository::class, $routeRuns);
        $builder = new RouteDayTotalsBuilder($totals, $stopRows, $routeRuns, $this->entityManager, 5, -1);

        try {
            $builder->rebuild(self::range('2026-01-05', '2026-01-05'));
            self::fail('The build did not fail.');
        } catch (\LogicException $exception) {
            self::assertSame('APP_CANCELLATION_NOTICE_MINUTES must be 0 or more, not -1.', $exception->getMessage());
        }
        self::assertCount(3, $this->rows());
    }

    /**
     * A notice limit of 0 is the lowest limit that the builder accepts.
     */
    public function testZeroNoticeLimitIsAccepted(): void
    {
        $this->importBase();
        $container = self::getContainer();
        $totals = $container->get(RouteDayTotalsRepository::class);
        $stopRows = $container->get(StopRowRepository::class);
        $routeRuns = $container->get(RouteRunRepository::class);
        self::assertInstanceOf(RouteDayTotalsRepository::class, $totals);
        self::assertInstanceOf(StopRowRepository::class, $stopRows);
        self::assertInstanceOf(RouteRunRepository::class, $routeRuns);

        self::assertSame(3, new RouteDayTotalsBuilder($totals, $stopRows, $routeRuns, $this->entityManager, 5, 0)->rebuild(self::range('2026-01-05', '2026-01-05')));
    }

    /**
     * The builder writes the rows in groups, so the memory use does not grow with the range.
     */
    public function testMoreRowsThanOneGroupAreAllStored(): void
    {
        $values = self::baseRows()[0]->values;
        $this->import(array_map(
            static fn (int $number): ExtractRow => new ExtractRow(['route' => \sprintf('R%03d-01', $number)] + $values, 'S-'.$number),
            range(1, 600),
        ));
        $flushes = new FlushCounter();
        $this->entityManager->getEventManager()->addEventListener(Events::postFlush, $flushes);

        $built = $this->builder()->rebuild(self::range('2026-01-05', '2026-01-05'));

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
        $this->importBase();
        $this->entityManager->clear();

        self::assertSame(3, $this->builder()->rebuild(self::range('2026-01-05', '2026-01-05')));
        self::assertCount(0, $this->entityManager->getUnitOfWork()->getIdentityMap()[RouteDayTotals::class] ?? []);
    }

    /**
     * @return list<RouteDayTotals>
     */
    private function rows(): array
    {
        $this->entityManager->clear();

        return $this->entityManager->getRepository(RouteDayTotals::class)->findBy([], ['id' => 'ASC']);
    }

    private function builder(): RouteDayTotalsBuilder
    {
        $builder = self::getContainer()->get(RouteDayTotalsBuilder::class);
        self::assertInstanceOf(RouteDayTotalsBuilder::class, $builder);

        return $builder;
    }

    private static function range(string $firstDate, string $lastDate): ImportRangeDto
    {
        return ImportRangeDto::create(new \DateTimeImmutable($firstDate), new \DateTimeImmutable($lastDate), 31);
    }

    /**
     * @return list<ExtractRow>
     */
    private static function baseRows(): array
    {
        return new ScenarioLoader()->load(self::SCENARIOS.'/base.yaml')->rows;
    }

    private function importBase(): void
    {
        $this->import(self::baseRows());
    }

    /**
     * Imports the rows on 5 January. The import builds the totals of that date.
     *
     * @param list<ExtractRow> $rows
     */
    private function import(array $rows): void
    {
        $path = sys_get_temp_dir().'/'.uniqid('extract_', true).'.xlsx';
        $provider = self::getContainer()->get(MappingProvider::class);
        self::assertInstanceOf(MappingProvider::class, $provider);
        new ExtractWriter()->write($path, $provider->default(), $rows);
        $importer = self::getContainer()->get(DrivingDataImporter::class);
        self::assertInstanceOf(DrivingDataImporter::class, $importer);
        $importer->import($path, self::range('2026-01-05', '2026-01-05'), $provider->default(), null, 'base.xlsx');
        unlink($path);
    }
}
