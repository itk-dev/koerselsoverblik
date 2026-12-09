# Show the number of cars on the activity page

**Issue:** [#220](https://github.com/itk-dev/koerselsoverblik/issues/220)

See the [rules for plans](README.md#rules).

## Implementation

A car is a route: the import keeps the route id as `Route.sourceKey`, and each route has one
sub-agreement. A car drives in a period if its route has a run that is not cancelled in the
period (`notCancelledRuns > 0`). In the user interface, "vognløb" is a run, so the label is
"Biler".

The column can count in `ActivityTableCalculator::calculate()`, because the calculator
already loads the totals of each route. The tile cannot add the months, because one car can
drive in many months. Thus the repository counts the different routes in the query. The
no-shows tile uses the same pattern: one query for the months of the sparkline, and one
query for a period that is not a month (`ActivityPageBuilder::noShowsOf()`). No new table, no
import change and no rebuild are necessary.

### Tile

1. `src/Repository/RouteDayTotalsRepository.php`: add `countCars(DateRangeDto $range, ?int
   $supplierId = null)` and `countCarsByMonth(...)`, keyed by the month as `sumByMonth()`.
   - Select `COUNT(DISTINCT totals.route)` and `COUNT(DISTINCT route.subAgreement)` where
     `totals.notCancelledRuns > 0`.
   - Use the joins and the filters of `sumQuery()`: `CountedRouteFilter` and the supplier.
2. Add `src/Report/CarCountDto.php` with the cars and the sub-agreements.
3. `src/Report/ActivityPageBuilder.php`: load the months, the selected period and the
   comparison period, as `noShowsOf()` does with `monthIndexOf()`.
4. `src/Report/ActivityPageDto.php`: add `cars(): CountTrendDto` with `countTrend()`, and the
   number of sub-agreements of the selected period for the note.
5. `templates/activity/index.html.twig`:
   - Split the one `.tiles` grid into two rows: `.tiles tiles--4` with "Bestilte ture",
     "Gennemført", "Vognløb" and "Biler", and `.tiles` with the three cancellation tiles.
   - Add the `twig:Tile` "Biler" (test `cars`) as the tile "Vognløb", with no tone.
   - Check the small screens. `.tiles--4` becomes 2 × 2 below 1200 px.
6. `translations/messages+intl-icu.da.yaml`: add `activity.cars.label: Biler`,
   `activity.cars.note` ("i {count, plural, one {# delaftale} other {# delaftaler}}"), and
   `activity.cars.help.title` and `activity.cars.help.body`.

### Column

1. `src/Report/SubAgreementTripsDto.php`: add `int $cars`.
2. `src/Report/ActivityTableCalculator.php`: for each route, add 1 to the cars of its
   sub-agreement if the summed `notCancelledRuns` of the route is more than 0.
3. `templates/activity/index.html.twig`, the panel `sub-agreements`: add the header and the
   cell (`row.cars|number_format`) after "Andel". Add `activity.sub_agreements.cars: Biler`,
   and add one sentence to `activity.sub_agreements.help.body`.

### Docs and tests

1. `docs/charts.md`: add the tile to "Count tiles", and the column to "Trips for each
   sub-agreement".
2. Tests:
   - A new integration test of `countCars()` and `countCarsByMonth()`: a route with runs on
     many days counts once, a route with only cancelled runs does not count, the supplier
     filter applies, and an ignored sub-agreement does not count.
   - `tests/Unit/Report/ActivityPageDtoTest.php` and
     `tests/Integration/Report/ActivityPageBuilderTest.php`: the trend, and a period that
     is not a month.
   - `tests/Integration/Report/ActivityTableCalculatorTest.php`: the column.
   - `tests/Functional/ActivityPageTest.php`: the tile and the `sub-agreement-row` arrays.

## Verification

- Run `task test`, the static analysis and the coding standards.
- Open the activity page with the development dataset. With all suppliers, the tile must
  show the sum of the column "Biler".

## Open points

- The physical vehicles are not in this issue. They need "Number of vehicles" in
  [Open decisions](../architecture.md#open-decisions).
