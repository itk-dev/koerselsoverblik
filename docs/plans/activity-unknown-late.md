# Show the unknown late cancellations as unknown, and count the trips per run with a citizen

**Issue:** not created

See the [rules for plans](README.md#rules).

## Issue text

```markdown
# Show the unknown late cancellations as unknown, and count the trips per run with a citizen

## Background

When no cancellation of the period has a notice, the activity page cannot tell which
cancellations were late. The tile "For sent aflyst" and the column "Heraf for sent" of the cause
tables then show "–". But the tile "Ture uden fremmøde" and the count "For sent aflyst" in the
supplier table show 0. A no-show must be late, so 0 is not correct.

The supplier column "Gennemførte ture pr. vognløb" divides by all runs that are not cancelled.
This includes the runs with no citizen in the car, so these runs make the value lower.

## Tasks

- Show "–" in the tile "Ture uden fremmøde" when the notices of the period are not known. The
  change and the sparkline show no value for such a period or month.
- Show "–" in the supplier column "For sent aflyst" when the notices of the supplier are not
  known, as the share next to it.
- Divide "Gennemførte ture pr. vognløb" by the runs with a citizen in the car, the base of
  "Reelt solo" on the overview. The column "Vognløb" does not change.

## Acceptance criteria

- A period with cancellations and no notices shows "–" in all late figures of the activity page.
- A run with no citizen in the car does not make "Gennemførte ture pr. vognløb" lower.
```

## Implementation

- `DayTotalsDto` has the rule for unknown notices (`hasNoNotices()`, private). `ActivityPageDto::noShows()`
  and the supplier row need the same rule. Make it public, or add a method that gives the late
  count or null.
- `ActivitySupplierRowDto::completedPerRun()` divides by `notCancelledRuns`. Use `runs`.
- The template is `templates/activity/index.html.twig`.

## Open points

None.
