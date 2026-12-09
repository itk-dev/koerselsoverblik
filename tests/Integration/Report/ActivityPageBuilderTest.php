<?php

declare(strict_types=1);

namespace App\Tests\Integration\Report;

use App\DataFixtures\DrivingData\ExtractWriter;
use App\DataFixtures\DrivingData\ScenarioLoader;
use App\Entity\CancellationDayTotals;
use App\Entity\SubAgreement;
use App\Entity\Supplier;
use App\Import\DrivingDataImporter;
use App\Import\ImportRangeDto;
use App\Import\Mapping\MappingProvider;
use App\Report\ActivityPageBuilder;
use App\Report\DateRangeDto;
use App\Report\DayTotalsDto;
use App\Report\PeriodFilter;
use App\Report\PeriodRangeFactory;
use App\Report\PeriodSelectionDto;
use App\Repository\CancellationDayTotalsRepository;
use App\Repository\OtherSettingException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Checks that the activity page has the totals of the selected period, the comparison period and
 * the twelve months up to the period. The base scenario has 7 trips on 5 January 2026: 5
 * completed, 1 cancelled and 1 with no registration, and 4 runs that are not cancelled.
 */
final class ActivityPageBuilderTest extends KernelTestCase
{
    private const string SCENARIOS = __DIR__.'/../../fixtures/driving_data';

    public function testPageHasTwelveMonths(): void
    {
        $this->importBase();

        $page = $this->builder()->build(self::select('2026-02-10', ''));

        self::assertCount(12, $page->months);
        self::assertCount(12, $page->monthTotals);
        self::assertSame('2025-03', $page->months[0]->query());
        self::assertEquals(DayTotalsDto::empty(), $page->monthTotals[0]);
        self::assertSame([7, 5, 1, 1, 4], self::counts($page->monthTotals[10]));
        self::assertEquals(DayTotalsDto::empty(), $page->selected);
        // The base scenario is on 5 January, the comparison month.
        self::assertNotNull($page->comparison);
        self::assertSame([7, 5, 1, 1, 4], self::counts($page->comparison));
        self::assertFalse($page->comparisonIsPartial);
    }

    /**
     * The data starts in January 2026, so December 2025 is no comparison.
     */
    public function testComparisonBeforeTheDataHasNoTotals(): void
    {
        $this->importBase();

        $page = $this->builder()->build(self::select('2026-01-10', '2026-01-01'));

        self::assertSame([7, 5, 1, 1, 4], self::counts($page->selected));
        self::assertNull($page->comparison);
    }

    /**
     * The data starts on 2 January, so January has fewer days than February. The page gets the
     * totals of January, but it does not compare the counts.
     */
    public function testComparisonThatStartsBeforeTheDataIsPartial(): void
    {
        $this->importBase();

        $page = $this->builder()->build(self::select('2026-02-10', '2026-01-02'));

        self::assertNotNull($page->comparison);
        self::assertTrue($page->comparisonIsPartial);
        self::assertNull($page->trips()->change);
    }

    /**
     * Week 2 of 2026 (5 to 11 January) has the base scenario. A week is not a month of the
     * history, so it has its own totals. The week before it has no data.
     */
    public function testWeekHasItsOwnTotals(): void
    {
        $this->importBase();

        $page = $this->builder()->build(self::select('2026-01-07', '', 'week'));

        self::assertSame([7, 5, 1, 1, 4], self::counts($page->selected));
        self::assertEquals(DayTotalsDto::empty(), $page->comparison);
        self::assertSame([7, 5, 1, 1, 4], self::counts($page->monthTotals[11]));
    }

    /**
     * With a supplier, the totals only have the routes of its sub-agreements. BOOKED has 1
     * completed trip and 1 run.
     */
    public function testSupplierFilterLimitsTheTotals(): void
    {
        $this->importBase();
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        self::assertInstanceOf(EntityManagerInterface::class, $entityManager);
        $supplier = new Supplier()->setName('Vognmand A');
        $entityManager->persist($supplier);
        $subAgreement = $entityManager->getRepository(SubAgreement::class)->findOneBy(['reference' => 'BOOKED']);
        self::assertInstanceOf(SubAgreement::class, $subAgreement);
        $subAgreement->setSupplier($supplier);
        $entityManager->flush();

        $page = $this->builder()->build(self::select('2026-01-10', '', supplier: (string) $supplier->getId()));

        self::assertSame([1, 1, 0, 0, 1], self::counts($page->selected));
        self::assertSame([1, 1, 0, 0, 1], self::counts($page->monthTotals[11]));
    }

    /**
     * The scenario of the causes has two cancelled trips with the category NoShow on 5 January
     * 2026. Only P-001 is cancelled too late, so the period has 1 no-show. The month has its value
     * from the history, and a week has its own sum.
     */
    public function testNoShowsAreTheLateCancellationsWithTheCategory(): void
    {
        $this->import('cancellation_causes');

        $month = $this->builder()->build(self::select('2026-01-10', ''));
        self::assertSame(1, $month->selectedNoShows);
        self::assertSame(1, $month->monthNoShows[11]);
        self::assertSame(0, $month->comparisonNoShows);

        $week = $this->builder()->build(self::select('2026-01-07', '', 'week'));
        self::assertSame(1, $week->selectedNoShows);
        self::assertSame(0, $week->comparisonNoShows);
    }

    /**
     * With a supplier, the no-shows only have the routes of its sub-agreements. The routes of the
     * scenario are in the sub-agreement "R".
     */
    public function testSupplierFilterLimitsTheNoShows(): void
    {
        $this->import('cancellation_causes');
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        self::assertInstanceOf(EntityManagerInterface::class, $entityManager);
        $supplier = new Supplier()->setName('Vognmand A');
        $other = new Supplier()->setName('Vognmand B');
        $entityManager->persist($supplier);
        $entityManager->persist($other);
        $subAgreement = $entityManager->getRepository(SubAgreement::class)->findOneBy(['reference' => 'R']);
        self::assertInstanceOf(SubAgreement::class, $subAgreement);
        $subAgreement->setSupplier($supplier);
        $entityManager->flush();

        self::assertSame(1, $this->builder()->build(self::select('2026-01-07', '', 'week', (string) $supplier->getId()))->selectedNoShows);
        self::assertSame(0, $this->builder()->build(self::select('2026-01-07', '', 'week', (string) $other->getId()))->selectedNoShows);
    }

    /**
     * The no-shows are correct only for the current notice limit, so totals from another limit ask
     * for a build. The sum of a week and the sum of the months both check it.
     */
    public function testNoShowsWithAnotherNoticeLimitAskForABuild(): void
    {
        $this->import('cancellation_causes');
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        self::assertInstanceOf(EntityManagerInterface::class, $entityManager);
        $entityManager->createQuery('UPDATE '.CancellationDayTotals::class.' totals SET totals.noticeMinutes = 30')->execute();
        $causes = self::getContainer()->get(CancellationDayTotalsRepository::class);
        self::assertInstanceOf(CancellationDayTotalsRepository::class, $causes);
        $week = DateRangeDto::create(new \DateTimeImmutable('2026-01-05'), new \DateTimeImmutable('2026-01-11'));

        foreach ([static fn (): int => $causes->sumNoShows($week), static fn (): array => $causes->sumNoShowsByMonth($week)] as $sum) {
            try {
                $sum();
                self::fail('The sum must ask for a build.');
            } catch (OtherSettingException $exception) {
                self::assertSame(OtherSettingException::NOTICE, $exception->setting);
            }
        }
    }

    /**
     * @return list<int> the trips, the completed, cancelled and pending trips, and the runs that are not cancelled
     */
    private static function counts(DayTotalsDto $totals): array
    {
        return [$totals->trips, $totals->completedTrips, $totals->cancelledTrips, $totals->pendingTrips, $totals->notCancelledRuns];
    }

    private static function select(string $date, string $dataStart, ?string $type = null, ?string $supplier = null): PeriodSelectionDto
    {
        return new PeriodRangeFactory($dataStart)->create(PeriodFilter::fromQuery($type, $date, null, $supplier, new \DateTimeImmutable('2026-11-09')));
    }

    private function builder(): ActivityPageBuilder
    {
        $builder = self::getContainer()->get(ActivityPageBuilder::class);
        self::assertInstanceOf(ActivityPageBuilder::class, $builder);

        return $builder;
    }

    private function importBase(): void
    {
        $this->import('base');
    }

    /**
     * Imports a scenario on 5 January 2026.
     */
    private function import(string $name): void
    {
        $scenario = new ScenarioLoader()->load(self::SCENARIOS.'/'.$name.'.yaml');
        $path = sys_get_temp_dir().'/'.uniqid('extract_', true).'.xlsx';
        $provider = self::getContainer()->get(MappingProvider::class);
        self::assertInstanceOf(MappingProvider::class, $provider);
        new ExtractWriter()->write($path, $provider->default(), $scenario->rows);
        $importer = self::getContainer()->get(DrivingDataImporter::class);
        self::assertInstanceOf(DrivingDataImporter::class, $importer);
        $importer->import($path, ImportRangeDto::create(new \DateTimeImmutable('2026-01-05'), new \DateTimeImmutable('2026-01-05'), 31), $provider->default(), null, $name.'.xlsx');
        unlink($path);
    }
}
