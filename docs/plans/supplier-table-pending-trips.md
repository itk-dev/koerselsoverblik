# Show the trips with no registration in the supplier table

**Issue:** [#219](https://github.com/itk-dev/koerselsoverblik/issues/219)

See the [rules for plans](README.md#rules).

## Implementation

The table "Volumen pr. leverandør" on the activity page shows "Bestilt", "Gennemført" and
"Aflyst". `trips` counts the pickups with all statuses (`StopRowRepository::countDayTotals()`),
and only three statuses exist (`StopStatus`). Thus "Bestilt" is "Gennemført" + "Aflyst" + the
trips with no registration.

`RouteDayTotals` already stores `pendingTrips`. `RouteDayTotalsRepository::sumOfEachRoute()`
sums it, and `ActivityTableCalculator::calculate()` adds it for each supplier. Thus
`row.totals.pendingTrips` is available in the template. No query, entity or migration changes.

1. `templates/activity/index.html.twig`, the panel `activity-suppliers`:
   - Add a header after the "For sent aflyst %" header:
     `<th scope="col" class="num">{{ 'activity.suppliers.pending'|trans }}</th>`.
   - Add the cell after the cell of `cancelledLatePercent`:
     `<td class="num">{{ row.totals.pendingTrips|number_format }}</td>`.
2. `translations/messages+intl-icu.da.yaml`, the section `activity.suppliers`:
   - Add `pending: Uden registrering`. This is the label of `activity.outcome.pending`.
   - Add to `help.body` that "Bestilt" is "Gennemført", "Aflyst" and "Uden registrering"
     together. Keep the other sentences.
   - Add the key to the other locales if they have the section.
3. `docs/charts.md`, "Volume for each supplier": add the column to "Shows". Add to "Counts"
   that the counts of a row add up to "Bestilt".
4. Tests:
   - `tests/Functional/ActivityPageTest.php`: add the new value to each
     `activity-supplier-row` array. The base scenario has 1 trip with no registration, so
     the first array becomes `['Ukendt', '7', '5', '1', '14 %', '1', '14 %', '1', '4', '1,3']`.
   - `tests/Integration/Report/ActivityTableCalculatorTest.php`: add `pendingTrips` to the
     helper `counts()`, so that `testRowsAddUpToTheTiles` also checks it.

## Verification

- Run `task test`, the static analysis and the coding standards.
- Open the activity page with the development dataset. Make sure that the counts of each row
  add up to "Bestilt".
- The change has no effect on the scenarios or the generator, so `task test:fixtures` is not
  necessary.
