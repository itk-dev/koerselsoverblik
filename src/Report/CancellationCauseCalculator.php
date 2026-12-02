<?php

declare(strict_types=1);

namespace App\Report;

use App\Repository\CancellationDayTotalsRepository;

/**
 * Calculates the panel "Hvem aflyser, og hvorfor?" of the activity page: the cancelled trips of
 * each channel and of each category, with the share of all cancelled trips. The page shows the
 * values of the extract, and puts no channels into groups. See "Cancellation cause" in
 * docs/architecture.md.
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
     */
    public function calculate(DateRangeDto $range, ?int $supplierId): CancellationCausesDto
    {
        // The import gives null for an empty cell, so no value is ''. The key '' is null.
        $byChannel = [];
        $byCategory = [];
        foreach ($this->totals->sumOfEachCause($range, $supplierId) as $count) {
            $byChannel[$count->channel ?? ''] = ($byChannel[$count->channel ?? ''] ?? 0) + $count->cancelledTrips;
            $byCategory[$count->category ?? ''] = ($byCategory[$count->category ?? ''] ?? 0) + $count->cancelledTrips;
        }
        $total = array_sum($byChannel);

        return new CancellationCausesDto(
            self::rows($byChannel, $total, static fn (string $value): ?string => CancellationChannel::tryFrom($value)?->labelKey(), self::NO_CHANNEL),
            self::rows($byCategory, $total, static fn (): ?string => null, self::NO_CATEGORY),
        );
    }

    /**
     * The most cancelled trips are first. On the same number, the bytes of the value decide, as in
     * the supplier table, and no value is last. strcmp() and not <=>, because <=> compares two
     * values with only digits as numbers.
     *
     * @param array<array-key, int>     $counts   keyed by the value, or '' for no value
     * @param \Closure(string): ?string $labelKey gives the translation key of a value, or null to show the value
     * @param string                    $noValue  the translation key of no value
     *
     * @return list<CancellationCauseRowDto>
     */
    private static function rows(array $counts, int $total, \Closure $labelKey, string $noValue): array
    {
        $rows = [];
        foreach ($counts as $value => $count) {
            // A value with only digits is an integer key, so it is made a string again.
            $value = (string) $value;
            $rows[] = '' === $value
                ? new CancellationCauseRowDto(null, $noValue, $count, $count / $total * 100)
                : new CancellationCauseRowDto($value, $labelKey($value), $count, $count / $total * 100);
        }
        usort($rows, static fn (CancellationCauseRowDto $a, CancellationCauseRowDto $b): int => ([$b->cancelledTrips, null === $a->value] <=> [$a->cancelledTrips, null === $b->value]) ?: strcmp($a->value ?? '', $b->value ?? ''));

        return $rows;
    }
}
