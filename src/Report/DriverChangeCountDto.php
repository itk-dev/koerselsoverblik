<?php

declare(strict_types=1);

namespace App\Report;

/**
 * The sums of the driver changes of a period: the trips of the regular citizens, of them the trips
 * of the citizens with a fixed driver, and of these the driver changes. See "Driver changes" in
 * docs/charts.md.
 */
final readonly class DriverChangeCountDto
{
    public function __construct(
        public int $regularTrips,
        public int $fixedDriverTrips,
        public int $driverChanges,
    ) {
    }

    public static function empty(): self
    {
        return new self(0, 0, 0);
    }

    public function add(self $other): self
    {
        return new self(
            $this->regularTrips + $other->regularTrips,
            $this->fixedDriverTrips + $other->fixedDriverTrips,
            $this->driverChanges + $other->driverChanges,
        );
    }

    /**
     * Gives the driver changes in percent of the trips of the citizens with a fixed driver, or
     * null if no citizen has a fixed driver.
     */
    public function changePercent(): ?float
    {
        return 0 === $this->fixedDriverTrips ? null : $this->driverChanges / $this->fixedDriverTrips * 100;
    }

    /**
     * Gives the trips of the citizens with a fixed driver in percent of the trips of the regular
     * citizens, or null if the period has no regular citizen.
     */
    public function fixedDriverPercent(): ?float
    {
        return 0 === $this->regularTrips ? null : $this->fixedDriverTrips / $this->regularTrips * 100;
    }
}
