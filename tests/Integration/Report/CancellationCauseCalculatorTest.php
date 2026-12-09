<?php

declare(strict_types=1);

namespace App\Tests\Integration\Report;

use App\Entity\CancellationDayTotals;
use App\Entity\Route;
use App\Entity\SubAgreement;
use App\Entity\Supplier;
use App\Report\CancellationCauseCalculator;
use App\Report\CancellationCauseRowDto;
use App\Report\CancellationCausesDto;
use App\Report\DateRangeDto;
use App\Repository\OtherSettingException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Checks the two tables of the panel "Hvem aflyser, og hvorfor?": the sums of the channels and
 * the categories, their order, their labels and their shares.
 */
final class CancellationCauseCalculatorTest extends KernelTestCase
{
    private EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        self::assertInstanceOf(EntityManagerInterface::class, $entityManager);
        $this->entityManager = $entityManager;
    }

    /**
     * The sums add the rows of all routes and dates of the range, and only of the range. The
     * share is of all cancelled trips of the range.
     */
    public function testSumsAddTheRoutesAndTheDatesOfTheRange(): void
    {
        $first = $this->route('A');
        $second = $this->route('B');
        $this->totals($first, '2025-12-31', 'System', 'Trip request has expired', 100);
        $this->totals($first, '2026-01-01', 'Driver app', 'NoShow', 2);
        $this->totals($second, '2026-01-01', 'Driver app', 'NoShow', 1);
        $this->totals($first, '2026-01-31', 'Institution portal', 'NoShow', 1);
        $this->totals($first, '2026-02-01', 'System', 'Trip request has expired', 100);

        $causes = $this->calculate();

        self::assertSame([['Driver app', 3, 75.0], ['Institution portal', 1, 25.0]], self::rows($causes->channels));
        self::assertSame([['NoShow', 4, 100.0]], self::rows($causes->categories));
    }

    /**
     * A known channel has the key of its label. Another channel and a category show their
     * values. No channel and no category have their own labels.
     */
    public function testLabels(): void
    {
        $route = $this->route('A');
        $this->totals($route, '2026-01-05', 'Driver app', 'NoShow', 1);
        $this->totals($route, '2026-01-05', 'Telefon', null, 1);
        $this->totals($route, '2026-01-05', null, null, 1);

        $causes = $this->calculate();

        self::assertSame(
            [['Driver app', 'activity.causes.channel.driver_app'], ['Telefon', null], [null, CancellationCauseCalculator::NO_CHANNEL]],
            array_map(static fn (CancellationCauseRowDto $row): array => [$row->value, $row->labelKey], $causes->channels),
        );
        // Two cancelled trips have no category, so no category is first.
        self::assertSame(
            [[null, CancellationCauseCalculator::NO_CATEGORY], ['NoShow', null]],
            array_map(static fn (CancellationCauseRowDto $row): array => [$row->value, $row->labelKey], $causes->categories),
        );
    }

    /**
     * The most cancelled trips are first. On the same number, the value decides, and no value is
     * last. A value with only digits stays text.
     */
    public function testOrder(): void
    {
        $route = $this->route('A');
        $this->totals($route, '2026-01-05', null, 'B', 2);
        $this->totals($route, '2026-01-05', 'System', 'A', 2);
        $this->totals($route, '2026-01-05', 'Driver app', '101', 2);
        $this->totals($route, '2026-01-05', 'Office portal', 'C', 3);

        $causes = $this->calculate();

        self::assertSame(['Office portal', 'Driver app', 'System', null], array_column(self::rows($causes->channels), 0));
        // No value has a share of all cancelled trips too.
        self::assertSame([null, 2, 2 / 9 * 100], self::rows($causes->channels)[3]);
        self::assertSame(['C', '101', 'A', 'B'], array_column(self::rows($causes->categories), 0));
    }

    /**
     * On the same number, the values are in the Danish order, as the suppliers. Æ comes before
     * Å, but the order of the bytes is the opposite.
     */
    public function testTiesAreInTheDanishOrder(): void
    {
        $route = $this->route('A');
        $this->totals($route, '2026-01-05', 'System', 'Åben', 1);
        $this->totals($route, '2026-01-05', 'System', 'Ændret', 1);

        self::assertSame(['Ændret', 'Åben'], array_column(self::rows($this->calculate()->categories), 0));
    }

    /**
     * The sum groups the values by the bytes, as the labels do. A spelling with other capital
     * letters is not a known channel, so it shows its value.
     */
    public function testValuesThatDifferInCapitalLettersAreTwoRows(): void
    {
        $route = $this->route('A');
        $this->totals($route, '2026-01-05', 'Driver app', null, 2);
        $this->totals($route, '2026-01-05', 'driver app', null, 1);

        self::assertSame(
            [['Driver app', 'activity.causes.channel.driver_app', 2], ['driver app', null, 1]],
            array_map(static fn (CancellationCauseRowDto $row): array => [$row->value, $row->labelKey, $row->cancelledTrips], $this->calculate()->channels),
        );
    }

    /**
     * Two values with only digits are compared as text, not as numbers. Thus "10" comes before
     * "9".
     */
    public function testValuesWithOnlyDigitsAreComparedAsText(): void
    {
        $route = $this->route('A');
        $this->totals($route, '2026-01-05', 'System', '9', 1);
        $this->totals($route, '2026-01-05', 'System', '10', 1);

        self::assertSame(['10', '9'], array_column(self::rows($this->calculate()->categories), 0));
    }

    /**
     * The supplier filter applies, and the routes of an ignored sub-agreement are not counted.
     */
    public function testFilters(): void
    {
        $supplier = new Supplier()->setName('Vognmand A');
        $this->entityManager->persist($supplier);
        $ofSupplier = $this->route('A', $supplier);
        $other = $this->route('B');
        $this->totals($ofSupplier, '2026-01-05', 'Driver app', null, 1);
        $this->totals($other, '2026-01-05', 'System', null, 3);

        self::assertSame([['Driver app', 1, 100.0]], self::rows($this->calculate($supplier->getId())->channels));

        $other->getSubAgreement()->setIgnored(true);

        self::assertSame([['Driver app', 1, 100.0]], self::rows($this->calculate()->channels));
    }

    /**
     * Each row has the sum of its late cancellations, also a row with none. A row with only
     * cancellations with no notice has 0, because other rows of the period have a notice. The
     * query sorts the groups by the channel, so the last group ("Telefon") has no notice.
     */
    public function testLateCancellationsOfEachRow(): void
    {
        $first = $this->route('A');
        $second = $this->route('B');
        $this->totals($first, '2026-01-05', 'Driver app', 'NoShow', 4, 1, 2);
        $this->totals($second, '2026-01-06', 'Driver app', 'Sick', 2, 0, 1);
        $this->totals($first, '2026-01-05', 'System', 'NoShow', 3, 3, 0);
        $this->totals($first, '2026-01-05', 'Office portal', null, 1);
        $this->totals($first, '2026-01-05', 'Telefon', null, 1);

        $causes = $this->calculate();

        self::assertSame(
            [['Driver app', 6, 3], ['System', 3, 0], ['Office portal', 1, 0], ['Telefon', 1, 0]],
            array_map(static fn (CancellationCauseRowDto $row): array => [$row->value, $row->cancelledTrips, $row->cancelledLateTrips], $causes->channels),
        );
        self::assertSame(
            [['NoShow', 7, 2], ['Sick', 2, 1], [null, 2, 0]],
            array_map(static fn (CancellationCauseRowDto $row): array => [$row->value, $row->cancelledTrips, $row->cancelledLateTrips], $causes->categories),
        );
    }

    /**
     * As the tile "For sent aflyst": with no notice in the period, the late cancellations are not
     * known. A notice in another period does not count.
     */
    public function testLateCancellationsAreNotKnownWithNoNoticeInThePeriod(): void
    {
        $route = $this->route('A');
        $this->totals($route, '2026-01-05', 'Driver app', 'NoShow', 2);
        $this->totals($route, '2026-02-05', 'Driver app', 'NoShow', 2, 1, 1);

        $causes = $this->calculate();

        self::assertSame([null], array_map(static fn (CancellationCauseRowDto $row): ?int => $row->cancelledLateTrips, $causes->channels));
        self::assertSame([null], array_map(static fn (CancellationCauseRowDto $row): ?int => $row->cancelledLateTrips, $causes->categories));
    }

    /**
     * A row that was built with another limit, or before the counters of the notice (-1), asks
     * for a build of the totals. A row outside the range does not.
     */
    public function testRowWithAnotherLimitAsksForABuild(): void
    {
        $route = $this->route('A');
        $this->totals($route, '2026-01-05', 'Driver app', 'NoShow', 2, 1, 1);
        $this->totals($route, '2026-02-05', 'Driver app', 'NoShow', 2, 1, 1, 30);
        self::assertCount(1, $this->calculate()->channels);

        foreach ([30, -1] as $noticeMinutes) {
            $this->totals($route, '2026-01-06', 'System', null, 1, 0, 0, $noticeMinutes);
            try {
                $this->calculate();
                self::fail(\sprintf('A row with the limit %d gave no error.', $noticeMinutes));
            } catch (OtherSettingException $exception) {
                self::assertSame(OtherSettingException::NOTICE, $exception->setting);
                self::assertSame(60, $exception->minutes);
                self::assertFalse($exception->needsReadOfCopies());
            }
            $this->entityManager->createQuery('DELETE FROM '.CancellationDayTotals::class.' totals WHERE totals.noticeMinutes = :notice')
                ->setParameter('notice', $noticeMinutes)
                ->execute();
        }
    }

    public function testRangeWithNoCancelledTripsHasNoRows(): void
    {
        $causes = $this->calculate();

        self::assertSame([], $causes->channels);
        self::assertSame([], $causes->categories);
    }

    private function calculate(?int $supplierId = null): CancellationCausesDto
    {
        $this->entityManager->flush();
        $calculator = self::getContainer()->get(CancellationCauseCalculator::class);
        self::assertInstanceOf(CancellationCauseCalculator::class, $calculator);

        return $calculator->calculate(DateRangeDto::create(new \DateTimeImmutable('2026-01-01'), new \DateTimeImmutable('2026-01-31')), $supplierId);
    }

    private function route(string $reference, ?Supplier $supplier = null): Route
    {
        $subAgreement = new SubAgreement()->setReference($reference)->setSupplier($supplier);
        $this->entityManager->persist($subAgreement);
        $route = new Route($reference.'-01', $subAgreement);
        $this->entityManager->persist($route);
        $this->entityManager->flush();

        return $route;
    }

    /**
     * @param int $noticeMinutes the limit of the build. The test environment has 60 minutes.
     */
    private function totals(Route $route, string $date, ?string $channel, ?string $category, int $cancelledTrips, int $inTime = 0, int $late = 0, int $noticeMinutes = 60): void
    {
        $this->entityManager->persist(new CancellationDayTotals($route, new \DateTimeImmutable($date), $channel, $category, $cancelledTrips, $inTime, $late, $noticeMinutes));
    }

    /**
     * @param list<CancellationCauseRowDto> $rows
     *
     * @return list<array{?string, int, float}>
     */
    private static function rows(array $rows): array
    {
        return array_map(static fn (CancellationCauseRowDto $row): array => [$row->value, $row->cancelledTrips, $row->share], $rows);
    }
}
