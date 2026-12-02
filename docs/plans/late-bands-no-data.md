# Mark a month with no data in the chart of the late bands

**Issue:** [#202](https://github.com/itk-dev/koerselsoverblik/issues/202)

See the [rules for plans](README.md#rules).

## Implementation

- `PunctualityPageDto::lateBandShares()` already gives null for a month with no measured runs, and
  0 for a month with no late runs.
- `ColumnChartGeometry::build()` reads null as 0 (`?? 0.0`), and skips each value of 0 or less.
  Give the geometry the months with no value, so that the template can mark them.
- The template is `templates/components/ColumnChart.html.twig`. The activity page also uses the
  component, with counts. Its months always have a value, so the change must not mark them.

## Open points

None.
