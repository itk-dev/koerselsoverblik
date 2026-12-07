# Show the driver changes on the punctuality page

**Issue:** [#216](https://github.com/itk-dev/koerselsoverblik/issues/216)

See the [rules for plans](README.md#rules).

## Implementation

### Driver fields

- Add the optional fields `driver_id` (column `chauffør`) and `driver_type` (column
  `chaufførtype`) to `FieldName`, `StopRowDto` and `StopRow`. The builder then reads typed
  fields, as ADR 006 tells for the calculations, and not the JSON of the copy.
- In the `default` mapping, move the two columns from `keep_columns` to `fields`. The copy still
  holds them, because the copy holds the field columns.
- A hidden column can now also be a field column (`MappingConfiguration`). `chauffør` stays in
  `hidden_columns`, so the detail pages of a row show `(skjult)`. The detail page of a stop row
  does not show the two fields.
- `app:driving-data:read-copies` fills the fields of the stored rows. The application is not live,
  so no migration of data is necessary.
- `ScenarioLoader` reads `driver` and `driver_type` on a route or on a stop. A value on a stop
  replaces the value on the route. `DevDatasetGenerator` gives the crew as fields.

### Rule and derived table

- `FixedDriverCalculator` holds the rule, with no database, so that a unit test covers it. In: the
  counted trips of one month (route, date, person, direction, driver). Out: the counts for each
  route and date.
- `StopRowRepository::findTripsForDriverChanges()` gives the counted trips of a range: the
  pickups that are not cancelled, with a person id, a driver id and the driver type `Person`. The
  direction is "home" when the pickup has a location.
- `DriverChangeDayTotals`: one row for each route and date, with `regular_trips`,
  `fixed_driver_trips`, `driver_changes`, and the two settings of the build. The table has all
  routes and no person id or driver id.
- `DriverChangeDayTotalsBuilder::rebuild()` builds the full months of a range, as
  `MonthCitizensBuilder`. It stops with a `\LogicException` if the minimum of trips is less than 1,
  or the percent is not 60, 70, 80 or 90.
- The importer, the clearer, the read of the copies and `app:driving-data:rebuild-totals` call the
  builder.
- The repository sums the counts with `CountedRouteFilter`, for a range, for each month and for
  each supplier. A row with other settings gives `OtherSettingException`.

### Page

- `DriverChangeCalculator` gives a `DriverChangesDto` to `PunctualityController`: the two shares
  of the selected period, the changes against the comparison period, the shares of the 12 months,
  and the share of each supplier. The overview does not need it, so `PunctualityPageBuilder` does
  not change.
- The tile row of the punctuality page gets the tile "Kørt af anden chauffør". The supplier table
  gets the column "Anden chauffør".
- Change from the issue: the issue has a second tile "Fast chauffør". The share is near 100 % in
  most months, so the note of "Kørt af anden chauffør" gives it, with no change and no sparkline.
- Settings: `APP_FIXED_DRIVER_MIN_TRIPS` (8) and `APP_FIXED_DRIVER_MIN_PERCENT` (60).

### Tests

- Unit: `FixedDriverCalculator` with the cases of the issue, the settings check, `ScenarioLoader`.
- Integration: the builder with a scenario of one month, an import of one week in the month, the
  repository with the supplier filter and an ignored sub-agreement.
- Functional: the tile, its note, the help text and the supplier column on the punctuality page.
- Run `task test:fixtures`, because the generator changes.

## Open points

- The rule is temporary. "Driver changes" in
  [Open decisions](../architecture.md#open-decisions) has the questions for the transport office.
