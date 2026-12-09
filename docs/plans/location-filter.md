# Filter the pages by location

**Issue:** [#223](https://github.com/itk-dev/koerselsoverblik/issues/223)

See the [rules for plans](README.md#rules).

## Implementation

Start when #222 is merged. This issue uses its multi-select and its list values in the
filter.

A location is the free text `StopRow.locationName`. Most stored totals are for each route
and day, with no location. Thus the filter selects route days: a route day counts if the
route has a stop at a selected location on that day.

1. A derived entity `RouteDayLocation` (route, service date, location name), with a
   migration.
   - Build it from `StopRow` in the import and in `app:driving-data:rebuild-totals`. Use the
     same grouping of the names as the location tables: names that differ only in case are
     one location.
   - Delete it with the other derived rows of a range.
2. `src/Report/PeriodFilter.php`: add a list of locations (`l`), as the list of suppliers.
   Use the name in lower case as the value in the URL.
3. The queries:
   - `CountedRouteFilter` filters route ids. Add an `EXISTS` subquery on
     `route_day_location` with the same route and date, and a location in the list.
   - All derived tables have a route and a date, also `RouteRun` and `StopRow`. Add the
     filter to each repository method that takes the suppliers.
   - The calculators that filter in PHP (`PunctualityCalculator`, `ActivityTableCalculator`)
     and the supplier tables (`sumOfEachRoute()`) must also follow the location filter.
4. The citizens with a location: count them from the stop rows, as for many suppliers.
5. The filter bar: the multi-select "Lokation", with search. The list is the distinct names
   in `route_day_location`, in Danish order.
6. The lede of each page and the help texts: the figures are for the routes of the
   selected locations, and a route can also drive to other locations.
7. `docs/charts.md` ("Common filters") and `docs/architecture.md` (the data model, the
   filters and the rebuild).
8. Tests:
   - The builder of `RouteDayLocation`, and the delete of a range.
   - The filter in the repositories: a route day with and with no stop at the location, and
     the location filter with the supplier filter.
   - The citizens with a location.
   - The functional tests of the three pages: the filter bar and the canonical URL.

## Verification

- Run `task test`, `task test:fixtures`, the static analysis and the coding standards.
- Open the pages with the development dataset and one location. Make sure that the figures
  with no location are the same as before.

## Open points

- The data protection adviser must accept a filter with no minimum before go-live
  ([ADR 004](../adr/004-personal-data-in-driving-data.md)).
