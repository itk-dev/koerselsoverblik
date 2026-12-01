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
     * @param self::TOLERANCE|self::NOTICE            $setting the setting with another value
     * @param int                                     $minutes the current value of the setting
     * @param self::COMMAND|self::READ_COPIES_COMMAND $command the command that the admin must run
     */
    public function __construct(
        public readonly string $setting,
        public readonly int $minutes,
        public readonly string $command = self::COMMAND,
    ) {
        parent::__construct(\sprintf(
            'Some totals were built with another value of %s than %d minutes. Run "%s".',
            $setting,
            $minutes,
            $command,
        ));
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
