<?php

declare(strict_types=1);

namespace App\Repository;

/**
 * Some totals were built with another value of a setting, so some of their counts are wrong. The
 * admin must build them again with the command.
 */
final class OtherSettingException extends \RuntimeException
{
    public const string COMMAND = 'app:driving-data:rebuild-totals';

    /**
     * The command for totals whose stop rows have no notice. A build is not enough, because the
     * notice comes from the copies of the rows.
     */
    public const string READ_COPIES_COMMAND = 'app:driving-data:read-copies';

    /**
     * The counts on time of the punctuality.
     */
    public const string TOLERANCE = 'APP_PUNCTUALITY_TOLERANCE_MINUTES';

    /**
     * The counts of the cancellations in time and too late.
     */
    public const string NOTICE = 'APP_CANCELLATION_NOTICE_MINUTES';

    /**
     * The counts of the driver changes. The rule has two settings, so the error has no minutes.
     */
    public const string FIXED_DRIVER = 'APP_FIXED_DRIVER_MIN_TRIPS and APP_FIXED_DRIVER_MIN_PERCENT';

    /**
     * @param self::TOLERANCE|self::NOTICE|self::FIXED_DRIVER $setting the setting with another value
     * @param int                                             $minutes the current value of the setting, or 0 for the rule of the fixed driver
     * @param self::COMMAND|self::READ_COPIES_COMMAND         $command the command that the admin must run
     */
    public function __construct(
        public readonly string $setting,
        public readonly int $minutes,
        public readonly string $command = self::COMMAND,
    ) {
        parent::__construct(self::FIXED_DRIVER === $setting
            ? \sprintf('Some totals were built with other values of %s. Run "%s".', $setting, $command)
            : \sprintf('Some totals were built with another value of %s than %d minutes. Run "%s".', $setting, $minutes, $command));
    }

    /**
     * The driver changes were built with another rule of the fixed driver.
     */
    public static function fixedDriverRuleChanged(): self
    {
        return new self(self::FIXED_DRIVER, 0);
    }

    /**
     * The totals were built before the stop rows had a notice. The admin must read the copies
     * again.
     *
     * @param int $minutes the current value of APP_CANCELLATION_NOTICE_MINUTES
     */
    public static function noticeNotCalculated(int $minutes): self
    {
        return new self(self::NOTICE, $minutes, self::READ_COPIES_COMMAND);
    }

    /**
     * Tells if the admin must read the copies again, and not only build the totals.
     */
    public function needsReadOfCopies(): bool
    {
        return self::READ_COPIES_COMMAND === $this->command;
    }
}
