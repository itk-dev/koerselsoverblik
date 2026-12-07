<?php

declare(strict_types=1);

namespace App\Tests\Unit\Report;

use App\Report\DriverChangeCountDto;
use App\Report\DriverChangesDto;
use PHPUnit\Framework\TestCase;

/**
 * Checks the shares of the driver changes, and the values of the help text.
 */
final class DriverChangesDtoTest extends TestCase
{
    public function testCountAddsAndGivesTheShares(): void
    {
        $count = new DriverChangeCountDto(20, 10, 2)->add(new DriverChangeCountDto(5, 5, 1));

        self::assertEquals(new DriverChangeCountDto(25, 15, 3), $count);
        self::assertSame(20.0, $count->changePercent());
        self::assertSame(60.0, $count->fixedDriverPercent());
    }

    /**
     * No citizen with a fixed driver gives no share of the changes, and no regular citizen gives
     * no share of the fixed drivers.
     */
    public function testCountWithNoTripsHasNoShares(): void
    {
        self::assertNull(DriverChangeCountDto::empty()->changePercent());
        self::assertNull(DriverChangeCountDto::empty()->fixedDriverPercent());
        self::assertNull(new DriverChangeCountDto(8, 0, 0)->changePercent());
        self::assertSame(0.0, new DriverChangeCountDto(8, 0, 0)->fixedDriverPercent());
    }

    public function testTrendsHaveTheChangeAndTheHistory(): void
    {
        $dto = new DriverChangesDto(
            new DriverChangeCountDto(20, 10, 2),
            new DriverChangeCountDto(10, 10, 3),
            [DriverChangeCountDto::empty(), new DriverChangeCountDto(20, 10, 2)],
            [],
            8,
            60,
        );

        self::assertSame(20.0, $dto->changes()->current);
        self::assertEqualsWithDelta(-10.0, $dto->changes()->change, 0.0001);
        self::assertSame([null, 20.0], $dto->changes()->history);
        self::assertSame(50.0, $dto->fixedDriver()->current);
        self::assertSame(-50.0, $dto->fixedDriver()->change);
        self::assertSame([null, 50.0], $dto->fixedDriver()->history);
    }

    /**
     * With no comparison period, or no value in one of the periods, there is no change.
     */
    public function testNoComparisonGivesNoChange(): void
    {
        $history = [new DriverChangeCountDto(20, 10, 2)];

        self::assertNull(new DriverChangesDto(new DriverChangeCountDto(20, 10, 2), null, $history, [], 8, 60)->changes()->change);
        self::assertNull(new DriverChangesDto(new DriverChangeCountDto(20, 10, 2), DriverChangeCountDto::empty(), $history, [], 8, 60)->changes()->change);
        self::assertNull(new DriverChangesDto(DriverChangeCountDto::empty(), new DriverChangeCountDto(20, 10, 2), $history, [], 8, 60)->changes()->change);
    }

    /**
     * A supplier with no driver changes has no share. "Unknown" has the key ''.
     */
    public function testShareOfASupplier(): void
    {
        $dto = new DriverChangesDto(DriverChangeCountDto::empty(), null, [DriverChangeCountDto::empty()], ['Vognmand A' => new DriverChangeCountDto(10, 10, 1), '' => new DriverChangeCountDto(8, 8, 2)], 8, 60);

        self::assertSame(10.0, $dto->supplierChanges('Vognmand A'));
        self::assertSame(25.0, $dto->supplierChanges(null));
        self::assertNull($dto->supplierChanges('Vognmand B'));
    }

    /**
     * The help text writes the limit as tenths, and the highest share is the rest.
     */
    public function testLimitInTenthsAndTheHighestShare(): void
    {
        $dto = new DriverChangesDto(DriverChangeCountDto::empty(), null, [DriverChangeCountDto::empty()], [], 8, 70);

        self::assertSame(7, $dto->limitInTenths());
        self::assertSame(30, $dto->maxChangePercent());
    }
}
