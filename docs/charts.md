# Charts and figures

This document explains the charts, tiles and tables in the user interface. For each figure, it tells
what the figure counts and which data it leaves out.

Each section has these items:

- **Shows:** what the figure shows, with its Danish label.
- **Source:** the class and the method that give the values.
- **Counts:** the rows that the figure counts, and the calculation.
- **Leaves out:** each filter that removes data from the figure. "Nothing" means no filter.
- **No value:** when the figure shows "–", a gap or "Ingen data i perioden."
- **Tone:** the limits of the colours, if the figure has tones.

The document does not have all figures yet. It has the figures of the delay bands on the punctuality
page.

## Contents

- [Punctuality page](#punctuality-page)
  - [Terms](#terms)
  - [Drop-offs per run](#drop-offs-per-run)
  - [Drop-offs per citizen](#drop-offs-per-citizen)
  - [Delays in bands](#delays-in-bands)
  - [Punctuality for each supplier](#punctuality-for-each-supplier)

## Punctuality page

The page is `/punctuality` (`PunctualityController`). `PunctualityPageBuilder::build()` makes the
figures of the page. The user selects a period and possibly one supplier in the filter bar.

### Terms

- **Delay:** the actual time minus the planned time of a stop, in seconds. The import calculates it.
  A stop that is early has a negative delay.
- **Measured drop-off:** a drop-off with the status "completed" and an actual time. A cancelled stop,
  a stop with no registration and a completed stop with no actual time are not measured.
- **Last drop-off:** the drop-off of a route run (vognløb) with the latest planned time that is not
  cancelled. `RouteRunCalculator` finds it. The run is measured at the last drop-off if that drop-off is
  measured.
- **Delay bands:** four bands of the delay. A delay on the edge of two bands is in the lower band.

  | Band | Danish label | Delay |
  | --- | --- | --- |
  | On time | Til tiden (inden for 5 min.) | At most `APP_PUNCTUALITY_TOLERANCE_MINUTES` (5) |
  | Up to 10 | 5–10 min. forsinket | More than the tolerance, and at most 10 minutes |
  | Up to 30 | 10–30 min. forsinket | More than 10 minutes, and at most 30 minutes |
  | Over 30 | Over 30 min. forsinket | More than 30 minutes |

  The limits of 10 and 30 minutes are constants in `RouteDayTotalsBuilder`. A delay of exactly
  10 minutes is in the band "5–10".
- **Totals:** `RouteDayTotalsBuilder::rebuild()` counts the bands of each route and day when a file is
  imported. The pages add the stored totals. After a change of the bands or of the tolerance, run
  `app:driving-data:rebuild-totals`.

### Drop-offs per run

- **Shows:** the panel "Afsætning pr. vognløb", with the bar "Sidste afsætning pr. vognløb i perioden".
  The bar and the legend show the count and the share of each delay band. The total is "N vognløb".
- **Source:** `PunctualityCalculator::calculate()`, the field `bands` of `PunctualityFiguresDto`. The
  counters are `lastDropOnTime`, `lastDropUpTo10`, `lastDropUpTo30` and `lastDropOver30` from
  `RouteRunRepository::countDayTotals()`.
- **Counts:** the route runs with a measured last drop-off, one for each run. Each run is in the band
  of the delay of its last drop-off. The share is the count ÷ the measured runs × 100. Delays at
  earlier drop-offs of the run do not count.
- **Leaves out:**
  - The runs with no measured last drop-off: the last drop-off is pending or has no actual time.
  - The runs of the routes of an ignored sub-agreement (`CountedRouteFilter`).
  - With a supplier in the filter, the runs of the other suppliers.
- **No value:** with no measured runs, the bar is empty, and the legend shows 0 and 0,0 %.
- **Tone:** no tone. Each band has a fixed colour: green, yellow, coral and red.

### Drop-offs per citizen

- **Shows:** the panel "Afsætning pr. borger", with the bar "Afsætninger pr. borger i perioden". The
  bar and the legend show the count and the share of each delay band. The total is "N afsætninger".
  The "?" of the panel tells what it counts.
- **Source:** `PunctualityCalculator::calculate()`, the field `citizenBands` of
  `PunctualityFiguresDto`. The counters are `dropOffOnTime`, `dropOffUpTo10`, `dropOffUpTo30` and
  `dropOffOver30` from `StopRowRepository::countDayTotals()`.
- **Counts:** all measured drop-offs, one for each citizen and stop. Two citizens in the same car
  count as two drop-offs. The share is the count ÷ the measured drop-offs × 100. The green share is
  the same as the tile "Afsætning pr. borger".
- **Leaves out:**
  - The cancelled drop-offs, the drop-offs with no registration and the completed drop-offs with no
    actual time.
  - The pickups.
  - The stops of the routes of an ignored sub-agreement (`CountedRouteFilter`).
  - With a supplier in the filter, the stops of the other suppliers.
- **No value:** with no measured drop-offs, the bar is empty, and the legend shows 0 and 0,0 %.
- **Tone:** no tone. Each band has the colour of the same band in "Afsætning pr. vognløb".

### Delays in bands

- **Shows:** the column chart "Forsinkelser fordelt på intervaller". Each month has three columns:
  "5–10 min", "10–30 min" and "Over 30 min". The title of a column and the hidden data table give the
  share and the count.
- **Source:** `PunctualityPageDto::lateBandShares()` and `PunctualityPageDto::lateBandCounts()`, from
  `PunctualityCalculator::totalsByMonth()`.
- **Counts:** the route runs with a measured last drop-off in each late band, for each month. The
  share is the count ÷ the measured runs of the month × 100. The runs on time have no column.
- **Leaves out:**
  - The runs with no measured last drop-off.
  - The runs of the routes of an ignored sub-agreement (`CountedRouteFilter`).
  - With a supplier in the filter, the runs of the other suppliers.
- **No value:** a month with no measured runs has no columns, but a light dashed mark with the
  title "Ingen data". The legend then shows the mark. The data table shows "–". A month with
  measured runs and no late runs has no columns and no mark, and the data table shows "0 %".
- **Tone:** no tone. Each band has the colour of the same band in "Afsætning pr. vognløb".

### Punctuality for each supplier

- **Shows:** the table "Rettidighed pr. leverandør". This section is about the last three columns:
  "5–10 min. forsinket", "10–30 min. forsinket" and "Over 30 min. forsinket".
- **Source:** `PunctualityCalculator::calculate()`, the field `bands` of the figures of each supplier.
- **Counts:** the route runs of the supplier in each late band, as in "Afsætning pr. vognløb". The column
  "Vognløb" is the measured runs. Thus "Vognløb" is the runs on time plus the three band columns.
- **Leaves out:**
  - The runs with no measured last drop-off.
  - The runs of the routes of an ignored sub-agreement (`CountedRouteFilter`).
  - The supplier filter does not apply. The table always shows all suppliers. The routes of a
    sub-agreement with no supplier are in the row "Ukendt".
- **No value:** with no suppliers in the period, the panel shows "Ingen data i perioden."
- **Tone:** the column "Over 30 min. forsinket" is red if the count is more than 0, and green if it
  is 0. The band columns "5–10" and "10–30" have no tone.
