# Highlight the selected supplier in the supplier tables, and sort in Danish order

**Issue:** [#200](https://github.com/itk-dev/koerselsoverblik/issues/200)

See the [rules for plans](README.md#rules).

## Implementation

- The sort is in `PunctualityCalculator::suppliers()`, `SupplierTableCalculator::calculate()`,
  `ActivityTableCalculator::supplierRows()` and `CancellationCauseCalculator::rows()`. Put the
  Danish order in one place, for example a `Collator` with the locale `da_DK`, and use it in all
  four.
- The templates are `templates/overview/index.html.twig`, `templates/punctuality/index.html.twig`
  and `templates/activity/index.html.twig`. The selected supplier is `selection.filter.supplier`.
  The rows give the supplier name, so the highlight needs the id or the name of the selected
  supplier.

## Open points

None.
