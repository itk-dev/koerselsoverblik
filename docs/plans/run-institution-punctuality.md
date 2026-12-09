# Measure the runs at the institutions

**Issue:** [#225](https://github.com/itk-dev/koerselsoverblik/issues/225)

See the [rules for plans](README.md#rules).

## Implementation

Start when #224 is merged. That issue adds the fixed band edges, and a limit and a target
for each measure.

A run is measured now at its first pickup and its last drop-off (`RouteRunCalculator`).
This issue measures a run at the institutions only: one visit for each run and location,
with an arrival and a departure.

1. `src/Import/RouteRunCalculator.php`:
   - Group the stops of the run that are not cancelled by the location name. Use the
     grouping of the location tables: names that differ only in case are one location.
   - For each location, the arrival is the drop-off with the earliest planned time, and the
     departure is the pickup with the latest planned time.
   - An arrival or a departure is measured with `RunStopDto::isMeasured()`. A stop with no
     registration is not measured, and the code does not use another stop in its place.
2. The storage: a run can have many visits.
   - Add the counters of the visits to `RouteRun`, for example `arrivalMeasured`, the four
     arrival bands, `departureMeasured` and `departureOnTime`. Or add a derived table of the
     visits.
   - Decide when the work starts. The counters on `RouteRun` need no new table.
3. `src/Repository/RouteRunRepository.php`, `countDayTotals()`: sum the counters of the
   visits. Remove the first pickup and the last drop-off counters.
4. `src/Entity/RouteDayTotals.php` and `DayTotalsDto::FIELDS`: replace the run counters with
   the arrival and the departure counters, with a migration.
5. `PunctualityPageDto::measures()`: "Afgang fra institution" and "Ankomst til institution",
   with the limit 10 minutes and the target of 10 minutes (90 %).
6. `src/Report/PunctualityCalculator.php`: the worst routes rank by the late arrivals.
   `RoutePunctualityDto` uses the arrivals.
7. Templates and translations: the labels of the run figures on the punctuality page (the
   tile "Forsinkede afsætninger", the bar of the runs, the chart of the bands, the supplier
   table and the worst routes), the help texts and the dialog "Om tallene".
8. Docs: `docs/charts.md`, `docs/architecture.md` (the route runs and the punctuality
   rules) and `README.md`.
9. Fixtures: the `base` scenario gets a run with two institutions and stops at the homes,
   and a run with no institution. `DevDatasetGenerator` must give runs with stops at
   institutions. Update `expected`.
10. Tests: `RouteRunCalculatorTest` (the visits, the earliest drop-off, the latest pickup,
    a run with no institution, a pending stop), `RouteRunRepository` (the sums),
    `PunctualityCalculatorTest`, and the functional tests of the punctuality page and the
    overview.
11. Run `app:driving-data:rebuild-totals`. The application is not live, so no backfill is
    necessary.

## Verification

- Run `task test`, `task test:fixtures`, the static analysis and the coding standards.
- Open the punctuality page with the development dataset. Make sure that the run figures
  use only the institutions.

## Open points

- "Run from the block or the flags" in
  [Open decisions](../architecture.md#open-decisions) is still open. It decides which stops
  are in a run.
