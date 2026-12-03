<?php

declare(strict_types=1);

namespace App\Report;

use App\Repository\CancellationDayTotalsRepository;
use App\Repository\OtherSettingException;

/**
 * Calculates the panel "Hvem aflyser, og hvorfor?" of the activity page: the cancelled trips of
 * each channel and of each category, with the share of all cancelled trips and the trips that
 * were cancelled too late. The page shows the values of the extract, and puts no channels into
 * groups. See "Cancellation cause" in docs/architecture.md.
 */
final readonly class CancellationCauseCalculator
{
    public const string NO_CHANNEL = 'activity.causes.no_channel';

    public const string NO_CATEGORY = 'activity.causes.no_category';

    public function __construct(
        private CancellationDayTotalsRepository $totals,
    ) {
    }

    /**
     * @param ?int $supplierId the id of a supplier, or null for all suppliers
     *
     * @throws OtherSettingException if a row was built with another notice limit
     */
    public function calculate(DateRangeDto $range, ?int $supplierId): CancellationCausesDto
    {
        // The import gives null for an empty cell, so no value is ''. The key '' is null.
        $byChannel = [];
        $byCategory = [];
        $withNotice = 0;
        foreach ($this->totals->sumOfEachCause($range, $supplierId) as $count) {
            self::add($byChannel, $count->channel ?? '', $count);
            self::add($byCategory, $count->category ?? '', $count);
            $withNotice += $count->cancelledInTimeTrips + $count->cancelledLateTrips;
        }
        $total = array_sum(array_column($byChannel, 0));
        // As the tile "For sent aflyst": with no notice, the late cancellations are not known.
        $lateKnown = $withNotice > 0;

        return new CancellationCausesDto(
            self::rows($byChannel, $total, $lateKnown, static fn (string $value): ?string => CancellationChannel::tryFrom($value)?->labelKey(), self::NO_CHANNEL),
            self::rows($byCategory, $total, $lateKnown, static fn (): ?string => null, self::NO_CATEGORY),
        );
    }

    /**
     * @param array<array-key, array{int, int}> $counts the cancelled and the late trips, keyed by the value
     */
    private static function add(array &$counts, string $value, CancellationCauseCountDto $count): void
    {
        [$cancelled, $late] = $counts[$value] ?? [0, 0];
        $counts[$value] = [$cancelled + $count->cancelledTrips, $late + $count->cancelledLateTrips];
    }

    /**
     * The most cancelled trips are first. On the same number, the Danish order of the value
     * decides, as in the supplier table, and no value is last. Two values with only digits are
     * compared as text, not as numbers.
     *
     * @param array<array-key, array{int, int}> $counts   the cancelled and the late trips, keyed by the value, or '' for no value
     * @param \Closure(string): ?string         $labelKey gives the translation key of a value, or null to show the value
     * @param string                            $noValue  the translation key of no value
     *
     * @return list<CancellationCauseRowDto>
     */
    private static function rows(array $counts, int $total, bool $lateKnown, \Closure $labelKey, string $noValue): array
    {
        $rows = [];
        foreach ($counts as $value => [$cancelled, $late]) {
            // A value with only digits is an integer key, so it is made a string again.
            $value = (string) $value;
            $late = $lateKnown ? $late : null;
            $rows[] = '' === $value
                ? new CancellationCauseRowDto(null, $noValue, $cancelled, $cancelled / $total * 100, $late)
                : new CancellationCauseRowDto($value, $labelKey($value), $cancelled, $cancelled / $total * 100, $late);
        }
        usort($rows, static fn (CancellationCauseRowDto $a, CancellationCauseRowDto $b): int => ([$b->cancelledTrips, null === $a->value] <=> [$a->cancelledTrips, null === $b->value]) ?: DanishOrder::compare($a->value ?? '', $b->value ?? ''));

        return $rows;
    }
}
