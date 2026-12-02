# Leave a measure with no value out of the conclusion, and give the real solo share a tone

**Issue:** not created

See the [rules for plans](README.md#rules).

## Issue text

```markdown
# Leave a measure with no value out of the conclusion, and give the real solo share a tone

## Background

The conclusion of the overview compares the selected measures with the comparison period. If one
measure has no value, the conclusion says "Ingen sammenligning" for all measures. The other
measures can still have a value.

The conclusion counts a higher share of real solo runs as worse. But the tile "Reelt solo" shows
no tone for its change, so the tile and the conclusion do not agree.

## Tasks

- Leave out a measure with no value in the selected period or in the comparison period.
- Make the conclusion from the other measures, and tell which measure has no value.
- With no measure left, show "Ingen sammenligning", as now.
- Give the change on the tile "Reelt solo" the tone "lower is better", as in the conclusion.

## Acceptance criteria

- With the real solo share and the punctuality selected, and no punctuality in the comparison
  period, the conclusion uses the real solo share and names the punctuality as missing.
- A higher real solo share gives the change on the tile the tone "worse".
```

## Implementation

- `ConclusionCalculator::calculate()` returns `ConclusionTone::NoComparison` at the first measure
  with no value. Collect the missing measures in `ConclusionDto` in place of the return.
- The template of the conclusion is `templates/overview/_conclusion.html.twig`.
- The tile is in `templates/overview/index.html.twig`. Add
  `:changeTone="trend_tone(solo.change, false)"`, as the tiles of the cancellations.

## Open points

None.
