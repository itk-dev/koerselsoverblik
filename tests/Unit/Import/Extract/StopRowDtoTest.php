<?php

declare(strict_types=1);

namespace App\Tests\Unit\Import\Extract;

use App\Import\Extract\StopRowDto;
use App\Import\Mapping\StopStatus;
use App\Import\Mapping\StopType;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Checks that a stop row gets the converted values of a row with application types.
 *
 * The times in the values are wall-clock times. The stop row has them in the PHP default time
 * zone, Europe/Copenhagen in phpunit.dist.xml. See ADR 005.
 *
 * @phpstan-import-type StopRowValues from StopRowDto
 */
final class StopRowDtoTest extends TestCase
{
    public function testValuesGiveTheStopRow(): void
    {
        $row = self::fromValues(self::values(), 'D-1');

        self::assertSame(4, $row->rowNumber);
        self::assertSame('D-1', $row->rowKey);
        self::assertSame('R-01', $row->route);
        self::assertSame('P-001', $row->personId);
        self::assertLocal('2026-01-05 00:00:00', $row->serviceDate);
        self::assertSame(3, $row->run);
        self::assertSame(StopType::Pickup, $row->stopType);
        self::assertSame(StopStatus::Cancelled, $row->stopStatus);
        self::assertSame(2, $row->passengersAfter);
        self::assertSame(3.5, $row->nextDistanceKm);
        self::assertSame(7.5, $row->nextDurationMin);
        self::assertLocal('2026-01-05 07:10:00', $row->plannedTime);
        self::assertLocal('2026-01-05 07:12:00', $row->actualTime);
        self::assertSame(120, $row->delaySeconds);
        self::assertTrue($row->plannedSolo);
        self::assertSame('Skole 1', $row->locationName);
        self::assertLocal('2026-01-04 14:00:00', $row->cancelledAt);
        // 17 hours and 10 minutes from 14:00 the day before to 07:10.
        self::assertSame(61_800, $row->cancellationNoticeSeconds);
        self::assertSame('Driver app', $row->cancellationChannel);
        self::assertSame('NoShow', $row->cancellationCategory);
        self::assertSame(['D-7', 'Person'], [$row->driverId, $row->driverType]);
    }

    public function testEmptyValuesGiveNull(): void
    {
        $values = self::values();
        $values['person_id'] = null;
        $values['passengers_after'] = null;
        $values['next_distance_km'] = null;
        $values['next_duration_min'] = null;
        $values['actual_time'] = null;
        $values['planned_solo'] = null;
        $values['location_name'] = null;
        $values['cancelled_at'] = null;
        $values['cancellation_channel'] = null;
        $values['cancellation_category'] = null;
        $values['driver_id'] = null;
        $values['driver_type'] = null;

        $row = self::fromValues($values);

        self::assertNull($row->rowKey);
        self::assertNull($row->personId);
        self::assertNull($row->passengersAfter);
        self::assertNull($row->nextDistanceKm);
        self::assertNull($row->nextDurationMin);
        self::assertNull($row->actualTime);
        self::assertNull($row->delaySeconds);
        self::assertNull($row->plannedSolo);
        self::assertNull($row->locationName);
        self::assertNull($row->cancelledAt);
        self::assertNull($row->cancellationNoticeSeconds);
        self::assertNull($row->cancellationChannel);
        self::assertNull($row->cancellationCategory);
        self::assertNull($row->driverId);
        self::assertNull($row->driverType);
    }

    /**
     * The notice is from the time of the cancellation to the planned time, with the date. A
     * cancellation after the planned time has a negative notice.
     */
    #[DataProvider('notices')]
    public function testNoticeIsFromTheCancellationToThePlannedTime(string $plannedTime, string $cancelledAt, int $expected): void
    {
        $values = self::values();
        $values['planned_time'] = new \DateTimeImmutable($plannedTime);
        $values['cancelled_at'] = new \DateTimeImmutable($cancelledAt);

        self::assertSame($expected, self::fromValues($values)->cancellationNoticeSeconds);
    }

    /**
     * @return iterable<string, array{string, string, int}>
     */
    public static function notices(): iterable
    {
        yield 'on the day before' => ['2026-01-05 08:00', '2026-01-04 14:00', 1_080 * 60];
        yield '61 minutes before' => ['2026-01-05 08:00', '2026-01-05 06:59', 61 * 60];
        yield '60 minutes before' => ['2026-01-05 08:00', '2026-01-05 07:00', 60 * 60];
        yield 'on the planned time' => ['2026-01-05 08:00', '2026-01-05 08:00', 0];
        yield 'after the planned time' => ['2026-01-05 08:00', '2026-01-05 08:05', -5 * 60];
    }

    /**
     * The clocks go forward on 29 March 2026. From 22:00 the day before to 07:00 is 8 hours, not
     * the 9 hours of the wall clock.
     */
    public function testNoticeAcrossTheChangeToSummerTimeIsCorrect(): void
    {
        $values = self::values();
        $values['service_date'] = new \DateTimeImmutable('2026-03-29');
        $values['planned_time'] = new \DateInterval('PT7H');
        $values['cancelled_at'] = new \DateTimeImmutable('2026-03-28 22:00');

        self::assertSame(8 * 3600, self::fromValues($values)->cancellationNoticeSeconds);
    }

    /**
     * The clocks go back on 25 October 2026. From 22:00 the day before to 07:00 is 10 hours.
     */
    public function testNoticeAcrossTheChangeToWinterTimeIsCorrect(): void
    {
        $values = self::values();
        $values['service_date'] = new \DateTimeImmutable('2026-10-25');
        $values['planned_time'] = new \DateInterval('PT7H');
        $values['cancelled_at'] = new \DateTimeImmutable('2026-10-24 22:00');

        self::assertSame(10 * 3600, self::fromValues($values)->cancellationNoticeSeconds);
    }

    /**
     * The time of the cancellation is a wall-clock time, as the other times.
     */
    #[DataProvider('valueTimeZones')]
    public function testTimeOfTheCancellationIsAWallClockTime(string $timeZone): void
    {
        $values = self::values();
        $values['cancelled_at'] = new \DateTimeImmutable('2026-01-04 14:00', new \DateTimeZone($timeZone));

        self::assertLocal('2026-01-04 14:00:00', self::fromValues($values)->cancelledAt);
    }

    /**
     * The delay keeps its seconds. The figures compare it with the tolerance in minutes × 60, so
     * no rounding rule is necessary.
     */
    #[DataProvider('delays')]
    public function testDelayKeepsItsSeconds(string $actualTime, int $expected): void
    {
        $values = self::values();
        $values['planned_time'] = new \DateTimeImmutable('2026-01-05 07:10:00');
        $values['actual_time'] = new \DateTimeImmutable($actualTime);

        self::assertSame($expected, self::fromValues($values)->delaySeconds);
    }

    /**
     * @return iterable<string, array{string, int}>
     */
    public static function delays(): iterable
    {
        yield 'exactly 5 minutes late' => ['2026-01-05 07:15:00', 300];
        yield 'one second more' => ['2026-01-05 07:15:01', 301];
        yield 'on the planned time' => ['2026-01-05 07:10:00', 0];
        yield 'early' => ['2026-01-05 07:08:30', -90];
    }

    /**
     * A planned time of 24:00 or more is on the next day. The registration of the driver has the
     * date of the next day.
     */
    public function testDelayAfterMidnightIsCorrect(): void
    {
        $values = self::values();
        $values['planned_time'] = new \DateInterval('PT24H30M');
        $values['actual_time'] = new \DateTimeImmutable('2026-01-06 00:33');

        self::assertSame(180, self::fromValues($values)->delaySeconds);
    }

    /**
     * The service date is a calendar date. The time zone of the value does not change it.
     */
    #[DataProvider('valueTimeZones')]
    public function testServiceDateFromADateAndTimeHasNoTime(string $timeZone): void
    {
        $values = self::values();
        $values['service_date'] = new \DateTimeImmutable('2026-01-05 00:30:10', new \DateTimeZone($timeZone));

        self::assertLocal('2026-01-05 00:00:00', self::fromValues($values)->serviceDate);
    }

    public function testTimeIsOnTheServiceDate(): void
    {
        $values = self::values();
        $values['service_date'] = new \DateTimeImmutable('2026-01-05 13:45:10');
        $values['planned_time'] = new \DateInterval('PT7H10M5S');
        $values['actual_time'] = new \DateInterval('PT7H12M');

        $row = self::fromValues($values);

        self::assertLocal('2026-01-05 07:10:05', $row->plannedTime);
        self::assertLocal('2026-01-05 07:12:00', $row->actualTime);
    }

    public function testTimeOf24OrMoreIsOnTheNextDay(): void
    {
        $values = self::values();
        $values['planned_time'] = new \DateInterval('PT25H10M');

        $row = self::fromValues($values);

        self::assertLocal('2026-01-06 01:10:00', $row->plannedTime);
        self::assertSame('2026-01-05', $row->serviceDate->format('Y-m-d'));
    }

    /**
     * The values from CellConverter are wall-clock times. StopRowDto does not use the time zone of
     * the value object.
     */
    #[DataProvider('valueTimeZones')]
    public function testDateAndTimeIsAWallClockTime(string $timeZone): void
    {
        $values = self::values();
        $values['planned_time'] = new \DateTimeImmutable('2026-01-05 07:10', new \DateTimeZone($timeZone));

        self::assertLocal('2026-01-05 07:10:00', self::fromValues($values)->plannedTime);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function valueTimeZones(): iterable
    {
        yield 'UTC' => ['UTC'];
        yield 'another time zone' => ['America/New_York'];
    }

    /**
     * A time in summer time keeps its wall-clock time, with the offset of summer time.
     */
    public function testSummerTime(): void
    {
        $values = self::values();
        $values['service_date'] = new \DateTimeImmutable('2026-06-15');
        $values['planned_time'] = new \DateInterval('PT7H10M');
        $values['actual_time'] = new \DateTimeImmutable('2026-06-15 07:12');

        $row = self::fromValues($values);

        self::assertLocal('2026-06-15 07:10:00', $row->plannedTime);
        self::assertLocal('2026-06-15 07:12:00', $row->actualTime);
        self::assertSame('+02:00', $row->plannedTime->format('P'));
    }

    /**
     * The clocks go forward from 02:00 to 03:00 on 29 March 2026, so 02:30 does not exist. PHP
     * reads it as 03:30 summer time. See "Times" in docs/architecture.md.
     */
    public function testTimeInTheGapOfTheChangeToSummerTimeIsOneHourLater(): void
    {
        $values = self::values();
        $values['service_date'] = new \DateTimeImmutable('2026-03-29');
        $values['planned_time'] = new \DateInterval('PT2H30M');
        $values['actual_time'] = new \DateTimeImmutable('2026-03-29 02:30');

        $row = self::fromValues($values);

        self::assertLocal('2026-03-29 03:30:00', $row->plannedTime);
        self::assertLocal('2026-03-29 03:30:00', $row->actualTime);
    }

    /**
     * The clocks go back from 03:00 to 02:00 on 25 October 2026, so 02:30 occurs two times. PHP
     * reads it as 02:30 winter time.
     */
    public function testTimeThatOccursTwoTimesIsInWinterTime(): void
    {
        $values = self::values();
        $values['service_date'] = new \DateTimeImmutable('2026-10-25');
        $values['planned_time'] = new \DateInterval('PT2H30M');
        $values['actual_time'] = new \DateTimeImmutable('2026-10-25 02:30');

        $row = self::fromValues($values);

        self::assertLocal('2026-10-25 02:30:00', $row->plannedTime);
        self::assertLocal('2026-10-25 02:30:00', $row->actualTime);
        self::assertSame('+01:00', $row->plannedTime->format('P'));
    }

    /**
     * The clocks go forward on 29 March 2026. From 00:30 to 03:30 local time is 2 hours.
     */
    public function testDelayAcrossTheChangeToSummerTimeIsCorrect(): void
    {
        $values = self::values();
        $values['service_date'] = new \DateTimeImmutable('2026-03-29');
        $values['planned_time'] = new \DateInterval('PT0H30M');
        $values['actual_time'] = new \DateInterval('PT3H30M');

        self::assertSame(7200, self::fromValues($values)->delaySeconds);
    }

    /**
     * @param StopRowValues $values
     */
    private static function fromValues(array $values, ?string $rowKey = null): StopRowDto
    {
        return StopRowDto::fromValues(4, $rowKey, $values);
    }

    private static function assertLocal(string $expected, ?\DateTimeImmutable $value): void
    {
        self::assertNotNull($value);
        self::assertSame($expected, $value->format('Y-m-d H:i:s'));
        self::assertSame('Europe/Copenhagen', $value->getTimezone()->getName());
    }

    /**
     * @return StopRowValues
     */
    private static function values(): array
    {
        return [
            'route' => 'R-01',
            'person_id' => 'P-001',
            'service_date' => new \DateTimeImmutable('2026-01-05'),
            'run' => 3,
            'stop_type' => 'pickup',
            'stop_status' => 'cancelled',
            'passengers_after' => 2,
            'next_distance_km' => 3.5,
            'next_duration_min' => 7.5,
            'planned_time' => new \DateTimeImmutable('2026-01-05 07:10'),
            'actual_time' => new \DateTimeImmutable('2026-01-05 07:12'),
            'planned_solo' => true,
            'location_name' => 'Skole 1',
            'cancelled_at' => new \DateTimeImmutable('2026-01-04 14:00'),
            'cancellation_channel' => 'Driver app',
            'cancellation_category' => 'NoShow',
            'driver_id' => 'D-7',
            'driver_type' => 'Person',
        ];
    }
}
