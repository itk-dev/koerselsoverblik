<?php

declare(strict_types=1);

namespace App\Report;

use App\Import\Mapping\StopType;
use App\Repository\CancellationBreakdownDayTotalsRepository;
use App\Repository\OtherSettingException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Calculates the panel "Hvor og hvornår kommer aflysningerne?" of the activity page from one sum
 * of the cancelled stops of each location, stop type and band. See "Cancellation places" in the
 * open decisions of docs/architecture.md.
 *
 * - The locations and the direction count the cancelled stops at a location. A stop at a home has
 *   no location.
 * - The time bands and the notice bands count the cancelled pickups, also at a home, as the tile
 *   "Aflyste ture". Thus the bands of each block add up to the tile.
 */
final readonly class CancellationBreakdownCalculator
{
    private const int LOCATIONS = 10;

    /**
     * @param int $minimum the value of APP_CANCELLATION_LOCATION_MIN
     */
    public function __construct(
        private CancellationBreakdownDayTotalsRepository $totals,
        #[Autowire(param: 'app.cancellation_location_min')]
        private int $minimum,
    ) {
    }

    /**
     * @param ?int $supplierId the id of a supplier, or null for all suppliers
     *
     * @throws OtherSettingException if a row was built with another notice limit
     */
    public function calculate(DateRangeDto $range, ?int $supplierId): CancellationBreakdownDto
    {
        /** @var array<string, int> $locations keyed by the name in lower case */
        $locations = [];
        /** @var array<string, string> $names the first spelling of each name, keyed by the name in lower case */
        $names = [];
        /** @var array<string, int> $directions keyed by the value of the stop type */
        $directions = [StopType::Pickup->value => 0, StopType::DropOff->value => 0];
        $timeBands = array_fill_keys(array_map(static fn (CancellationTimeBand $band): string => $band->value, CancellationTimeBand::cases()), 0);
        $noticeBands = array_fill_keys(array_map(static fn (CancellationNoticeBand $band): string => $band->value, CancellationNoticeBand::cases()), 0);
        foreach ($this->totals->sumOfEachGroup($range, $supplierId) as $count) {
            if (null !== $count->location) {
                // The database groups the names with no case, so each group can give another
                // spelling. A key in lower case keeps them one location. The prefix keeps a name
                // with only digits a string key.
                $key = 'l:'.mb_strtolower($count->location);
                $names[$key] ??= $count->location;
                $locations[$key] = ($locations[$key] ?? 0) + $count->cancelledStops;
                $directions[$count->stopType->value] += $count->cancelledStops;
            }
            if (StopType::Pickup === $count->stopType) {
                $timeBands[$count->timeBand->value] += $count->cancelledStops;
                $noticeBands[$count->noticeBand->value] += $count->cancelledStops;
            }
        }
        $placedStops = array_sum($locations);
        $cancelledTrips = array_sum($timeBands);

        // usort() gives a list, so the keys of the filter do not stay.
        $named = array_filter($locations, fn (int $stops): bool => $stops >= $this->minimum);
        $rows = [];
        foreach ($named as $key => $stops) {
            $rows[] = new CancellationShareRowDto($names[$key], null, $stops, self::share($stops, $placedStops));
        }
        usort($rows, static fn (CancellationShareRowDto $a, CancellationShareRowDto $b): int => ($b->cancelled <=> $a->cancelled) ?: DanishOrder::compare((string) $a->value, (string) $b->value));

        return new CancellationBreakdownDto(
            \array_slice($rows, 0, self::LOCATIONS),
            \count($locations) - \count($named),
            $this->minimum,
            [
                self::band('activity.places.direction.from_institution', $directions[StopType::Pickup->value], $placedStops),
                self::band('activity.places.direction.to_institution', $directions[StopType::DropOff->value], $placedStops),
            ],
            array_map(static fn (string $band, int $trips): CancellationShareRowDto => self::band('activity.places.time.'.$band, $trips, $cancelledTrips), array_keys($timeBands), $timeBands),
            array_map(static fn (string $band, int $trips): CancellationShareRowDto => self::band('activity.places.notice.'.$band, $trips, $cancelledTrips), array_keys($noticeBands), $noticeBands),
            $cancelledTrips,
            $placedStops,
        );
    }

    private static function band(string $labelKey, int $cancelled, int $total): CancellationShareRowDto
    {
        return new CancellationShareRowDto(null, $labelKey, $cancelled, self::share($cancelled, $total));
    }

    /**
     * Gives a count in percent of the total, or null if the total is 0.
     */
    private static function share(int $count, int $total): ?float
    {
        return 0 === $total ? null : $count / $total * 100;
    }
}
