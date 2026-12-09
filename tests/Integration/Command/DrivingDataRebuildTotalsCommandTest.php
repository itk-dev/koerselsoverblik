<?php

declare(strict_types=1);

namespace App\Tests\Integration\Command;

use App\Command\DrivingDataRebuildTotalsCommand;
use App\DataFixtures\DrivingData\ExtractWriter;
use App\DataFixtures\DrivingData\ScenarioLoader;
use App\Entity\CancellationBreakdownDayTotals;
use App\Entity\CancellationDayTotals;
use App\Entity\LocationDayTotals;
use App\Entity\MonthCitizens;
use App\Entity\Route;
use App\Entity\RouteDayTotals;
use App\Entity\SubAgreement;
use App\Import\CancellationBreakdownDayTotalsBuilder;
use App\Import\CancellationDayTotalsBuilder;
use App\Import\DriverChangeDayTotalsBuilder;
use App\Import\DrivingDataImporter;
use App\Import\ImportRangeDto;
use App\Import\LocationDayTotalsBuilder;
use App\Import\Mapping\MappingProvider;
use App\Import\Mapping\StopType;
use App\Import\MonthCitizensBuilder;
use App\Import\RouteDayTotalsBuilder;
use App\Report\CancellationNoticeBand;
use App\Report\CancellationTimeBand;
use App\Report\DayTotalsDto;
use App\Report\PunctualityCountDto;
use App\Repository\CancellationBreakdownDayTotalsRepository;
use App\Repository\CancellationDayTotalsRepository;
use App\Repository\LocationDayTotalsRepository;
use App\Repository\RouteDayTotalsRepository;
use App\Repository\StopRowRepository;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * Checks that the command builds the totals of each route and day of all dates again, for
 * example after a change of the tolerance.
 */
final class DrivingDataRebuildTotalsCommandTest extends KernelTestCase
{
    private const string SCENARIOS = __DIR__.'/../../fixtures/driving_data';

    /**
     * A row with another tolerance or notice limit, and a row of a date with no stop rows, are
     * replaced. The base scenario has three routes on one date, measured stops at three
     * locations, and one cancelled trip.
     */
    public function testAllDatesAreBuiltAgain(): void
    {
        $this->importBase();
        $entityManager = $this->entityManager();
        $route = $entityManager->getRepository(Route::class)->findOneBy([]);
        self::assertInstanceOf(Route::class, $route);
        $entityManager->createQuery('UPDATE '.RouteDayTotals::class.' totals SET totals.toleranceMinutes = 10, totals.noticeMinutes = 30')->execute();
        $entityManager->createQuery('UPDATE '.LocationDayTotals::class.' totals SET totals.toleranceMinutes = 10')->execute();
        $entityManager->createQuery('UPDATE '.CancellationDayTotals::class.' totals SET totals.noticeMinutes = 30')->execute();
        $entityManager->persist(new RouteDayTotals($route, new \DateTimeImmutable('2025-06-01'), 10, 30, DayTotalsDto::empty()));
        $entityManager->persist(new LocationDayTotals($route, new \DateTimeImmutable('2025-06-01'), 'Skole 1', 10, new PunctualityCountDto(1, 1)));
        $entityManager->persist(new CancellationDayTotals($route, new \DateTimeImmutable('2025-06-01'), 'System', null, 4, 0, 0, 30));
        $entityManager->flush();

        $tester = $this->execute();

        self::assertSame(Command::SUCCESS, $tester->getStatusCode());
        // P-006 has a cancelled pickup and a cancelled drop-off, both at "Skole B", so there are two
        // totals of a cancellation place.
        self::assertStringContainsString('Built 3 totals of a route and a day, 3 totals of a location and a day, 1 totals of a cancellation cause and a day, 2 totals of a cancellation place and a day, 0 totals of the driver changes of a route and a day, and the citizens of each month.', self::display($tester));
        $entityManager->clear();
        $causes = $entityManager->getRepository(CancellationDayTotals::class)->findAll();
        self::assertCount(1, $causes);
        // P-006 cancels 30 minutes before the pickup, so the cancellation is too late.
        self::assertSame(
            ['2026-01-05', 'Driver app', 1, 0, 1, 60],
            [$causes[0]->getServiceDate()->format('Y-m-d'), $causes[0]->getChannel(), $causes[0]->getCancelledTrips(), $causes[0]->getCancelledInTimeTrips(), $causes[0]->getCancelledLateTrips(), $causes[0]->getNoticeMinutes()],
        );
        $entityManager->clear();
        $rows = $entityManager->getRepository(RouteDayTotals::class)->findAll();
        self::assertSame([5, 5, 5], array_map(static fn (RouteDayTotals $row): int => $row->getToleranceMinutes(), $rows));
        self::assertSame([60, 60, 60], array_map(static fn (RouteDayTotals $row): int => $row->getNoticeMinutes(), $rows));
        $locations = $entityManager->getRepository(LocationDayTotals::class)->findAll();
        self::assertSame([5, 5, 5], array_map(static fn (LocationDayTotals $row): int => $row->getToleranceMinutes(), $locations));
        self::assertSame(1, $entityManager->getRepository(MonthCitizens::class)->count());
    }

    /**
     * The command builds the dates in steps of APP_DRIVING_DATA_MAX_DAYS (7 in the tests). The
     * two dates of the scenario are 15 days apart, so the second date is in the third step.
     */
    public function testDatesInMoreStepsAreBuilt(): void
    {
        $this->import('two_weeks.yaml', '2026-01-05', '2026-01-20');
        $entityManager = $this->entityManager();
        $entityManager->createQuery('DELETE FROM '.RouteDayTotals::class.' totals')->execute();

        $tester = $this->execute();

        self::assertStringContainsString('Built 2 totals of a route and a day, 0 totals of a location and a day, 0 totals of a cancellation cause and a day, 0 totals of a cancellation place and a day, 0 totals of the driver changes of a route and a day, and the citizens of each month.', self::display($tester));
        $entityManager->clear();
        $rows = $entityManager->getRepository(RouteDayTotals::class)->findBy([], ['serviceDate' => 'ASC']);
        self::assertSame(['2026-01-05', '2026-01-20'], array_map(static fn (RouteDayTotals $row): string => $row->getServiceDate()->format('Y-m-d'), $rows));
        self::assertSame([1, 1], array_map(static fn (RouteDayTotals $row): int => $row->getTotals()->trips, $rows));
    }

    /**
     * With no stop rows, the command deletes the old citizens of each month, the old cancellation
     * causes and the old cancellation places.
     */
    public function testNoStopRowsGiveNoTotals(): void
    {
        $entityManager = $this->entityManager();
        $entityManager->persist(new MonthCitizens(new \DateTimeImmutable('2025-06-01'), null, 3));
        $subAgreement = new SubAgreement()->setReference('R');
        $route = new Route('R-01', $subAgreement);
        $entityManager->persist($subAgreement);
        $entityManager->persist($route);
        $entityManager->persist(new CancellationDayTotals($route, new \DateTimeImmutable('2025-06-01'), 'System', null, 4, 0, 0, 60));
        $entityManager->persist(new CancellationBreakdownDayTotals($route, new \DateTimeImmutable('2025-06-01'), 'Skole 1', StopType::DropOff, CancellationTimeBand::Morning, CancellationNoticeBand::Late, 2, 60));
        $entityManager->flush();

        $tester = $this->execute();

        self::assertSame(Command::SUCCESS, $tester->getStatusCode());
        self::assertStringContainsString('Built 0 totals of a route and a day, 0 totals of a location and a day, 0 totals of a cancellation cause and a day, 0 totals of a cancellation place and a day', self::display($tester));
        self::assertSame(0, $entityManager->getRepository(MonthCitizens::class)->count());
        self::assertSame(0, $entityManager->getRepository(CancellationDayTotals::class)->count());
        self::assertSame(0, $entityManager->getRepository(CancellationBreakdownDayTotals::class)->count());
    }

    /**
     * Totals from before the stop rows had a notice need a read of the copies. A build would
     * remove their mark, so the command names the read, and builds nothing. It succeeds, because
     * each deploy runs it after the migrations.
     */
    public function testTotalsWithNoNoticeSkipTheBuild(): void
    {
        $this->importBase();
        $entityManager = $this->entityManager();
        $entityManager->createQuery('UPDATE '.RouteDayTotals::class.' totals SET totals.noticeMinutes = :notCalculated')
            ->setParameter('notCalculated', RouteDayTotals::NOTICE_NOT_CALCULATED)
            ->execute();

        $tester = $this->execute();

        self::assertSame(Command::SUCCESS, $tester->getStatusCode());
        self::assertStringContainsString('[WARNING]', $tester->getDisplay());
        self::assertStringContainsString('Run "app:driving-data:read-copies" for all stored dates.', self::display($tester));
        self::assertStringContainsString('Nothing is built now.', self::display($tester));
        self::assertStringNotContainsString('Built', self::display($tester));
        self::assertSame(3, $entityManager->getRepository(RouteDayTotals::class)->count(['noticeMinutes' => RouteDayTotals::NOTICE_NOT_CALCULATED]));
    }

    /**
     * A negative notice limit stops the command before it deletes the totals.
     */
    public function testNegativeNoticeLimitStopsTheBuild(): void
    {
        $this->importBase();

        [$status, $display] = $this->runWith(-1, 8, 60);

        self::assertSame(Command::FAILURE, $status);
        self::assertStringContainsString('APP_CANCELLATION_NOTICE_MINUTES must be 0 or more, not -1.', $display);
        self::assertSame(3, $this->entityManager()->getRepository(RouteDayTotals::class)->count());
    }

    /**
     * A setting of the fixed driver that is not valid stops the command before it deletes the
     * totals.
     */
    #[TestWith([0, 60, 'APP_FIXED_DRIVER_MIN_TRIPS must be 1 or more, not 0. Nothing is changed.'])]
    #[TestWith([8, 65, 'APP_FIXED_DRIVER_MIN_PERCENT must be 60, 70, 80 or 90, not 65. Nothing is changed.'])]
    public function testFixedDriverSettingThatIsNotValidStopsTheBuild(int $minTrips, int $minPercent, string $message): void
    {
        $this->importBase();

        [$status, $display] = $this->runWith(60, $minTrips, $minPercent);

        self::assertSame(Command::FAILURE, $status);
        self::assertStringContainsString($message, $display);
        self::assertSame(3, $this->entityManager()->getRepository(RouteDayTotals::class)->count());
    }

    /**
     * Runs the command with other settings than the configuration.
     *
     * @return array{int, string} the status and the output with single spaces
     */
    private function runWith(int $noticeMinutes, int $minTrips, int $minPercent): array
    {
        $command = new DrivingDataRebuildTotalsCommand(
            self::service(StopRowRepository::class),
            self::service(RouteDayTotalsRepository::class),
            self::service(LocationDayTotalsRepository::class),
            self::service(RouteDayTotalsBuilder::class),
            self::service(LocationDayTotalsBuilder::class),
            self::service(CancellationDayTotalsRepository::class),
            self::service(CancellationDayTotalsBuilder::class),
            self::service(CancellationBreakdownDayTotalsRepository::class),
            self::service(CancellationBreakdownDayTotalsBuilder::class),
            self::service(MonthCitizensBuilder::class),
            self::service(DriverChangeDayTotalsBuilder::class),
            $this->entityManager(),
            7,
            $noticeMinutes,
            $minTrips,
            $minPercent,
        );
        $output = new BufferedOutput();

        $status = $command(new SymfonyStyle(new ArrayInput([]), $output));

        return [$status, (string) preg_replace('/\s+/', ' ', $output->fetch())];
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $class
     *
     * @return T
     */
    private static function service(string $class): object
    {
        $service = self::getContainer()->get($class);
        self::assertInstanceOf($class, $service);

        return $service;
    }

    private function execute(): CommandTester
    {
        $tester = new CommandTester(new Application(self::$kernel ?? self::bootKernel())->find('app:driving-data:rebuild-totals'));
        $tester->execute([]);

        return $tester;
    }

    /**
     * Gives the output on one line, because the success box breaks a long message into lines.
     */
    private static function display(CommandTester $tester): string
    {
        return (string) preg_replace('/\s+/', ' ', $tester->getDisplay());
    }

    private function entityManager(): EntityManagerInterface
    {
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        self::assertInstanceOf(EntityManagerInterface::class, $entityManager);

        return $entityManager;
    }

    private function importBase(): void
    {
        $this->import('base.yaml', '2026-01-05', '2026-01-05');
    }

    private function import(string $file, string $first, string $last): void
    {
        $scenario = new ScenarioLoader()->load(self::SCENARIOS.'/'.$file);
        $path = sys_get_temp_dir().'/'.uniqid('extract_', true).'.xlsx';
        $provider = self::getContainer()->get(MappingProvider::class);
        self::assertInstanceOf(MappingProvider::class, $provider);
        new ExtractWriter()->write($path, $provider->default(), $scenario->rows);
        $importer = self::getContainer()->get(DrivingDataImporter::class);
        self::assertInstanceOf(DrivingDataImporter::class, $importer);
        $importer->import($path, ImportRangeDto::create(new \DateTimeImmutable($first), new \DateTimeImmutable($last), 31), $provider->default(), null, $file);
        unlink($path);
    }
}
