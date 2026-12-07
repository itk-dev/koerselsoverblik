<?php

declare(strict_types=1);

namespace App\Command;

use App\Import\CancellationBreakdownDayTotalsBuilder;
use App\Import\CancellationDayTotalsBuilder;
use App\Import\DriverChangeDayTotalsBuilder;
use App\Import\FixedDriverCalculator;
use App\Import\ImportRangeDto;
use App\Import\LocationDayTotalsBuilder;
use App\Import\MonthCitizensBuilder;
use App\Import\RouteDayTotalsBuilder;
use App\Repository\CancellationBreakdownDayTotalsRepository;
use App\Repository\CancellationDayTotalsRepository;
use App\Repository\LocationDayTotalsRepository;
use App\Repository\OtherSettingException;
use App\Repository\RouteDayTotalsRepository;
use App\Repository\StopRowRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Builds the totals of each route and day, the totals of each location and day, the cancelled
 * trips of each channel and category, the cancelled stops of each location and band, the driver
 * changes of each route and day, and the citizens of each month, of all dates again. Run it after
 * the first deploy of the totals, and after a change of APP_PUNCTUALITY_TOLERANCE_MINUTES,
 * APP_CANCELLATION_NOTICE_MINUTES, APP_FIXED_DRIVER_MIN_TRIPS or APP_FIXED_DRIVER_MIN_PERCENT.
 * Each import builds the totals of its own range. See "Deployment" in the README.
 *
 * The command fails, and changes nothing, if the notice limit is negative, or a setting of the
 * fixed driver is not valid.
 *
 * If some totals were built before the stop rows had a notice, the command builds nothing, shows a
 * warning, and succeeds. These totals need app:driving-data:read-copies, which also builds the
 * totals. A build would remove their mark, and their cancellations would then show as "unknown"
 * with no error. The command succeeds, because each deploy runs it after the migrations, and the
 * deploy must not stop there.
 */
#[AsCommand(name: 'app:driving-data:rebuild-totals', description: 'Build the totals of each route and day, the totals of each location and day, the cancelled trips of each channel and category, the cancelled stops of each location and band, the driver changes of each route and day, and the citizens of each month, of all dates again')]
final readonly class DrivingDataRebuildTotalsCommand
{
    public function __construct(
        private StopRowRepository $stopRows,
        private RouteDayTotalsRepository $totals,
        private LocationDayTotalsRepository $locationTotals,
        private RouteDayTotalsBuilder $builder,
        private LocationDayTotalsBuilder $locationBuilder,
        private CancellationDayTotalsRepository $cancellationTotals,
        private CancellationDayTotalsBuilder $cancellationBuilder,
        private CancellationBreakdownDayTotalsRepository $breakdownTotals,
        private CancellationBreakdownDayTotalsBuilder $breakdownBuilder,
        private MonthCitizensBuilder $monthCitizens,
        private DriverChangeDayTotalsBuilder $driverChanges,
        private EntityManagerInterface $entityManager,
        #[Autowire(param: 'app.driving_data_max_days')]
        private int $maxDays,
        #[Autowire(param: 'app.cancellation_notice_minutes')]
        private int $noticeMinutes,
        #[Autowire(param: 'app.fixed_driver_min_trips')]
        private int $fixedDriverMinTrips,
        #[Autowire(param: 'app.fixed_driver_min_percent')]
        private int $fixedDriverMinPercent,
    ) {
    }

    public function __invoke(SymfonyStyle $io): int
    {
        // The checks come before the transaction, so that the admin gets a clear message, and no
        // totals are deleted.
        if ($this->noticeMinutes < 0) {
            $io->error(\sprintf('APP_CANCELLATION_NOTICE_MINUTES must be 0 or more, not %d. Nothing is changed.', $this->noticeMinutes));

            return Command::FAILURE;
        }
        try {
            new FixedDriverCalculator($this->fixedDriverMinTrips, $this->fixedDriverMinPercent);
        } catch (\LogicException $exception) {
            $io->error($exception->getMessage().' Nothing is changed.');

            return Command::FAILURE;
        }
        if ($this->totals->hasNoticeNotCalculated()) {
            $io->warning(\sprintf('Some totals were built before the stop rows had a notice. Run "%s" for all stored dates. It reads the copies and builds the totals. Nothing is built now.', OtherSettingException::READ_COPIES_COMMAND));

            return Command::SUCCESS;
        }

        // One transaction, so that the pages never read a part of the totals.
        [$routeDays, $locationDays, $cancellationDays, $breakdownDays, $driverDays] = $this->entityManager->wrapInTransaction(function (): array {
            $this->monthCitizens->rebuildAll();
            // The rule of the fixed driver needs full months, so it builds all months by itself.
            $driverDays = $this->driverChanges->rebuildAll();
            $this->totals->deleteAll();
            $this->locationTotals->deleteAll();
            $this->cancellationTotals->deleteAll();
            $this->breakdownTotals->deleteAll();
            $span = $this->stopRows->dateSpan();
            if (null === $span) {
                return [0, 0, 0, 0, $driverDays];
            }

            // The builders take an import range, so they take the dates in steps of the maximum.
            [$first, $last] = $span;
            $routeDays = 0;
            $locationDays = 0;
            $cancellationDays = 0;
            $breakdownDays = 0;
            while ($first <= $last) {
                $end = min($first->modify(\sprintf('+%d days', $this->maxDays - 1)), $last);
                $range = ImportRangeDto::create($first, $end, $this->maxDays);
                $routeDays += $this->builder->rebuild($range);
                $locationDays += $this->locationBuilder->rebuild($range);
                $cancellationDays += $this->cancellationBuilder->rebuild($range);
                $breakdownDays += $this->breakdownBuilder->rebuild($range);
                $first = $end->modify('+1 day');
            }

            return [$routeDays, $locationDays, $cancellationDays, $breakdownDays, $driverDays];
        });

        $io->success(\sprintf('Built %d totals of a route and a day, %d totals of a location and a day, %d totals of a cancellation cause and a day, %d totals of a cancellation place and a day, %d totals of the driver changes of a route and a day, and the citizens of each month.', $routeDays, $locationDays, $cancellationDays, $breakdownDays, $driverDays));

        return Command::SUCCESS;
    }
}
