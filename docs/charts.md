# Charts and figures

This document explains each chart, tile and table in the user interface. For each figure, it tells
what the figure counts and which data it leaves out.

**The rule:** each chart, tile and table in the user interface has a section in this document. A
pull request that adds or changes a figure, or changes a filter of its data, updates the section and
the help text of the figure. See "Rules for the code" in [AGENTS.md](../AGENTS.md).

Each section has these items:

- **Shows:** what the figure shows, with its Danish label.
- **Source:** the class and the method that give the values.
- **Counts:** the rows that the figure counts, and the calculation.
- **Leaves out:** each filter that removes data from the figure. "Nothing" means no filter. The
  [common filters](#common-filters) apply to all figures, so a section names them only when a figure
  does not follow them.
- **No value:** when the figure shows "–", a gap or "Ingen data i perioden."
- **Tone:** the limits of the colours, if the figure has tones.

The dialog "Om tallene" tells the common rules to the users. The help popover ("?") of each figure
tells only the rules that the figure does not share with the other figures.

## Contents

- [Common rules](#common-rules)
  - [Terms](#terms)
  - [Common filters](#common-filters)
  - [Tiles, changes and sparklines](#tiles-changes-and-sparklines)
  - [Tones of the punctuality](#tones-of-the-punctuality)
- [Overview](#overview)
  - [Conclusion](#conclusion)
  - [Booked trips tile](#booked-trips-tile)
  - [Citizens tile](#citizens-tile)
  - [Punctuality tile](#punctuality-tile)
  - [Real solo tile](#real-solo-tile)
  - [Suppliers side by side](#suppliers-side-by-side)
- [Punctuality page](#punctuality-page)
  - [Goal panel](#goal-panel)
  - [Late drop-offs tile](#late-drop-offs-tile)
  - [More than 30 minutes tile](#more-than-30-minutes-tile)
  - [Driver changes](#driver-changes)
  - [Driver changes tile](#driver-changes-tile)
  - [Punctuality month by month](#punctuality-month-by-month)
  - [Drop-offs per run](#drop-offs-per-run)
  - [Drop-offs per citizen](#drop-offs-per-citizen)
  - [Delays in bands](#delays-in-bands)
  - [Punctuality for each supplier](#punctuality-for-each-supplier)
  - [Worst locations](#worst-locations)
  - [Worst routes](#worst-routes)
- [Activity page](#activity-page)
  - [Count tiles](#count-tiles)
  - [Cancellation tiles](#cancellation-tiles)
  - [No-shows tile](#no-shows-tile)
  - [Completed and cancelled](#completed-and-cancelled)
  - [Cancellations of all booked trips](#cancellations-of-all-booked-trips)
  - [Who cancels and why](#who-cancels-and-why)
  - [Where and when the cancellations come](#where-and-when-the-cancellations-come)
  - [Trips for each sub-agreement](#trips-for-each-sub-agreement)
  - [Volume for each supplier](#volume-for-each-supplier)

## Common rules

### Terms

- **Rute (route):** the named schedule in the planning system, for example `AB-CD-01` (`Route`).
- **Vognløb (route run):** one run of a route on one date, from the first citizen getting in until
  the car is empty again (`RouteRun`). The extract gives each run a block number.
- **Tur (trip):** one citizen's journey from pickup to drop-off. A trip counts at its pickup, and the
  status of the pickup is the status of the trip. "Bestilte ture" are all booked trips, also the
  cancelled trips and the trips with no registration.
- **Delay:** the actual time minus the planned time of a stop, in seconds. The import calculates it.
  A stop that is early has a negative delay.
- **On time:** a delay of at most `APP_PUNCTUALITY_TOLERANCE_MINUTES` (5) minutes. An early stop is
  on time.
- **Measured stop:** a pickup or a drop-off with the status "completed" and an actual time. A
  cancelled stop, a stop with no registration and a completed stop with no actual time are not
  measured.
- **First pickup and last drop-off:** the pickup of a route run with the earliest planned time, and
  the drop-off with the latest planned time, that are not cancelled. `RouteRunCalculator` finds them.
  The run is measured at the first pickup or the last drop-off if that stop is measured.
- **Delay bands:** four bands of the delay. A delay on the edge of two bands is in the lower band.

  | Band | Danish label | Delay |
  | --- | --- | --- |
  | On time | Til tiden (inden for 5 min.) | At most `APP_PUNCTUALITY_TOLERANCE_MINUTES` (5) |
  | Up to 10 | 5–10 min. forsinket | More than the tolerance, and at most 10 minutes |
  | Up to 30 | 10–30 min. forsinket | More than 10 minutes, and at most 30 minutes |
  | Over 30 | Over 30 min. forsinket | More than 30 minutes |

  The limits of 10 and 30 minutes are constants in `RouteDayTotalsBuilder`.
- **Late cancellation:** a cancelled pickup with a notice of `APP_CANCELLATION_NOTICE_MINUTES` (60)
  minutes or less, or a cancellation after the planned time. A cancellation with no time has no
  notice. It is neither in time nor late.
- **Totals:** the import counts the stop rows and the route runs of each route and day
  (`RouteDayTotals`), of each location and day (`LocationDayTotals`), of each cancellation cause and
  day (`CancellationDayTotals`), the driver changes of each route and day
  (`DriverChangeDayTotals`), and the citizens of each month (`MonthCitizens`). The pages add the
  stored totals. After a change of the tolerance, the notice limit or the rule of the fixed driver,
  run `app:driving-data:rebuild-totals`.

### Common filters

These filters apply to all figures, unless a section tells otherwise:

- **Ignored sub-agreements:** the figures leave out the routes of an ignored sub-agreement. The
  queries apply `CountedRouteFilter`.
- **Supplier:** with a supplier in the filter bar, the figures show only the routes of the
  sub-agreements of that supplier. The supplier tables do not apply this filter: they show all
  suppliers, and highlight the row of the selected supplier.
- **Period:** the figures count the dates of the selected period. A period that has not ended stops
  at today, and the comparison period has the same number of days.
- **Routes with no supplier:** the routes of a sub-agreement with no supplier count, as "Ukendt" in
  the supplier tables.

### Tiles, changes and sparklines

- **Value:** the figure of the selected period. A period with no data shows "–".
- **Change:** the value of the selected period minus the value of the comparison period. A count has
  a change in numbers, and a share has a change in percentage points. With no comparison value, the
  tile shows "ingen sammenligning". A comparison period that starts before the data gives no change of
  a count, because it has fewer days. A share is still compared.
- **Tone of the change:** green when the change is better, and red when it is worse. A change of a
  volume (trips, citizens, runs) has no tone. A change below 0.05 shows "±0".
- **Sparkline:** the value of each of the 12 months up to the selected period, also when the period
  is shorter than a month. The line goes from the lowest to the highest month, so it shows the
  direction, not the size. Equal values give a flat line in the middle. A month with no value breaks
  the line. Fewer than two values give no line (`SparklineGeometry`).

### Tones of the punctuality

A punctuality value is green at or above `APP_PUNCTUALITY_TARGET` (90 %), yellow below the target
and at or above `APP_PUNCTUALITY_WARNING_LIMIT` (70 %), and red below the warning limit
(`PunctualityTone`, `punctuality_tone` in Twig). No value has no tone. The shares of the
cancellations and of the real solo runs have no tone.

## Overview

The page is `/` (`OverviewController`). `OverviewPageBuilder::build()` makes the counts, and
`PunctualityPageBuilder::build()` makes the punctuality. The goal panel and the trend are the same
partials as on the punctuality page: see [Goal panel](#goal-panel) and
[Punctuality month by month](#punctuality-month-by-month).

### Conclusion

- **Shows:** the callout under the heading, for example "Servicen er blevet bedre." and one sentence
  with a clause for each measure. "Tilpas konklusion" selects the measures and the threshold.
- **Source:** `ConclusionCalculator::calculate()`, from the figures of the page.
- **Counts:** each selected measure compares the selected period with the comparison period:
  - "Rettidighed": the drop-off per run. Higher is better.
  - "Reelt solo": the share of the real solo runs. Lower is better.
  - "Aflyste ture": the share of the cancelled trips of all trips. Lower is better.

  The change is rounded to one decimal, as on the tiles. A change smaller than the threshold
  (`ConclusionThreshold`: 0, 0.5, 1, 2 or 5 percentage points, default 1) is "unchanged". Only better
  measures give "bedre", only worse measures give "dårligere", both give "Blandet billede", and none
  give "Stort set uændret".
- **Leaves out:** a measure with no value in one of the two periods. The callout then adds "Ingen
  sammenligning for {measures}." (`ConclusionDto::$missing`).
- **No value:** with no measure left, the callout says "Ingen sammenligning for denne periode."
- **Tone:** the callout is green for "bedre", yellow for "dårligere", and blue for the other
  results (`ConclusionTone::callout()`).

### Booked trips tile

- **Shows:** the tile "Bestilte ture", with the completed, the cancelled and the trips with no
  registration in the note.
- **Source:** `OverviewPageDto::trips()`, from the counter `trips` of `RouteDayTotals`.
- **Counts:** the pickups with any status. Two citizens in the same car are two trips.
- **Leaves out:** nothing.
- **No value:** a period with no trips shows "–", and the tile has no note.
- **Tone:** no tone.

### Citizens tile

- **Shows:** the tile "Unikke borgere".
- **Source:** `OverviewPageDto::citizens()`. A calendar month reads `MonthCitizens`. Another period
  runs `StopRowRepository::countCitizens()`.
- **Counts:** the distinct person ids of the pickups that are not cancelled. A pickup with no
  registration counts. The months of the sparkline cannot be added, because a citizen can be in many
  months.
- **Leaves out:** the cancelled pickups, and the pickups with no person id.
- **No value:** a period with no trips shows "–".
- **Tone:** no tone.

### Punctuality tile

- **Shows:** the tile "Rettidighed" with the drop-off per run, and the target in the note.
- **Source:** `PunctualityPageDto::headline()`.
- **Counts:** as "Afsætning pr. vognløb" in the [goal panel](#goal-panel).
- **Leaves out:** the runs with no measured last drop-off.
- **No value:** with no measured runs, the tile shows "–".
- **Tone:** the [tones of the punctuality](#tones-of-the-punctuality). The change is green when it
  rises.

### Real solo tile

- **Shows:** the tile "Reelt solo", with the number of real solo runs in the note.
- **Source:** `OverviewPageDto::realSolo()`, from the counters `runs` and `soloRuns` of
  `RouteDayTotals`.
- **Counts:** the runs with exactly one citizen in the car at a time ÷ the runs with a citizen in the
  car × 100. The number of citizens comes from the passengers after each stop that is not cancelled
  (the peak of the run). A stop with no registration has the planned number.
- **Leaves out:** the cancelled runs, and the runs with no citizen in the car (a peak of 0 or no
  peak).
- **No value:** a period with no counted runs shows "–", and the tile has no note.
- **Tone:** the value has no tone, because the share has no target. The change is green when it
  falls, as in the conclusion.

### Suppliers side by side

- **Shows:** the table "Leverandørerne side om side", with the columns "Bestilte ture",
  "Rettidighed", "Reelt solo" and "Aflyst" for each supplier.
- **Source:** `SupplierTableCalculator::calculate()`. The punctuality comes from the report of
  `PunctualityCalculator::calculate()`.
- **Counts:** the same rules as the tiles, for the routes of each supplier. "Aflyst" is the cancelled
  trips ÷ all trips × 100.
- **Leaves out:** the supplier filter does not apply. The table shows all suppliers, in the Danish
  order with "Ukendt" last, and highlights the row of the selected supplier.
- **No value:** a period with no data shows "Ingen data i perioden." A supplier with no value in a
  column shows "–".
- **Tone:** "Rettidighed" has the [tones of the punctuality](#tones-of-the-punctuality). The other
  columns have no tone.

## Punctuality page

The page is `/punctuality` (`PunctualityController`). `PunctualityPageBuilder::build()` makes the
figures of the page. `DriverChangeCalculator::calculate()` makes the driver changes, because the
overview does not show them.

### Goal panel

- **Shows:** the service target ("Højst 5 minutter for sent · 90 % rettidighed"), the status "N af 4
  målinger når målet", and four tiles: "Afhentning pr. borger", "Afsætning pr. borger", "Afhentning
  pr. vognløb" and "Afsætning pr. vognløb". The note of a tile gives the target and the distance to
  it. The overview shows the same panel.
- **Source:** `PunctualityPageDto::measures()` and `measuresAtTarget()`, from the counters of
  `RouteDayTotals`.
- **Counts:** each measure is the measured stops on time ÷ the measured stops × 100:

  | Measure | Measured stops |
  | --- | --- |
  | Afhentning pr. borger | All measured pickups |
  | Afsætning pr. borger | All measured drop-offs |
  | Afhentning pr. vognløb | The first pickup of each run, if it is measured |
  | Afsætning pr. vognløb | The last drop-off of each run, if it is measured |

  The status counts the measures at or above the target (`PunctualityTone::reachesTarget()`).
- **Leaves out:** the stops that are not measured. A run whose last drop-off has no registration is
  not measured pr. vognløb, also when its other stops are measured.
- **No value:** a measure with no measured stops shows "–", and does not reach the target.
- **Tone:** the [tones of the punctuality](#tones-of-the-punctuality). The status is green when all
  four measures reach the target.

### Late drop-offs tile

- **Shows:** the tile "Forsinkede afsætninger", with "{share} af {runs} vognløb" in the note.
- **Source:** `PunctualityPageDto::lateRuns()`.
- **Counts:** the runs whose measured last drop-off is more than the tolerance late: the bands
  "5–10", "10–30" and "Over 30". The value is a count. The change, the sparkline and the note are of
  the share of the measured runs, so that months with different volumes can be compared.
- **Leaves out:** the runs with no measured last drop-off.
- **No value:** with no measured runs, the tile shows "–", and the sparkline has a gap.
- **Tone:** the value has no tone. The change is green when the share falls.

### More than 30 minutes tile

- **Shows:** the tile "Over 30 minutter".
- **Source:** `PunctualityPageDto::over30()`.
- **Counts:** the runs in the band "Over 30", as the late drop-offs.
- **Leaves out:** the runs with no measured last drop-off.
- **No value:** with no measured runs, the tile shows "–" and has no tone.
- **Tone:** green at 0, and red at 1 or more, because each run of more than 30 minutes is a serious
  event. The change is green when the share falls.

### Driver changes

The driver changes tile and the column "Anden chauffør" use one rule. The rule is temporary (see
"Driver changes" in the [open decisions](architecture.md#open-decisions)). `FixedDriverCalculator`
holds it, and `DriverChangeDayTotalsBuilder` counts it at import into `DriverChangeDayTotals`.

- **Counted trip:** a pickup that is not cancelled, with a person id, on a route whose driver has the
  type `Person` on that day. A pickup with no registration counts. The driver of a trip is the driver
  of its route on that day.
- **Direction:** a trip with a location at the pickup is "Hjem fra institution". The other trips
  are "Ud til institution".
- **Regular citizen:** a citizen with at least `APP_FIXED_DRIVER_MIN_TRIPS` (8) counted trips in
  one direction in a calendar month.
- **Fixed driver:** the person who drives at least `APP_FIXED_DRIVER_MIN_PERCENT` (60) % of these
  trips. The limit is 60, 70, 80 or 90, so a citizen has at most one fixed driver, and the help
  texts write it as "6 af 10".
- **Driver change:** a counted trip of a citizen with a fixed driver that another person drove.
- **Period:** the rule uses calendar months. A period that is not a month counts its trips against
  the fixed driver of the month of each date. A month that has not ended has fewer trips, so fewer
  citizens are regular. Early in a month, the tile can show "–" or a share of few trips, and the
  value of the month changes until the month ends. This also applies to the last point of the
  sparkline and to the change against the month before (see "Partial month" in the
  [open decisions](architecture.md#open-decisions)).
- **Filters:** the fixed driver comes from the trips on all routes, also of an ignored
  sub-agreement. The [common filters](#common-filters) apply to the counted trips.
- **Settings:** each row stores the two settings. After a change of a setting, the page shows the
  error page until `app:driving-data:rebuild-totals` runs.

### Driver changes tile

- **Shows:** the tile "Kørt af anden chauffør". The note is "af {count} ture for borgere med fast
  chauffør · {share} af de faste brugeres ture har fast chauffør".
- **Source:** `DriverChangesDto::changes()`, from `DriverChangeCalculator::calculate()`. The share
  in the note is `DriverChangeCountDto::fixedDriverPercent()` of the selected period.
- **Counts:** the driver changes ÷ the trips of the citizens with a fixed driver × 100. The share is
  at most 100 minus the limit, because the fixed driver drives at least the limit. The help text
  tells it. The share in the note is the trips of the citizens with a fixed driver ÷ the trips of
  the regular citizens × 100. A low share makes the driver changes look better, because fewer trips
  count. Thus the note shows it, but with no change and no sparkline.
- **Leaves out:** the trips of the citizens who are not regular or have no fixed driver, and the
  trips with a driver profile or with no driver.
- **No value:** with no citizen with a fixed driver, the tile shows "–". The note then shows "0 %"
  if the period has regular citizens. With no regular citizen, the tile has no note.
- **Tone:** the value has no tone, because there is no target. The change is green when the share
  falls.

### Punctuality month by month

- **Shows:** the line chart "Rettidighed måned for måned" (on the overview "Rettidighed mod
  servicemålet"), with one line for each of the four measures and a line at the target. The lines pr.
  vognløb are dashed.
- **Source:** `PunctualityPageDto::measures()`, the history of each measure, from
  `PunctualityCalculator::totalsByMonth()`.
- **Counts:** each measure of each of the 12 months up to the selected period. The axis goes from 0
  to 100 %.
- **Leaves out:** as the [goal panel](#goal-panel).
- **No value:** a month with no measured stops breaks the line. The data table shows "–".
- **Tone:** no tone. Each measure has a fixed colour.

### Drop-offs per run

- **Shows:** the panel "Afsætning pr. vognløb", with the bar "Sidste afsætning pr. vognløb i perioden".
  The bar and the legend show the count and the share of each delay band. The total is "N vognløb".
- **Source:** `PunctualityCalculator::calculate()`, the field `bands` of `PunctualityFiguresDto`. The
  counters are `lastDropOnTime`, `lastDropUpTo10`, `lastDropUpTo30` and `lastDropOver30` from
  `RouteRunRepository::countDayTotals()`.
- **Counts:** the route runs with a measured last drop-off, one for each run. Each run is in the band
  of the delay of its last drop-off. The share is the count ÷ the measured runs × 100. Delays at
  earlier drop-offs of the run do not count. The green share is the same as the tile "Afsætning pr.
  vognløb".
- **Leaves out:** the runs with no measured last drop-off: the last drop-off is pending or has no
  actual time.
- **No value:** with no measured runs, the bar is empty, and the legend shows 0 and 0,0 %.
- **Tone:** no tone. Each band has a fixed colour: green, yellow, coral and red.

### Drop-offs per citizen

- **Shows:** the panel "Afsætning pr. borger", with the bar "Afsætninger pr. borger i perioden". The
  bar and the legend show the count and the share of each delay band. The total is "N afsætninger".
- **Source:** `PunctualityCalculator::calculate()`, the field `citizenBands` of
  `PunctualityFiguresDto`. The counters are `dropOffOnTime`, `dropOffUpTo10`, `dropOffUpTo30` and
  `dropOffOver30` from `StopRowRepository::countDayTotals()`.
- **Counts:** all measured drop-offs, one for each citizen and stop. Two citizens in the same car
  count as two drop-offs. The share is the count ÷ the measured drop-offs × 100. The green share is
  the same as the tile "Afsætning pr. borger".
- **Leaves out:** the drop-offs that are not measured, and the pickups.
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
- **Leaves out:** the runs with no measured last drop-off.
- **No value:** a month with no measured runs has no columns, but a light dashed mark with the
  title "Ingen data". The legend then shows the mark. The data table shows "–". A month with
  measured runs and no late runs has no columns and no mark, and the data table shows "0 %".
- **Tone:** no tone. Each band has the colour of the same band in "Afsætning pr. vognløb".

### Punctuality for each supplier

- **Shows:** the table "Rettidighed pr. leverandør": "Vognløb", the four measures, the columns
  "5–10 min. forsinket", "10–30 min. forsinket" and "Over 30 min. forsinket", and "Anden chauffør".
- **Source:** `PunctualityCalculator::calculate()`, the figures of each supplier. "Anden chauffør"
  comes from `DriverChangesDto::supplierChanges()`.
- **Counts:** the measures of the routes of each supplier, as in the goal panel. The column "Vognløb"
  is the runs with a measured last drop-off, not all runs. The band columns count these runs, as in
  "Afsætning pr. vognløb". Thus "Vognløb" is the runs on time plus the three band columns. "Anden
  chauffør" is the share of the [driver changes tile](#driver-changes-tile) for the trips on the
  routes of the supplier. The fixed driver of a citizen comes from all routes, so a citizen can have
  driver changes on the routes of one supplier and none on the routes of another.
- **Leaves out:** the supplier filter does not apply. The table shows all suppliers, in the Danish
  order with "Ukendt" last, and highlights the row of the selected supplier.
- **No value:** with no suppliers in the period, the panel shows "Ingen data i perioden." A measure
  with no measured stops shows "–". "Anden chauffør" shows "–" when no citizen on the routes of the
  supplier has a fixed driver.
- **Tone:** the four measures have the [tones of the punctuality](#tones-of-the-punctuality). The
  column "Over 30 min. forsinket" is red if the count is more than 0, and green if it is 0. The
  columns "5–10" and "10–30" have no tone.

### Worst locations

- **Shows:** the table "De ti lokationer med lavest rettidighed", with the measured stops, the late
  stops and the punctuality of each location.
- **Source:** `PunctualityCalculator::calculate()`, the field `worstLocations`, from
  `LocationDayTotalsRepository::sumOfEachLocation()`.
- **Counts:** the measured pickups and drop-offs of each location together, with the rule of the
  measures pr. borger. The 10 locations with the lowest punctuality are in the list. On the same
  punctuality, the location with more measured stops is first, and then the name decides.
- **Leaves out:**
  - The stops with no location name.
  - The locations with fewer than `APP_PUNCTUALITY_LOCATION_MIN_STOPS` (10) measured stops in the
    period. The foot tells how many locations are left out.
  - All locations after the first 10.
- **No value:** with no data, the panel shows "Ingen data i perioden." If all locations have too few
  stops, the panel says that no location has the minimum.
- **Tone:** the punctuality has the [tones of the punctuality](#tones-of-the-punctuality).

### Worst routes

- **Shows:** the table "De ti ruter med flest forsinkede sidste afsætninger", with the columns "Rute",
  "Leverandør", "Vognløb kørt", "Forsinkede" and "Rettidighed".
- **Source:** `PunctualityCalculator::calculate()`, the field `worstRoutes`.
- **Counts:** for each route, the runs with a measured last drop-off ("Vognløb kørt") and those of
  them that are late ("Forsinkede"). The routes with the most late runs are first. On the same
  number, the route with the lower punctuality is first, and then the route name decides. Thus a route
  with one late run is not above a route with many late runs.
- **Leaves out:**
  - The runs with no measured last drop-off.
  - The routes with no late run.
  - All routes after the first 10.
- **No value:** with measured runs and no late run, the panel says "Ingen rute havde en forsinket
  sidste afsætning i perioden." With no measured runs, it shows "Ingen data i perioden."
- **Tone:** "Rettidighed" has the [tones of the punctuality](#tones-of-the-punctuality).

## Activity page

The page is `/activity` (`ActivityController`). `ActivityPageBuilder::build()` makes the tiles and
the charts, `ActivityTableCalculator` the tables, and `CancellationCauseCalculator` the panel of the
causes. All counts come from `RouteDayTotals` and `CancellationDayTotals`.

### Count tiles

- **Shows:** the tiles "Bestilte ture", "Gennemførte ture" and "Vognløb".
- **Source:** `ActivityPageDto::trips()`, `completed()` and `runs()`.
- **Counts:**
  - "Bestilte ture": the pickups with any status, as on the overview. The note gives the trips with
    no registration.
  - "Gennemførte ture": the pickups with the status "completed". The note gives the share of the
    booked trips.
  - "Vognløb": the runs that are not cancelled (`notCancelledRuns`), also the runs with no citizen in
    the car. A run is cancelled when all its stops are cancelled.
- **Leaves out:** "Gennemførte ture" leaves out the cancelled trips and the trips with no
  registration. "Vognløb" leaves out the cancelled runs.
- **No value:** a period with no trips shows "–", and the tiles have no note.
- **Tone:** no tone.

### Cancellation tiles

- **Shows:** the tiles "Aflyste ture" and "For sent aflyst", as shares.
- **Source:** `ActivityPageDto::cancelled()` and `cancelledLate()`, from
  `DayTotalsDto::cancelledPercent()` and `cancelledLatePercent()`.
- **Counts:** the cancelled trips ÷ all trips × 100, and the late cancellations ÷ all trips × 100.
  Both shares are of all trips, so that they can be read against each other. The note of "For sent
  aflyst" gives the share of the cancelled trips.
- **Leaves out:** "For sent aflyst" leaves out the cancellations with no notice.
- **No value:** a period with no trips shows "–". If no cancelled trip of the period has a notice,
  "For sent aflyst" shows "–", not 0 %.
- **Tone:** the values have no tone. The change is green when the share falls.

### No-shows tile

- **Shows:** the tile "Ture uden fremmøde", as a count.
- **Source:** `ActivityPageDto::noShows()`, from `CancellationDayTotalsRepository::sumNoShows()` and
  `sumNoShowsByMonth()`.
- **Counts:** the late cancellations with the category `NoShow`. Thus the no-shows are a part of "For
  sent aflyst". The rule is temporary (see "No-shows" in the open decisions of
  [architecture.md](architecture.md#open-decisions)).
- **Leaves out:** a `NoShow` that is cancelled in time or with no notice, and the category "Afbud ved
  dør".
- **No value:** a period with no trips shows "–". If no cancelled trip of the period has a notice, the
  late cancellations are not known, so the tile shows "–", and the month has no value in the
  sparkline (`DayTotalsDto::knownCancelledLateTrips()`).
- **Tone:** the value has no tone. The change is green when it falls.

### Completed and cancelled

- **Shows:** the panel "Gennemført og aflyst": a bar of the selected period, and a column chart of
  the 12 months. The parts are "Gennemført", "Rettidigt aflyst", "For sent aflyst", "Aflyst, varsel
  ukendt" and "Uden registrering".
- **Source:** the totals of `ActivityPageDto`: the selected period and `monthTotals`.
- **Counts:** all booked trips, split by the status and the notice of the pickup. The parts add up to
  the trips. "Aflyst, varsel ukendt" is the cancelled trips with no notice
  (`DayTotalsDto::cancelledUnknownTrips()`). The part shows only when the period or a month has such
  trips (`ActivityPageDto::hasCancelledWithNoNotice()`).
- **Leaves out:** nothing.
- **No value:** a month with no trips has no columns. The columns are counts, so a month always has a
  value, and the chart has no mark of no data.
- **Tone:** no tone. Each part has a fixed colour, the same in the bar and in the columns.

### Cancellations of all booked trips

- **Shows:** the line chart "Aflysninger i forhold til alle bestilte ture", with the lines "Aflyst i
  alt" and "For sent aflyst" for each of the 12 months.
- **Source:** the history of `ActivityPageDto::cancelled()` and `cancelledLate()`.
- **Counts:** the two shares of the tiles, for each month. The distance between the lines is the
  cancellations in time and the cancellations with no notice.
- **Leaves out:** as the [cancellation tiles](#cancellation-tiles).
- **No value:** a month with no trips breaks both lines. A month with no notices breaks the line "For
  sent aflyst".
- **Tone:** no tone.

### Who cancels and why

- **Shows:** the panel "Hvem aflyser, og hvorfor?" with two tables: the cancellations of each channel
  ("Aflyst af") and of each category ("Årsag"), with the count, the share and "Heraf for sent".
- **Source:** `CancellationCauseCalculator::calculate()`, from
  `CancellationDayTotalsRepository::sumOfEachCause()`.
- **Counts:** the cancelled pickups of each value of the extract. The share is of all cancelled
  trips, so each table adds up to the tile "Aflyste ture". A known channel has a Danish label. A
  category shows its value. The most cancelled trips are first. On the same number, the Danish order
  of the value decides, and no value is last ("Ukendt" or "Ingen kategori").
- **Leaves out:** nothing.
- **No value:** a period with no cancelled trips shows "Ingen data i perioden." If no cancelled trip
  of the period has a notice, "Heraf for sent" shows "–".
- **Tone:** no tone.

### Where and when the cancellations come

- **Shows:** the panel "Hvor og hvornår kommer aflysningerne?" with four tables: "Institution",
  "Retning", "Tidspunkt for afhentning" and "Varsel", each with the count and the share.
- **Source:** `CancellationBreakdownCalculator::calculate()`, from
  `CancellationBreakdownDayTotalsRepository::sumOfEachGroup()`.
- **Counts:**
  - "Institution": the cancelled stops at each location. The 10 locations with the most stops are
    in the list. On the same number, the Danish order of the name decides. The share is of all
    cancelled stops at a location.
  - "Retning": the cancelled stops at a location. A pickup is "Hjem fra institution", and a
    drop-off is "Ud til institution". The share is of all cancelled stops at a location.
  - "Tidspunkt for afhentning": the cancelled trips, counted at the pickup, by the planned time:
    "Morgen, 6–9", "Formiddag, 9–12", "Middag, 12–15", "Eftermiddag, 15–18" and "Før 6 og fra
    18". A time on an edge is in the later band (`CancellationTimeBand`).
  - "Varsel": the cancelled trips, counted at the pickup, by the notice: "Efter planlagt tid",
    "Højst 1 time", "1–3 timer", "3–12 timer", "Over 12 timer" and "Ukendt". The edge of the second
    band is `APP_CANCELLATION_NOTICE_MINUTES`, so its label follows the limit: whole hours, or
    minutes ("Højst 90 min.") for a limit of no whole hours. A notice on an edge is in the lower
    band (`CancellationNoticeBand`). The first two bands are "For sent aflyst".

  The bands of "Tidspunkt for afhentning" and of "Varsel" each add up to the tile "Aflyste ture".
- **Leaves out:**
  - "Institution" and "Retning" leave out the stops at a home (no location).
  - "Institution" leaves out a location with fewer than `APP_CANCELLATION_LOCATION_MIN` (5)
    cancelled stops. The foot tells how many locations are left out. Their stops still count in the
    shares. It also leaves out all locations after the first 10.
- **No value:** a period with no cancelled stops shows "Ingen data i perioden." If no location has
  the minimum, "Institution" says so. A block with nothing has no shares ("–").
- **Tone:** no tone.

### Trips for each sub-agreement

- **Shows:** the table "Ture pr. delaftale", with the supplier, the booked trips and the share of each
  sub-agreement.
- **Source:** `ActivityTableCalculator::calculate()`, the field `subAgreements`.
- **Counts:** the booked trips of the routes of each sub-agreement. The share is of the trips of all
  rows. The most trips are first, and then the reference decides.
- **Leaves out:** the sub-agreements with no trips. The supplier filter applies.
- **No value:** a period with no trips shows "Ingen data i perioden."
- **Tone:** no tone.

### Volume for each supplier

- **Shows:** the table "Volumen pr. leverandør", with the columns "Bestilt", "Gennemført", "Aflyst",
  "Aflyst %", "For sent aflyst", "For sent aflyst %", "Vognløb" and "Gennemførte ture pr. vognløb".
- **Source:** `ActivityTableCalculator::calculate()`, the field `suppliers`, and
  `ActivitySupplierRowDto`.
- **Counts:** the counts of the tiles, for the routes of each supplier. "Vognløb" counts the runs
  that are not cancelled, as the tile. "Gennemførte ture pr. vognløb" divides the completed trips by
  the runs with a citizen in the car, so that a run with no citizen does not make the value lower.
  The note under the table tells this.
- **Leaves out:** the supplier filter does not apply. The table shows all suppliers, in the Danish
  order with "Ukendt" last, and highlights the row of the selected supplier.
- **No value:** a period with no trips shows "Ingen data i perioden." If no cancelled trip of a
  supplier has a notice, "For sent aflyst" and "For sent aflyst %" show "–". With no runs with a
  citizen, "Gennemførte ture pr. vognløb" shows "–".
- **Tone:** no tone.
