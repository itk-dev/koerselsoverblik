# Show where and when the cancellations come

**Issue:** [#214](https://github.com/itk-dev/koerselsoverblik/issues/214)

See the [rules for plans](README.md#rules).

## Implementation

- The derived table follows `LocationDayTotals`: a builder that counts the stop rows of a range
  with one grouped query, and a repository that sums the rows with `CountedRouteFilter`. Rebuild
  it in `app:driving-data:rebuild-totals`.
- One row for each route, date, location (null for a home stop), stop type, time band and notice
  band. The blocks then read:
  - "Institution" and "Retning": the rows with a location.
  - "Tidspunkt for afhentning" and "Varsel": the pickup rows.
- The time band and the notice band come from `planned_time` and `cancellation_notice_seconds`.
  The notice limit of the build is stored on each row, as on `CancellationDayTotals`, so that a
  sum over rows with another limit fails with `OtherSettingException`.
- The prototype shows the counts as ranked bars. The application has no ranked-bar component.
  Use tables with the count and the share, as the panel "Hvem aflyser, og hvorfor?".

## Open points

None. "Cancellation places" and "Cancellation notice" in
[Open decisions](../architecture.md#open-decisions) have the answers.
