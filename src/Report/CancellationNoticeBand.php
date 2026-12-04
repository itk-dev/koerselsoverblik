<?php

declare(strict_types=1);

namespace App\Report;

/**
 * The band of the notice of a cancellation, for the panel "Hvor og hvornår kommer
 * aflysningerne?". The order of the cases is the order on the page. See "Cancellation notice" in
 * the open decisions of docs/architecture.md.
 */
enum CancellationNoticeBand: string
{
    case AfterPlannedTime = 'after_planned_time';
    /**
     * From the planned time to the notice limit, as the rule of "For sent aflyst".
     */
    case Late = 'late';
    case UpToThreeHours = 'up_to_3_hours';
    case UpToTwelveHours = 'up_to_12_hours';
    case MoreThanTwelveHours = 'more_than_12_hours';
    /**
     * The cancellation has no time, so it has no notice.
     */
    case Unknown = 'unknown';

    private const int THREE_HOURS = 3 * 3600;

    private const int TWELVE_HOURS = 12 * 3600;

    /**
     * Gives the band of a notice. A notice on the edge of a band is in the lower band. A negative
     * notice is a cancellation after the planned time.
     *
     * @param ?int $seconds     the notice of the cancellation, or null if it has no time
     * @param int  $lateSeconds the highest notice that is too late: APP_CANCELLATION_NOTICE_MINUTES × 60
     */
    public static function fromNotice(?int $seconds, int $lateSeconds): self
    {
        return match (true) {
            null === $seconds => self::Unknown,
            $seconds < 0 => self::AfterPlannedTime,
            $seconds <= $lateSeconds => self::Late,
            $seconds <= self::THREE_HOURS => self::UpToThreeHours,
            $seconds <= self::TWELVE_HOURS => self::UpToTwelveHours,
            default => self::MoreThanTwelveHours,
        };
    }

    /**
     * Tells if the cancellations of the band are too late, as in "For sent aflyst".
     */
    public function isLate(): bool
    {
        return self::AfterPlannedTime === $this || self::Late === $this;
    }
}
