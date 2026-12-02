# Explain each figure of the user interface

**Issue:** [#128](https://github.com/itk-dev/koerselsoverblik/issues/128)

See the [rules for plans](README.md#rules).

## Implementation

- Write `docs/charts.md` from the code on `develop` when the work starts, not from this plan. The
  issues in "Needs" change the figures.
- The help popovers use `templates/components/HelpPopover.html.twig`. A panel has the block
  `help`, as "Afsætning pr. borger" and the worst locations.
- The dialog "Om tallene" is in `templates/base.html.twig`, with the key `about.placeholder`.
- The old pull request #129 (branch `feature/issue-128-chart-docs`) has a full draft of the
  punctuality page as it was then. Use its structure, but check each item in the code again.

## Open points

None.
