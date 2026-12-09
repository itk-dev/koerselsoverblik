# Select many suppliers in the filter bar

**Issue:** [#222](https://github.com/itk-dev/koerselsoverblik/issues/222)

See the [rules for plans](README.md#rules).

## Implementation

The supplier filter keeps one id from the query string to `RouteRepository::countedIds()`.
The queries already filter on a list of route ids (`CountedRouteFilter`), so most of the
change is in the parsing and in `countedIds()`.

1. `src/Report/PeriodFilter.php`: `?int $supplier` becomes a list of supplier ids, with `0`
   for "Ukendt".
   - Read it as `m` is read: a comma list in links, or `s[]` from the form
     (`PeriodFilter::measures()`).
   - `query()` writes the sorted ids as a comma list. All suppliers selected, and no
     supplier selected, give no `s`.
   - `with()`, `withoutSupplier()` and `isCanonical()` change for the list.
   - The controllers read `s` from `$request->query->all()`, not from `MapQueryParameter`
     with `?string`.
2. `src/Report/PeriodSelector.php` and `PeriodSelectionDto`: remove the ids that do not
   exist. `supplierName()` becomes `supplierNames()`.
3. `src/Repository/RouteRepository.php`, `countedIds()`:
   `IDENTITY(subAgreement.supplier) IN (:ids)`, or `subAgreement.supplier IS NULL` for
   "Ukendt". `CountedRouteFilter::apply()` takes the list.
4. All repository methods with `?int $supplierId` take the list: `RouteDayTotalsRepository`,
   `CancellationDayTotalsRepository`, `CancellationBreakdownDayTotalsRepository`,
   `LocationDayTotalsRepository`, `DriverChangeDayTotalsRepository`, `StopRowRepository`
   (citizens) and `MonthCitizensRepository`.
5. `PunctualityCalculator` and `ActivityTableCalculator` filter in PHP with
   `$supplier?->getId() !== $supplierId`. Change it to `in_array()`, with "Ukendt".
6. The citizens: use the stored rows of `MonthCitizens` for all suppliers or one supplier.
   For two or more suppliers, use `StopRowRepository::countCitizensByMonth()`.
7. The multi-select:
   - Install `symfony/ux-autocomplete` and its Tom Select assets with AssetMapper. Enable
     only the plugins for the checkboxes and the remove buttons.
   - `_filter_bar.html.twig`: a native `<select multiple name="s[]">` with all options
     selected when there is no filter. Tom Select improves it.
   - The hidden inputs of `_filter_bar.html.twig` and `overview/_conclusion.html.twig` write
     a list value as many inputs.
   - Check the CSP (`style-src 'self'`, a nonce for the scripts). Style the tags and the
     dropdown with the tokens of the design system in `assets/styles/app.css`.
8. The supplier tables of the three pages highlight each selected supplier
   (`row.supplier in selected`).
9. The help texts, `docs/charts.md` ("Common filters") and `docs/architecture.md` (the
   filters, `CountedRouteFilter`, the citizens and the UI). Add the library to ADR 001 if
   the ADR lists the frontend packages.
10. Tests:
    - `tests/Unit/Report/PeriodFilterTest.php` and
      `tests/Integration/Report/PeriodSelectorTest.php`: the list, "Ukendt", the
      canonical URL, and the ids that do not exist.
    - `tests/Integration/Repository/RouteRepositoryTest.php`: many suppliers and "Ukendt".
    - The citizens of many suppliers.
    - The functional tests of the three pages: the filter bar, the highlights and the
      canonical redirects.

## Verification

- Run `task test`, the static analysis and the coding standards.
- Check the filter bar in the Playwright container (`var/playwright`): the keyboard, the
  form with no JavaScript, and no CSP errors in the console.

## Open points

- None.
