# Leave a measure with no value out of the conclusion, and give the real solo share a tone

**Issue:** [#204](https://github.com/itk-dev/koerselsoverblik/issues/204)

See the [rules for plans](README.md#rules).

## Implementation

- `ConclusionCalculator::calculate()` returns `ConclusionTone::NoComparison` at the first measure
  with no value. Collect the missing measures in `ConclusionDto` in place of the return.
- The template of the conclusion is `templates/overview/_conclusion.html.twig`.
- The tile is in `templates/overview/index.html.twig`. Add
  `:changeTone="trend_tone(solo.change, false)"`, as the tiles of the cancellations.

## Open points

None.
