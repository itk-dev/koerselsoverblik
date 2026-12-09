# Show the hours driven with citizens on the activity page

**Issue:** [#221](https://github.com/itk-dev/koerselsoverblik/issues/221)

See the [rules for plans](README.md#rules).

## Implementation

The time of a run uses only actual times. A run with a missing actual time has no time, and
the figures show how many runs have no time. The counters are sums, so the months can be
added, and the tile, the supplier rows and the sub-agreement rows read them from the totals
of each route and day.

1. `src/Import/RouteRunCalculator.php`: calculate `durationSeconds` from
   `firstPickupActual` and `lastDropActual` in PHP, not with `TIMESTAMPDIFF`. Null if a
   time is missing, or if the result is 0 or less.
2. `src/Entity/RouteRun.php`: add the nullable column `duration_seconds`, with a migration.
3. `src/Repository/RouteRunRepository.php`, `countDayTotals()`: add `citizenRunSeconds`
   (the sum of `durationSeconds`) and `citizenRunsTimed` (the runs with a time). Count only
   the runs with `cancelled = false` and `peakPassengers >= 1`, as the counter `runs`.
4. `src/Entity/RouteDayTotals.php` and `DayTotalsDto::FIELDS`: add the two counters, with a
   migration. Then `sum()`, `sumByMonth()` and `sumOfEachRoute()` give them with no other
   change. Add `citizenRunsUntimed()` (`runs` − `citizenRunsTimed`) to `DayTotalsDto`.
5. A Twig filter for the hours, with the format of `minutes()` in the prototype
   (`js/format.js`): "48 min", "3 t 12 min", and from 100 hours "1.240 t". A change shows
   with its sign, in the same format.
6. `src/Report/ActivityPageDto.php`: add the trend of the hours with `countTrend()`.
7. `templates/activity/index.html.twig`:
   - The tile "Kørte timer med borgere" (test `citizen-hours`), with the note
     "Målt på # af # vognløb" and no tone.
   - The column "Timer med borgere" in "Volumen pr. leverandør" (from `row.totals`) and in
     "Ture pr. delaftale". The rows of the sub-agreements need the two counters in
     `SubAgreementTripsDto`, added in `ActivityTableCalculator::calculate()`.
   - If a row has runs with no time, the cell also shows "# uden tid".
8. `translations/messages+intl-icu.da.yaml`: the label, the note, the help text, the column
   headers and "# uden tid" (with `plural`).
9. `docs/charts.md`: add the tile, and the columns of the two tables. `docs/architecture.md`:
   add `duration_seconds` and the two counters to the data model.
10. Tests:
    - `RouteRunCalculator`: a run with two actual times, a missing first or last actual time,
      and a time of 0 or less.
    - `RouteRunRepository::countDayTotals()`: a cancelled run and a run with no citizen do
      not count.
    - The page DTO, the table calculator and the functional test of the page: the tile, the
      note and the two columns.
    - Add actual times to the `base` scenario if it has no run with a time. Then run
      `task test:fixtures`.
11. The runs of the existing dates need the new column. Read the stored copies again
    (`app:driving-data:read-copies`), or load the fixtures again. The application is not
    live, so no backfill is necessary.

## Verification

- Run `task test`, `task test:fixtures`, the static analysis and the coding standards.
- Open the activity page with the development dataset. With all suppliers, the hours of the
  tile must be the sum of the hours of the supplier rows.

## Open points

- The tile row: with "Biler" (#220), the first row has 4 tiles. A fifth tile needs another
  layout, for example a row of 5 on a wide screen, or a third row.
