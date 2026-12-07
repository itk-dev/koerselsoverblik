<?php

declare(strict_types=1);

namespace App\Report;

/**
 * The driver changes of the punctuality page: the selected period, the comparison period, the 12
 * months up to the period, and each supplier. The changes and the history are shares, so that
 * months with different volumes can be compared. See "Driver changes" in docs/charts.md.
 */
final readonly class DriverChangesDto
{
    private const int TENTHS = 10;

    /**
     * @param ?DriverChangeCountDto                $comparison the sums of the comparison period, or null if the page has none
     * @param non-empty-list<DriverChangeCountDto> $history    the sums of each month, the oldest first
     * @param array<string, DriverChangeCountDto>  $suppliers  the sums of each supplier in the selected period, keyed by the name, or '' for "Unknown"
     * @param int                                  $minTrips   the value of APP_FIXED_DRIVER_MIN_TRIPS
     * @param int                                  $minPercent the value of APP_FIXED_DRIVER_MIN_PERCENT
     */
    public function __construct(
        public DriverChangeCountDto $selected,
        public ?DriverChangeCountDto $comparison,
        public array $history,
        public array $suppliers,
        public int $minTrips,
        public int $minPercent,
    ) {
    }

    /**
     * Gives the share of the driver changes of the trips of the citizens with a fixed driver.
     */
    public function changes(): ShareTrendDto
    {
        return $this->trend(static fn (DriverChangeCountDto $count): ?float => $count->changePercent());
    }

    /**
     * Gives the share of the trips of the regular citizens where the citizen has a fixed driver.
     */
    public function fixedDriver(): ShareTrendDto
    {
        return $this->trend(static fn (DriverChangeCountDto $count): ?float => $count->fixedDriverPercent());
    }

    /**
     * Gives the share of the driver changes of a supplier, or null if no citizen of the supplier
     * has a fixed driver.
     *
     * @param ?string $supplier the name of the supplier, or null for "Unknown"
     */
    public function supplierChanges(?string $supplier): ?float
    {
        return ($this->suppliers[$supplier ?? ''] ?? null)?->changePercent();
    }

    /**
     * Gives the limit as tenths: 6 for "6 af 10". The limit is always a multiple of 10.
     */
    public function limitInTenths(): int
    {
        return intdiv($this->minPercent, self::TENTHS);
    }

    /**
     * Gives the highest possible share of the driver changes. The fixed driver drives at least the
     * limit, so the other drivers drive at most the rest.
     */
    public function maxChangePercent(): int
    {
        return 100 - $this->minPercent;
    }

    /**
     * @param \Closure(DriverChangeCountDto): ?float $share
     */
    private function trend(\Closure $share): ShareTrendDto
    {
        $current = $share($this->selected);
        $before = null === $this->comparison ? null : $share($this->comparison);

        return new ShareTrendDto(
            $current,
            null === $current || null === $before ? null : $current - $before,
            array_map($share, $this->history),
        );
    }
}
