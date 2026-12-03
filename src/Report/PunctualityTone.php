<?php

declare(strict_types=1);

namespace App\Report;

/**
 * The tone of a punctuality measure on the page.
 */
enum PunctualityTone: string
{
    case Ok = 'ok';
    case Warn = 'warn';
    case Danger = 'danger';

    /**
     * Gives the tone of a percent, or null if the measure has no value. At or above the target, a
     * measure is ok. Below the target, a measure at or above the warning limit is a warning, and
     * below it a danger.
     *
     * @param float $target       the value of APP_PUNCTUALITY_TARGET
     * @param float $warningLimit the value of APP_PUNCTUALITY_WARNING_LIMIT
     */
    public static function fromPercent(?float $percent, float $target, float $warningLimit): ?self
    {
        return match (true) {
            null === $percent => null,
            self::reachesTarget($percent, $target) => self::Ok,
            $percent >= $warningLimit => self::Warn,
            default => self::Danger,
        };
    }

    /**
     * Tells if a measure reaches the target. A measure with no value does not.
     *
     * @param float $target the value of APP_PUNCTUALITY_TARGET
     */
    public static function reachesTarget(?float $percent, float $target): bool
    {
        return null !== $percent && $percent >= $target;
    }
}
