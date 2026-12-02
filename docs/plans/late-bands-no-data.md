# Mark a month with no data in the chart of the late bands

**Issue:** not created

See the [rules for plans](README.md#rules).

## Issue text

```markdown
# Mark a month with no data in the chart of the late bands

## Background

The column chart "Forsinkelser fordelt på intervaller" on the punctuality page shows no column
for a month with no measured runs. It also shows no column for a month with measured runs and no
late runs. The user cannot see the difference between "no data" and "no late runs".

## Tasks

- Mark a month with no measured runs in the column chart, for example with the text "Ingen data".
- Keep a month with measured runs and no late runs empty.

## Acceptance criteria

- The two cases look different in the chart.
- A screen reader tells the difference in the data table of the chart.
```

## Implementation

- `PunctualityPageDto::lateBandShares()` already gives null for a month with no measured runs, and
  0 for a month with no late runs.
- `ColumnChartGeometry::build()` reads null as 0 (`?? 0.0`), and skips each value of 0 or less.
  Give the geometry the months with no value, so that the template can mark them.
- The template is `templates/components/ColumnChart.html.twig`. The activity page also uses the
  component, with counts. Its months always have a value, so the change must not mark them.

## Open points

None.
