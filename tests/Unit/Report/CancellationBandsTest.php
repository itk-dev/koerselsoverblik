<?php

declare(strict_types=1);

namespace App\Tests\Unit\Report;

use App\Report\CancellationNoticeBand;
use App\Report\CancellationTimeBand;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Checks the bands of the panel "Hvor og hvornår kommer aflysningerne?": the time of day of the
 * planned pickup, and the notice of the cancellation.
 */
final class CancellationBandsTest extends TestCase
{
    /**
     * A time on the edge of two bands is in the later band. A time after midnight of the service
     * day is in the band of the other times.
     */
    #[DataProvider('times')]
    public function testTimeBand(string $plannedTime, CancellationTimeBand $expected): void
    {
        self::assertSame($expected, CancellationTimeBand::fromPlannedTime(new \DateTimeImmutable($plannedTime)));
    }

    /**
     * @return iterable<string, array{string, CancellationTimeBand}>
     */
    public static function times(): iterable
    {
        yield 'before 6' => ['2026-01-05 05:59', CancellationTimeBand::Other];
        yield 'at 6' => ['2026-01-05 06:00', CancellationTimeBand::Morning];
        yield 'before 9' => ['2026-01-05 08:59', CancellationTimeBand::Morning];
        yield 'at 9' => ['2026-01-05 09:00', CancellationTimeBand::Forenoon];
        yield 'at 12' => ['2026-01-05 12:00', CancellationTimeBand::Midday];
        yield 'at 15' => ['2026-01-05 15:00', CancellationTimeBand::Afternoon];
        yield 'before 18' => ['2026-01-05 17:59', CancellationTimeBand::Afternoon];
        yield 'at 18' => ['2026-01-05 18:00', CancellationTimeBand::Other];
        yield 'after midnight of the service day' => ['2026-01-06 00:30', CancellationTimeBand::Other];
    }

    /**
     * The edge of the late band is the notice limit, as the rule of "For sent aflyst". A notice
     * on the edge of a band is in the lower band. A negative notice is a cancellation after the
     * planned time.
     */
    #[DataProvider('notices')]
    public function testNoticeBand(?int $seconds, CancellationNoticeBand $expected): void
    {
        self::assertSame($expected, CancellationNoticeBand::fromNotice($seconds, 3600));
    }

    /**
     * @return iterable<string, array{?int, CancellationNoticeBand}>
     */
    public static function notices(): iterable
    {
        yield 'no notice' => [null, CancellationNoticeBand::Unknown];
        yield 'after the planned time' => [-1, CancellationNoticeBand::AfterPlannedTime];
        yield 'at the planned time' => [0, CancellationNoticeBand::Late];
        yield 'at the limit' => [3600, CancellationNoticeBand::Late];
        yield 'just above the limit' => [3601, CancellationNoticeBand::UpToThreeHours];
        yield 'at 3 hours' => [10800, CancellationNoticeBand::UpToThreeHours];
        yield 'just above 3 hours' => [10801, CancellationNoticeBand::UpToTwelveHours];
        yield 'at 12 hours' => [43200, CancellationNoticeBand::UpToTwelveHours];
        yield 'more than 12 hours' => [43201, CancellationNoticeBand::MoreThanTwelveHours];
    }

    /**
     * The first two bands are the late cancellations.
     */
    public function testLateBands(): void
    {
        self::assertSame(
            [true, true, false, false, false, false],
            array_map(static fn (CancellationNoticeBand $band): bool => $band->isLate(), CancellationNoticeBand::cases()),
        );
    }
}
