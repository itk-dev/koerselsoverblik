<?php

declare(strict_types=1);

namespace App\Tests\Unit\Import;

use App\Import\FixedDriverCalculator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The rule of the driver changes, with the cases of the issue. The trips are on route 1 on the
 * days of January 2026, unless a case tells otherwise.
 *
 * @phpstan-import-type Trip from FixedDriverCalculator
 * @phpstan-import-type DayCount from FixedDriverCalculator
 */
final class FixedDriverCalculatorTest extends TestCase
{
    /**
     * 7 trips with driver A and 3 with driver B: A drives 7 of 10, so A is the fixed driver, and
     * the 3 trips with B are driver changes.
     */
    public function testDriverOfSixOfTenIsTheFixedDriverAndTheOtherTripsAreChanges(): void
    {
        $trips = self::trips('P-1', false, ['A', 'A', 'A', 'A', 'A', 'A', 'A', 'B', 'B', 'B']);

        self::assertSame([10, 10, 3], self::sums(self::calculator()->count($trips)));
    }

    /**
     * 5 trips with A and 5 with B: no driver has 6 of 10. The citizen is regular, but has no fixed
     * driver, so no trip is a driver change.
     */
    public function testCitizenWithNoMajorityHasNoFixedDriver(): void
    {
        $trips = self::trips('P-1', false, ['A', 'B', 'A', 'B', 'A', 'B', 'A', 'B', 'A', 'B']);

        self::assertSame([10, 0, 0], self::sums(self::calculator()->count($trips)));
    }

    /**
     * The limit is included: 6 of 10 is enough with 60 %, and 7 of 10 is not enough with 80 %.
     */
    public function testLimitIsIncluded(): void
    {
        $trips = self::trips('P-1', false, ['A', 'A', 'A', 'A', 'A', 'A', 'B', 'B', 'C', 'C']);

        self::assertSame([10, 10, 4], self::sums(self::calculator()->count($trips)));
        self::assertSame([10, 0, 0], self::sums(new FixedDriverCalculator(8, 80)->count(self::trips('P-1', false, [...array_fill(0, 7, 'A'), 'B', 'B', 'B']))));
    }

    /**
     * A citizen with fewer trips than the minimum in a direction is not regular, so the trips are
     * not counted. The minimum is included. A citizen who is not regular does not stop the count
     * of the citizens after them.
     */
    public function testCitizenWithFewerTripsThanTheMinimumIsNotCounted(): void
    {
        self::assertSame([], self::calculator()->count(self::trips('P-1', false, array_fill(0, 7, 'A'))));
        self::assertSame([8, 8, 0], self::sums(self::calculator()->count(self::trips('P-1', false, array_fill(0, 8, 'A')))));
        self::assertSame([8, 8, 0], self::sums(self::calculator()->count([...self::trips('P-1', false, array_fill(0, 7, 'A')), ...self::trips('P-2', false, array_fill(0, 8, 'B'))])));
    }

    /**
     * Each direction has its own fixed driver. Driver A out and driver B home is the plan, not a
     * driver change.
     */
    public function testDirectionsHaveTheirOwnFixedDriver(): void
    {
        $trips = [...self::trips('P-1', false, array_fill(0, 8, 'A')), ...self::trips('P-1', true, array_fill(0, 8, 'B'))];

        self::assertSame([16, 16, 0], self::sums(self::calculator()->count($trips)));
    }

    /**
     * Each citizen has their own fixed driver. A driver who is fixed for one citizen is a change
     * for another citizen.
     */
    public function testCitizensHaveTheirOwnFixedDriver(): void
    {
        $trips = [...self::trips('P-1', false, array_fill(0, 8, 'A')), ...self::trips('P-2', false, [...array_fill(0, 7, 'B'), 'A'])];

        self::assertSame([16, 16, 1], self::sums(self::calculator()->count($trips)));
    }

    /**
     * A driver id is text. "7" and "07" are two drivers, also when PHP reads a key that looks like
     * a number as an int.
     */
    public function testDriverIdIsText(): void
    {
        $trips = self::trips('P-1', false, ['7', '7', '7', '7', '7', '7', '07', '07']);

        $days = self::calculator()->count($trips);

        self::assertSame([8, 8, 2], self::sums($days));
    }

    /**
     * The counts are for each route and date. A citizen who moves to another route with another
     * driver gets the driver changes on the dates of that route. On 7 January, the citizen has a
     * trip on each route, so the date has one item for each route.
     */
    public function testCountsAreForEachRouteAndDate(): void
    {
        $trips = self::trips('P-1', false, array_fill(0, 7, 'A'));
        foreach (self::trips('P-1', false, ['B', 'B', 'B'], 7) as $trip) {
            $trips[] = ['route' => 2] + $trip;
        }
        // Two regular citizens on the same route and date give one item.
        $trips = [...$trips, ...self::trips('P-2', true, array_fill(0, 8, 'A'))];

        $days = self::calculator()->count($trips);

        self::assertCount(11, $days);
        // The result is a list, not keyed by the route and the date.
        self::assertSame(range(0, 10), array_keys($days));
        $byDay = [];
        foreach ($days as $day) {
            $byDay[$day['route'].' '.$day['serviceDate']->format('Y-m-d')] = [$day['regularTrips'], $day['fixedDriverTrips'], $day['driverChanges']];
        }
        self::assertSame([2, 2, 0], $byDay['1 2026-01-01']);
        self::assertSame([2, 2, 0], $byDay['1 2026-01-07']);
        self::assertSame([1, 1, 0], $byDay['1 2026-01-08']);
        self::assertSame([1, 1, 1], $byDay['2 2026-01-07']);
        self::assertSame([1, 1, 1], $byDay['2 2026-01-09']);
    }

    /**
     * A driver just below the limit is not the fixed driver: 16 of 23 trips is 69.6 %, which is
     * less than 70 %.
     */
    public function testDriverJustBelowTheLimitIsNotTheFixedDriver(): void
    {
        $trips = self::trips('P-1', false, [...array_fill(0, 16, 'A'), ...array_fill(0, 7, 'B')]);

        self::assertSame([23, 0, 0], self::sums(new FixedDriverCalculator(8, 70)->count($trips)));
    }

    /**
     * A person id and a direction can never make one key with another person id.
     */
    public function testPersonIdsThatLookAlikeAreTwoCitizens(): void
    {
        $trips = [...self::trips('P-1', false, array_fill(0, 4, 'A')), ...self::trips('["P-1",false]', false, array_fill(0, 4, 'A'))];

        self::assertSame([], self::calculator()->count($trips));
    }

    /**
     * @param \Closure(): FixedDriverCalculator $create
     */
    #[DataProvider('invalidSettings')]
    public function testInvalidSettingIsRejected(\Closure $create, string $message): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessageIsOrContains($message);

        $create();
    }

    /**
     * @return iterable<string, array{\Closure(): FixedDriverCalculator, string}>
     */
    public static function invalidSettings(): iterable
    {
        yield 'no trips' => [static fn (): FixedDriverCalculator => new FixedDriverCalculator(0, 60), 'APP_FIXED_DRIVER_MIN_TRIPS must be 1 or more, not 0.'];
        // Two drivers can have 50 %, so the citizen would have two fixed drivers.
        yield 'half' => [static fn (): FixedDriverCalculator => new FixedDriverCalculator(8, 50), 'APP_FIXED_DRIVER_MIN_PERCENT must be 60, 70, 80 or 90, not 50.'];
        // The page writes the limit as "6 af 10".
        yield 'not a multiple of 10' => [static fn (): FixedDriverCalculator => new FixedDriverCalculator(8, 65), 'APP_FIXED_DRIVER_MIN_PERCENT must be 60, 70, 80 or 90, not 65.'];
        yield 'all trips' => [static fn (): FixedDriverCalculator => new FixedDriverCalculator(8, 100), 'APP_FIXED_DRIVER_MIN_PERCENT must be 60, 70, 80 or 90, not 100.'];
    }

    public function testLowestSettingsAreAccepted(): void
    {
        self::assertSame([1, 1, 0], self::sums(new FixedDriverCalculator(1, 60)->count(self::trips('P-1', false, ['A']))));
        self::assertSame([1, 1, 0], self::sums(new FixedDriverCalculator(1, 90)->count(self::trips('P-1', false, ['A']))));
    }

    private static function calculator(): FixedDriverCalculator
    {
        return new FixedDriverCalculator(8, 60);
    }

    /**
     * Gives one trip on route 1 for each driver, on one day after the other.
     *
     * @param list<string> $drivers
     * @param int          $firstDay the day in January 2026 of the first trip
     *
     * @return list<Trip>
     */
    private static function trips(string $person, bool $home, array $drivers, int $firstDay = 1): array
    {
        $trips = [];
        foreach ($drivers as $index => $driver) {
            $trips[] = [
                'route' => 1,
                'serviceDate' => new \DateTimeImmutable(\sprintf('2026-01-%02d', $firstDay + $index)),
                'person' => $person,
                'home' => $home,
                'driver' => $driver,
            ];
        }

        return $trips;
    }

    /**
     * Gives the sums of the trips of the regular citizens, the trips of the citizens with a fixed
     * driver, and the driver changes.
     *
     * @param list<DayCount> $days
     *
     * @return array{int, int, int}
     */
    private static function sums(array $days): array
    {
        return [
            array_sum(array_column($days, 'regularTrips')),
            array_sum(array_column($days, 'fixedDriverTrips')),
            array_sum(array_column($days, 'driverChanges')),
        ];
    }
}
