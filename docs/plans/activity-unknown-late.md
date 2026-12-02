# Show the unknown late cancellations as unknown, and count the trips per run with a citizen

**Issue:** [#201](https://github.com/itk-dev/koerselsoverblik/issues/201)

See the [rules for plans](README.md#rules).

## Implementation

- `DayTotalsDto` has the rule for unknown notices (`hasNoNotices()`, private). `ActivityPageDto::noShows()`
  and the supplier row need the same rule. Make it public, or add a method that gives the late
  count or null.
- `ActivitySupplierRowDto::completedPerRun()` divides by `notCancelledRuns`. Use `runs`.
- The template is `templates/activity/index.html.twig`.

## Open points

None.
