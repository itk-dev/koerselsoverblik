<?php

declare(strict_types=1);

namespace App\Import;

/**
 * The temporary rule of the driver changes. See "Driver changes" in the open decisions in
 * docs/architecture.md.
 *
 * A regular citizen has at least the minimum of counted trips in one direction in a calendar
 * month. The fixed driver drives at least the percent of these trips. A driver change is a trip of
 * a citizen with a fixed driver that another person drove. The percent is more than 50, so a
 * citizen has at most one fixed driver.
 *
 * @phpstan-type Trip array{route: int, serviceDate: \DateTimeImmutable, person: string, home: bool, driver: string}
 * @phpstan-type DayCount array{route: int, serviceDate: \DateTimeImmutable, regularTrips: int, fixedDriverTrips: int, driverChanges: int}
 */
final readonly class FixedDriverCalculator
{
    /**
     * The allowed values of the percent. The page writes the percent as "6 af 10", so it is a
     * multiple of 10.
     */
    public const array PERCENTS = [60, 70, 80, 90];

    /**
     * @param int $minTrips   the value of APP_FIXED_DRIVER_MIN_TRIPS
     * @param int $minPercent the value of APP_FIXED_DRIVER_MIN_PERCENT
     *
     * @throws \LogicException if the minimum is less than 1, or the percent is not 60, 70, 80 or 90
     */
    public function __construct(
        private int $minTrips,
        private int $minPercent,
    ) {
        if ($minTrips < 1) {
            throw new \LogicException(\sprintf('APP_FIXED_DRIVER_MIN_TRIPS must be 1 or more, not %d.', $minTrips));
        }
        if (!\in_array($minPercent, self::PERCENTS, true)) {
            throw new \LogicException(\sprintf('APP_FIXED_DRIVER_MIN_PERCENT must be 60, 70, 80 or 90, not %d.', $minPercent));
        }
    }

    /**
     * Counts the trips of each route and date. A route and date with no trip of a regular citizen
     * has no item.
     *
     * @param iterable<Trip> $trips the counted trips of one calendar month: not cancelled, with a person id, and with a person as the driver
     *
     * @return list<DayCount> in no fixed order
     */
    public function count(iterable $trips): array
    {
        /** @var array<string, non-empty-list<Trip>> $citizens the trips of each citizen and direction */
        $citizens = [];
        foreach ($trips as $trip) {
            // json_encode() and not a concatenation, so that no person id can make two keys one.
            $citizens[json_encode([$trip['person'], $trip['home']], \JSON_THROW_ON_ERROR)][] = $trip;
        }

        $days = [];
        foreach ($citizens as $citizenTrips) {
            if (\count($citizenTrips) < $this->minTrips) {
                continue;
            }
            $fixedDriver = $this->fixedDriver($citizenTrips);
            foreach ($citizenTrips as $trip) {
                $key = json_encode([$trip['route'], $trip['serviceDate']->format('Y-m-d')], \JSON_THROW_ON_ERROR);
                $days[$key] ??= ['route' => $trip['route'], 'serviceDate' => $trip['serviceDate'], 'regularTrips' => 0, 'fixedDriverTrips' => 0, 'driverChanges' => 0];
                ++$days[$key]['regularTrips'];
                if (null === $fixedDriver) {
                    continue;
                }
                ++$days[$key]['fixedDriverTrips'];
                if ($trip['driver'] !== $fixedDriver) {
                    ++$days[$key]['driverChanges'];
                }
            }
        }

        return array_values($days);
    }

    /**
     * Gives the driver of at least the percent of the trips, or null if no driver has it.
     *
     * @param non-empty-list<Trip> $trips
     */
    private function fixedDriver(array $trips): ?string
    {
        $counts = [];
        foreach ($trips as $trip) {
            // A key in a PHP array that looks like a number becomes an int, so the count is kept
            // with the driver id as text.
            $counts[$trip['driver']] = [$trip['driver'], ($counts[$trip['driver']][1] ?? 0) + 1];
        }
        foreach ($counts as [$driver, $count]) {
            if ($count * 100 >= $this->minPercent * \count($trips)) {
                return $driver;
            }
        }

        return null;
    }
}
