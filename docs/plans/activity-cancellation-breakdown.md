# Show where and when the cancellations come

**Issue:** not created. The plan has two features: "Show where the cancellations come" and "Show
the notice of the cancellations in bands". Their rows in [Activity page](README.md#activity-page)
show what each feature needs. Each feature gets its own issue.

See the [rules for plans](README.md#rules).

## Issue text: where the cancellations come

```markdown
## Background

The prototype page "Kørselsaktivitet" has the panel "Hvor og hvornår kommer aflysningerne?". It
shows the cancellations by the institution, by the direction, by the time of day and by the
notice. The transport office can then find the places and the times where many trips are
cancelled.

This issue adds the parts with no notice. A later issue adds the notice bands.

## Tasks

- Add the panel "Hvor og hvornår kommer aflysningerne?" to the activity page:
  - the 10 locations with the most cancelled trips, with the share of all cancelled trips
  - the cancelled trips to the institution and from the institution
  - the cancelled trips by the time of day of the planned pickup
- Add a derived table with the cancelled trips for each route, date, location, direction and
  time band. The import builds it, as `LocationDayTotals`. It has no person ids.
- Show a location only as a group of trips, never with a person id.
- Describe the panel and the table in `docs/architecture.md`.

## Acceptance criteria

- A scenario with cancelled trips at different locations, directions and times gives the
  expected counts.
- The supplier filter applies to the panel.
- The routes of an ignored sub-agreement are not counted.
- A location with fewer cancelled trips than the minimum is not shown.
```

## Issue text: the notice of the cancellations in bands

```markdown
## Background

The panel "Hvor og hvornår kommer aflysningerne?" on the activity page shows where the
cancellations come. The prototype also shows the cancellations by the notice, in bands.

This issue needs the notice of each stop row (#185).

## Tasks

- Add the cancelled trips by the notice of the pickup, in bands, to the panel.
- Add the notice band to the derived table of the cancelled trips.
- Describe the bands in `docs/architecture.md`.

## Acceptance criteria

- A scenario with cancelled trips with different notices gives the expected counts in each band.
- A cancellation on an earlier day than the trip gets the notice from the date and the time, not
  only from the time of day.
- The supplier filter applies to the bands.
```

## Implementation

- Copy `LocationDayTotalsBuilder` and `LocationDayTotalsRepository`. Rebuild the new table in
  `app:driving-data:rebuild-totals`.
- The prototype shows the counts as ranked bars. The application has no ranked-bar component.
  Use tables, or add a component.
- The notice bands add one column to the same derived table. The first feature can then keep
  its table, and the second feature adds the column with a migration.

## Open points

- "Where the cancellations come" needs the answers in "Cancellation places" in
  [Open decisions](../architecture.md#open-decisions): the direction, the counted stop, the time
  bands and the minimum of a location.
- "The notice in bands" needs the bands in "Cancellation notice" in
  [Open decisions](../architecture.md#open-decisions).
