# Highlight the selected supplier in the supplier tables, and sort in Danish order

**Issue:** not created

See the [rules for plans](README.md#rules).

## Issue text

```markdown
# Highlight the selected supplier in the supplier tables, and sort in Danish order

## Background

The overview, the punctuality page and the activity page each have a supplier table. The tables
always show all suppliers, also when the user selects one supplier in the filter bar. The other
figures of the page then show only that supplier, and the table does not tell this.

The tables sort the names by the bytes. Thus a name that starts with "Aa" or "Å" is first, not
last as in a Danish list. The cause tables of the activity page use the same order for two values
with the same count.

## Tasks

- Keep all rows in the three supplier tables, so that the user can compare the suppliers.
- Highlight the row of the selected supplier.
- Sort the suppliers in the Danish order, with "Ukendt" last.
- Use the Danish order for the ties in the cause tables of the activity page.

## Acceptance criteria

- With a supplier in the filter bar, the three tables show all suppliers and highlight the
  selected supplier.
- A name that starts with "Aa" or "Å" sorts after a name that starts with "Z".
- "Ukendt" is the last row.
```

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
