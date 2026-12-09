<?php

declare(strict_types=1);

namespace App\Tests\Integration\Report;

use App\Entity\CancellationBreakdownDayTotals;
use App\Entity\Route;
use App\Entity\SubAgreement;
use App\Entity\Supplier;
use App\Import\Mapping\StopType;
use App\Report\CancellationBreakdownCalculator;
use App\Report\CancellationBreakdownDto;
use App\Report\CancellationNoticeBand;
use App\Report\CancellationShareRowDto;
use App\Report\CancellationTimeBand;
use App\Report\DateRangeDto;
use App\Repository\CancellationBreakdownDayTotalsRepository;
use App\Repository\OtherSettingException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Checks the panel "Hvor og hvornår kommer aflysningerne?": the locations, the direction, the time
 * of day and the notice. The tests store the totals by hand, with a minimum of 2 stops.
 */
final class CancellationBreakdownCalculatorTest extends KernelTestCase
{
    private EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        self::assertInstanceOf(EntityManagerInterface::class, $entityManager);
        $this->entityManager = $entityManager;
    }

    /**
     * The locations with the most cancelled stops are first. On the same number, the Danish order
     * decides: "Skole Aa" is "Skole Å", so it comes after "Skole B". A location with fewer stops than
     * the minimum is not named, but its stops count in the shares. A stop at a home has no location.
     */
    public function testLocations(): void
    {
        $route = $this->route('A');
        $this->totals($route, 'Skole Aa', StopType::DropOff, 2);
        $this->totals($route, 'Skole B', StopType::Pickup, 1);
        $this->totals($route, 'Skole B', StopType::DropOff, 1);
        $this->totals($route, 'Skole C', StopType::DropOff, 3);
        $this->totals($route, 'Skole D', StopType::DropOff, 1);
        $this->totals($route, null, StopType::Pickup, 5);

        $breakdown = $this->calculate();

        // 8 stops at a location: 3, 2, 2 and the 1 stop of "Skole D", which is left out.
        self::assertSame([['Skole C', 3, 37.5], ['Skole B', 2, 25.0], ['Skole Aa', 2, 25.0]], self::rows($breakdown->locations));
        self::assertSame(1, $breakdown->leftOut);
        self::assertSame(2, $breakdown->minimum);
    }

    /**
     * The database compares the names with no case, so two spellings of a location can come back
     * as the name of different groups. They are one location, with the first spelling. The
     * database gives the drop-off first. A Danish letter has a capital letter too.
     */
    public function testSpellingsWithOtherCapitalLettersAreOneLocation(): void
    {
        $route = $this->route('A');
        $this->totals($route, 'Skole Æ', StopType::DropOff, 1);
        $this->totals($route, 'skole æ', StopType::Pickup, 1, CancellationTimeBand::Midday);

        $breakdown = $this->calculate();

        self::assertCount(1, $breakdown->locations);
        self::assertSame('Skole Æ', $breakdown->locations[0]->value);
        self::assertSame(2, $breakdown->locations[0]->cancelled);
        self::assertSame(0, $breakdown->leftOut);
    }

    /**
     * Only 10 locations are named. A location after the first 10 is not "left out", because it
     * has the minimum.
     */
    public function testOnlyTenLocations(): void
    {
        $route = $this->route('A');
        for ($number = 10; $number <= 21; ++$number) {
            $this->totals($route, 'Skole '.$number, StopType::DropOff, 2);
        }

        $breakdown = $this->calculate();

        self::assertCount(10, $breakdown->locations);
        self::assertSame('Skole 10', $breakdown->locations[0]->value);
        self::assertSame(0, $breakdown->leftOut);
    }

    /**
     * A cancelled pickup at a location is "Hjem fra institution", and a cancelled drop-off at a
     * location is "Ud til institution". The shares are of the stops at a location. A stop at a home
     * has no direction.
     */
    public function testDirections(): void
    {
        $route = $this->route('A');
        $this->totals($route, 'Skole A', StopType::Pickup, 1);
        $this->totals($route, 'Skole A', StopType::DropOff, 3);
        $this->totals($route, null, StopType::DropOff, 4);

        self::assertSame(
            [['activity.places.direction.from_institution', 1, 25.0], ['activity.places.direction.to_institution', 3, 75.0]],
            self::keyRows($this->calculate()->directions),
        );
    }

    /**
     * The time bands and the notice bands count the cancelled pickups, also at a home, as the tile
     * "Aflyste ture". Each block has all bands, in their order, so the bands add up to the tile.
     */
    public function testTimeAndNoticeBands(): void
    {
        $route = $this->route('A');
        $this->totals($route, null, StopType::Pickup, 2, CancellationTimeBand::Morning, CancellationNoticeBand::Late);
        // Two groups with the same notice band, so that the band is a sum.
        $this->totals($route, 'Skole A', StopType::Pickup, 1, CancellationTimeBand::Midday, CancellationNoticeBand::Late);
        $this->totals($route, 'Skole A', StopType::Pickup, 1, CancellationTimeBand::Afternoon, CancellationNoticeBand::Unknown);
        $this->totals($route, 'Skole A', StopType::Pickup, 1, CancellationTimeBand::Other, CancellationNoticeBand::AfterPlannedTime);
        $this->totals($route, 'Skole A', StopType::DropOff, 7, CancellationTimeBand::Morning, CancellationNoticeBand::Late);

        $breakdown = $this->calculate();

        self::assertSame(5, $breakdown->cancelledTrips);
        self::assertSame([
            ['activity.places.time.morning', 2, 40.0],
            ['activity.places.time.forenoon', 0, 0.0],
            ['activity.places.time.midday', 1, 20.0],
            ['activity.places.time.afternoon', 1, 20.0],
            ['activity.places.time.other', 1, 20.0],
        ], self::keyRows($breakdown->timeBands));
        self::assertSame([
            ['activity.places.notice.after_planned_time', 1, 20.0],
            ['activity.places.notice.late', 3, 60.0],
            ['activity.places.notice.up_to_3_hours', 0, 0.0],
            ['activity.places.notice.up_to_12_hours', 0, 0.0],
            ['activity.places.notice.more_than_12_hours', 0, 0.0],
            ['activity.places.notice.unknown', 1, 20.0],
        ], self::keyRows($breakdown->noticeBands));
    }

    /**
     * A period with no cancelled stops is empty, and has no shares. A period with only a cancelled
     * drop-off at a location is not empty.
     */
    public function testEmptyPeriod(): void
    {
        $breakdown = $this->calculate();

        self::assertTrue($breakdown->isEmpty());
        self::assertSame([], $breakdown->locations);
        self::assertNull($breakdown->timeBands[0]->share);
        self::assertNull($breakdown->directions[0]->share);

        $this->totals($this->route('A'), 'Skole A', StopType::DropOff, 2);
        self::assertFalse($this->calculate()->isEmpty());
    }

    /**
     * The supplier filter applies, and the routes of an ignored sub-agreement are not counted.
     */
    public function testFilters(): void
    {
        $supplier = new Supplier()->setName('Vognmand A');
        $this->entityManager->persist($supplier);
        $this->totals($this->route('A', $supplier), 'Skole A', StopType::DropOff, 2);
        $other = $this->route('B');
        $this->totals($other, 'Skole B', StopType::DropOff, 3);
        // The supplier has an id only after the flush.
        $this->entityManager->flush();

        self::assertSame([['Skole A', 2, 100.0]], self::rows($this->calculate($supplier->getId())->locations));

        $other->getSubAgreement()->setIgnored(true);
        $this->entityManager->flush();

        self::assertSame([['Skole A', 2, 100.0]], self::rows($this->calculate()->locations));
    }

    /**
     * A row with another notice limit asks for a build of the totals.
     */
    public function testRowWithAnotherNoticeLimitIsRefused(): void
    {
        $this->entityManager->persist(new CancellationBreakdownDayTotals($this->route('A'), new \DateTimeImmutable('2026-01-05'), 'Skole A', StopType::DropOff, CancellationTimeBand::Morning, CancellationNoticeBand::Late, 1, 30));
        $this->entityManager->flush();

        $this->expectException(OtherSettingException::class);

        $this->calculate();
    }

    private function calculate(?int $supplierId = null): CancellationBreakdownDto
    {
        $this->entityManager->flush();
        $repository = self::getContainer()->get(CancellationBreakdownDayTotalsRepository::class);
        self::assertInstanceOf(CancellationBreakdownDayTotalsRepository::class, $repository);

        return new CancellationBreakdownCalculator($repository, 2)->calculate(DateRangeDto::create(new \DateTimeImmutable('2026-01-01'), new \DateTimeImmutable('2026-01-31')), $supplierId);
    }

    private function route(string $reference, ?Supplier $supplier = null): Route
    {
        $subAgreement = new SubAgreement()->setReference($reference)->setSupplier($supplier);
        $this->entityManager->persist($subAgreement);
        $route = new Route($reference.'-01', $subAgreement);
        $this->entityManager->persist($route);

        return $route;
    }

    private function totals(Route $route, ?string $location, StopType $stopType, int $cancelledStops, CancellationTimeBand $timeBand = CancellationTimeBand::Morning, CancellationNoticeBand $noticeBand = CancellationNoticeBand::Late): void
    {
        $this->entityManager->persist(new CancellationBreakdownDayTotals($route, new \DateTimeImmutable('2026-01-05'), $location, $stopType, $timeBand, $noticeBand, $cancelledStops, 60));
    }

    /**
     * @param list<CancellationShareRowDto> $rows
     *
     * @return list<array{?string, int, ?float}>
     */
    private static function rows(array $rows): array
    {
        return array_map(static fn (CancellationShareRowDto $row): array => [$row->value, $row->cancelled, $row->share], $rows);
    }

    /**
     * @param list<CancellationShareRowDto> $rows
     *
     * @return list<array{?string, int, ?float}>
     */
    private static function keyRows(array $rows): array
    {
        return array_map(static fn (CancellationShareRowDto $row): array => [$row->labelKey, $row->cancelled, $row->share], $rows);
    }
}
