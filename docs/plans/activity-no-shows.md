# Show the no-shows on the activity page

**Issue:** [#197](https://github.com/itk-dev/koerselsoverblik/issues/197)

See the [rules for plans](README.md#rules).

## Issue text

```markdown
# Show the no-shows on the activity page

## Background

The prototype of the activity page has the tile "Ture uden fremmøde": the trips where the car came,
but the citizen was not there. The tile was blocked by the open decision "No-shows" in
`docs/architecture.md`.

The decision for now:

- **A no-show is a cancelled trip with the category `NoShow`.** All the channels give this
  category. The type `Passenger did not show up` is not a part of the rule. Thus a row with the
  category `Afbud ved dør` is not a no-show.
- **A no-show is a part of "For sent aflyst".** The tile counts only the no-shows with a late
  notice, as in "For sent aflyst". Thus the tile is always a part of the late cancellations, and
  the shares and the charts of the page do not change.

The cause totals (`CancellationDayTotals`) keep the category and the late cancellations of each
route, day, channel and category. Thus the tile needs no new column, no migration and no build of
the totals.

## Tasks

- Add a sum of the late cancellations with the category `NoShow` to
  `CancellationDayTotalsRepository`: one sum for a range, and one sum for each month of a range.
  - Use the filter of the counted routes and the supplier, as `sumOfEachCause()` does.
  - Throw `OtherSettingException` when a row has another notice limit, as `sumOfEachCause()`
    does.
  - Keep the category `NoShow` in one constant.
- Let `ActivityPageBuilder` give the no-shows of the period, of the comparison period and of the
  12 months.
- Add the tile "Ture uden fremmøde" after the tile "For sent aflyst":
  - the value is the number of no-shows
  - the change is the difference in trips from the comparison period. Fewer no-shows are better
    (`trend_tone(change, false)`)
  - the sparkline has the class `series-coral`
  - the note is "Bilen kom, borgeren var der ikke"
  - the help tells the rule: the category `NoShow`, and a part of "For sent aflyst" with
    `{minutes}` minutes notice or less
  - a period with no trips shows "–" and no note, as the other count tiles
- Add rows with the category `NoShow` to the test data, with a late notice and with an early
  notice.
- Update the open decision "No-shows" and the section "Activity" in `docs/architecture.md`. The
  question about the category `Afbud ved dør` stays open.
- Update `CHANGELOG.md` and the plan list.

**Out of scope:**

- The no-shows for each supplier on the punctuality page. That table can use the same sum in a
  later issue.
- A tone (ok, warn, danger) on the tile. No target exists.

## Acceptance criteria

- The activity page shows the tile "Ture uden fremmøde" with the value, the change, the sparkline,
  the note and the help.
- The tile counts only the trips with the category `NoShow` and a late notice. For example, a
  `NoShow` 2 days before the planned time is not counted, but a `NoShow` 10 minutes after the
  planned time is counted.
- The number of no-shows is never more than the number of late cancellations of the same period.
- The supplier filter applies to the tile.
- A cause row with another notice limit gives the page that asks for a build, as before.
- 100 % line coverage.
```
