# Measure the arrival of the citizens at the institutions within 5 and 10 minutes

**Issue:** [#224](https://github.com/itk-dev/koerselsoverblik/issues/224)

See the [rules for plans](README.md#rules).

## Implementation

This issue adds the fixed band edges and a limit and a target for each measure. #225 then
changes the stops of the run measures, and uses the same limits and targets.

1. `src/Import/RouteDayTotalsBuilder.php`: fix the band edges at 300, 600 and 1800 seconds.
   Remove the tolerance from the totals rows, and `OtherSettingException::TOLERANCE`.
2. `src/Repository/StopRowRepository.php`, `countDayTotals()`: count the drop-offs with
   `locationName IS NOT NULL` that are measured (completed, with an actual time), in four
   bands: `arrivalUpTo5`, `arrivalUpTo10`, `arrivalUpTo30` and `arrivalOver30`, and
   `arrivalMeasured`. Remove the pickup and drop-off counters of the citizens.
3. `src/Repository/RouteRunRepository.php`, `countDayTotals()`: the first pickup and the
   last drop-off on time within 10 minutes. The bands of the last drop-offs use the fixed
   edges.
4. `src/Entity/RouteDayTotals.php` and `DayTotalsDto::FIELDS`: the new counters, with a
   migration. Remove the old counters and `toleranceMinutes`.
5. `src/Repository/StopRowRepository.php`, `countLocationDayTotals()`: only the drop-offs,
   on time within 10 minutes. Remove `toleranceMinutes` from `LocationDayTotals`.
6. The measures:
   - `DayTotalsDto::punctuality()` and `PunctualityPageDto::measures()`: four measures,
     each with a limit and a target.
   - `headline()` is "Ankomst inden for 10 minutter".
   - The bands of the arrivals replace `citizenBands`.
7. `src/Report/PunctualityTone.php` and `src/Twig/PunctualityExtension.php`: the tone, the
   percent and the gap take the target of the measure. The constructor checks that the
   warning limit is not above the lowest target. `punctuality_limits()` gives the limits
   and the targets of the measures for the dialog "Om tallene".
8. `.env` and `config/services.yaml`: `APP_PUNCTUALITY_TARGET_5_MINUTES=80` and
   `APP_PUNCTUALITY_TARGET_10_MINUTES=90` (the names can change). Remove
   `APP_PUNCTUALITY_TOLERANCE_MINUTES` and `APP_PUNCTUALITY_TARGET`. Give the lines to the
   user, because the user edits `.env`. Update `.env.test`.
9. `ConclusionCalculator` and `SupplierTableCalculator`: use the headline.
10. Templates:
    - `templates/overview/index.html.twig`: the headline tile with the bar of the four
      bands.
    - `templates/punctuality/_goal.html.twig` and `_trend.html.twig`: a target for each
      measure.
    - `templates/punctuality/index.html.twig`: the bar of the arrivals, the band labels and
      the run figures with 10 minutes.
    - `templates/base.html.twig`: the dialog "Om tallene".
11. `translations/messages+intl-icu.da.yaml`: the labels of the measures and the bands, the
    help texts and the dialog.
12. Docs: `docs/charts.md` (the terms, the bands, the tones, the overview and the
    punctuality page), `docs/architecture.md` (the punctuality rules and the settings) and
    `README.md` (the settings).
13. Fixtures: `DevDatasetGenerator` gets delays in all four bands. The `base` scenario gets a
    drop-off at a location 5–10 minutes late, and a drop-off at a home. Update `expected`.
14. Tests: `PunctualityCalculatorTest` (the edges, the drop-offs at a home), `RunStopDtoTest`,
    `PunctualityToneTest`, `PunctualityExtensionTest`, `PunctualityPageDtoTest`,
    `ConclusionCalculatorTest`, `LocationDayTotalsBuilderTest`,
    `DrivingDataRebuildTotalsCommandTest`, and the functional tests of the overview, the
    punctuality page, the base layout and the help texts.
15. Run `app:driving-data:rebuild-totals`. The application is not live, so no backfill is
    necessary.

## Verification

- Run `task test`, `task test:fixtures`, the static analysis and the coding standards.
- Open the overview and the punctuality page with the development dataset. Make sure that
  the bands add up to the measured arrivals, and that each measure has its own target and
  tone.

## Open points

- None.
