# Show who cancels and why on the activity page

**Issue:** [#186](https://github.com/itk-dev/koerselsoverblik/issues/186)

See the [rules for plans](README.md#rules).

## Implementation

- Copy `LocationDayTotalsBuilder`, `LocationDayTotals` and `LocationDayTotalsRepository` for the
  new derived table. The table has all routes. The query applies the ignored sub-agreements and
  the supplier filter, as for `LocationDayTotals`.
- Count a cancelled trip at its pickup, with the same condition as `cancelledTrips` in
  `StopRowRepository`. The parts of the panel then add up to the cancelled trips of the tiles.
- Keep an empty channel or category as `NULL` in the table. The template shows the labels.
- #185 also changes the import mapping and the development dataset. Merge the two changes of
  `config/import/driving_data/default.yaml` and `DevDatasetGenerator` with care.

## Open points

- Must the panel have one table that combines the channel and the category? It shows directly
  which channels give no reason, but it is longer. The issue has two tables, as the prototype.
- Must the tables have the column "Heraf for sent", as the prototype? It depends on the rule of
  #185, so a later issue can add it.
- The Danish labels of the channels. Proposal: "Borgerapp", "Chaufførapp",
  "Kørselskontorets portal", "Institutionsportal" and "System".
