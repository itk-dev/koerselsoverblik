<?php

declare(strict_types=1);

namespace App\Tests\Unit\Report;

use App\Report\PunctualityTone;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Checks the tone of a punctuality measure: ok at or above the target, warn at or above the
 * warning limit, danger below. The two limits come from the configuration.
 */
final class PunctualityToneTest extends TestCase
{
    #[DataProvider('percents')]
    public function testToneOfAPercent(?float $percent, ?PunctualityTone $expected): void
    {
        self::assertSame($expected, PunctualityTone::fromPercent($percent, 90, 70));
    }

    /**
     * @return iterable<string, array{?float, ?PunctualityTone}>
     */
    public static function percents(): iterable
    {
        yield 'above the target' => [95.0, PunctualityTone::Ok];
        yield 'at the target' => [90.0, PunctualityTone::Ok];
        yield 'just below the target' => [89.9, PunctualityTone::Warn];
        yield 'at the warning limit' => [70.0, PunctualityTone::Warn];
        yield 'just below the warning limit' => [69.9, PunctualityTone::Danger];
        yield 'no value' => [null, null];
    }

    /**
     * Another warning limit moves the edge between warn and danger.
     */
    public function testWarningLimitComesFromTheArgument(): void
    {
        self::assertSame(PunctualityTone::Warn, PunctualityTone::fromPercent(60.0, 90, 60));
        self::assertSame(PunctualityTone::Danger, PunctualityTone::fromPercent(69.9, 90, 80));
        // A warning limit equal to the target gives no warn.
        self::assertSame(PunctualityTone::Danger, PunctualityTone::fromPercent(89.9, 90, 90));
    }

    public function testReachesTarget(): void
    {
        self::assertTrue(PunctualityTone::reachesTarget(90.0, 90));
        self::assertFalse(PunctualityTone::reachesTarget(89.9, 90));
        self::assertFalse(PunctualityTone::reachesTarget(null, 90));
    }
}
