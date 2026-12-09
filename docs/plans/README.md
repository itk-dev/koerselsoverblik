# Plans

This folder lists the features that the application must get, and holds a plan file for each
feature that has an issue or an issue text.

## Contents

- [Rules](#rules)
- [Add a feature](#add-a-feature)
- [Status values](#status-values)
- [Features](#features)
- [Done](#done)

## Rules

- **The GitHub issue is the task specification** (see [AGENTS.md](../../AGENTS.md)). A plan file
  does not repeat the issue.
- **A plan file holds the text that is not in the issue:**
  - the issue text, until somebody creates the issue
  - the implementation details, the order and the open points
- **A blocked feature can have no plan file**, if nobody can write the issue text before the
  answer. Its row in [Features](#features) has no plan.
- **The status and the needs are in this file only.** A plan file links to its issue, but does
  not show the status.
- **The design of merged work** is in the [README](../../README.md),
  [docs/architecture.md](../architecture.md) and the [ADRs](../adr/README.md). The pull request
  that closes a feature deletes its plan file, and moves its row to [Done](#done). Git keeps the
  old plan.
- **Open questions for the transport office** are in
  [Open decisions](../architecture.md#open-decisions). A plan file links to them.
- **The repository is public.** Do not write personal data, cell values or numbers from the real
  driving data, for example counts, shares, sizes or punctuality. Write `XX` in place of such a
  number. The same rule applies to the GitHub issues and the pull requests. The limits in `.env`
  and public facts, for example the school holidays, are not driving data.
- Write in ASD-STE100 Simplified Technical English, as all other documentation.

## Add a feature

1. Copy [_template.md](_template.md) to `<SHORT_NAME>.md` in this folder.
2. Write the issue text in the plan file.
3. Add a row to [Features](#features) with the status "Draft".
4. Create the issue on GitHub.
5. Add the issue number to the row and to the plan file. Remove the issue text from the plan
   file.
6. Set the status to "Ready", or to "Blocked" if the work needs a feature or an answer first.
7. Set the status to "In progress" when a branch has work for the issue. Add the implementation
   details to the plan file.
8. In the pull request that closes the issue, delete the plan file, and move the row to
   [Done](#done).

## Status values

| Status | Meaning |
| --- | --- |
| Draft | The plan file has the issue text. Nobody has created the issue yet |
| Ready | The issue exists, and the work can start |
| Blocked | The work needs a feature or an answer first. The "Needs" column tells which. The issue can be missing, if the issue text needs the answer first |
| In progress | A branch has work for the issue |

## Features

### Punctuality page

| Feature | Status | Issue | Needs | Plan |
| --- | --- | --- | --- | --- |
| Show the no-shows for each supplier | Blocked | – | The sum of the no-shows of #197 | – |
| Measure the arrival of the citizens at the institutions within 5 and 10 minutes | Ready | [#224](https://github.com/itk-dev/koerselsoverblik/issues/224) | – | [citizen-arrival-punctuality.md](citizen-arrival-punctuality.md) |
| Measure the runs at the institutions | Blocked | [#225](https://github.com/itk-dev/koerselsoverblik/issues/225) | The limits and the targets of #224 | [run-institution-punctuality.md](run-institution-punctuality.md) |

### Activity page

| Feature | Status | Issue | Needs | Plan |
| --- | --- | --- | --- | --- |
| Show the trips with no registration in the supplier table | Ready | [#219](https://github.com/itk-dev/koerselsoverblik/issues/219) | – | [supplier-table-pending-trips.md](supplier-table-pending-trips.md) |
| Show the number of cars on the activity page | Ready | [#220](https://github.com/itk-dev/koerselsoverblik/issues/220) | – | [activity-cars.md](activity-cars.md) |
| Show the hours driven with citizens on the activity page | Ready | [#221](https://github.com/itk-dev/koerselsoverblik/issues/221) | – | [activity-citizen-hours.md](activity-citizen-hours.md) |

### Filters

| Feature | Status | Issue | Needs | Plan |
| --- | --- | --- | --- | --- |
| Select many suppliers in the filter bar | Ready | [#222](https://github.com/itk-dev/koerselsoverblik/issues/222) | – | [supplier-multi-select.md](supplier-multi-select.md) |
| Filter the pages by location | Blocked | [#223](https://github.com/itk-dev/koerselsoverblik/issues/223) | The multi-select of #222 | [location-filter.md](location-filter.md) |
| Filter the pages by magistrate department | Blocked | – | The department of each route in the driving data | – |

### Management page

| Feature | Status | Issue | Needs | Plan |
| --- | --- | --- | --- | --- |
| Show the number of vehicles | Blocked | – | "Number of vehicles" in [Open decisions](../architecture.md#open-decisions) | – |

### Driving data

| Feature | Status | Issue | Needs | Plan |
| --- | --- | --- | --- | --- |
| Serialise the changes of the driving data | Draft | – | – | [driving-data-lock.md](driving-data-lock.md) |
| Add the distances and the durations to the totals of each route and day | Blocked | – | The open decisions "Stops with no registration" and "Passengers and distances of a run" | [daily-stats.md](daily-stats.md) |

### Release

| Feature | Status | Issue | Needs | Plan |
| --- | --- | --- | --- | --- |
| Merge the migrations into one before the first release | Blocked | [#97](https://github.com/itk-dev/koerselsoverblik/issues/97) | All other schema changes before the first release | [merge-migrations.md](merge-migrations.md) |

## Done

The table lists each merged pull request that closes an issue. It does not list the chores and
the documentation changes with no issue. [CHANGELOG.md](../../CHANGELOG.md) has all merged work.

| Feature | Issue | Pull request |
| --- | --- | --- |
| Project skeleton | [#5](https://github.com/itk-dev/koerselsoverblik/issues/5) | [#6](https://github.com/itk-dev/koerselsoverblik/pull/6), [#19](https://github.com/itk-dev/koerselsoverblik/pull/19) |
| Test tooling | [#7](https://github.com/itk-dev/koerselsoverblik/issues/7) | [#8](https://github.com/itk-dev/koerselsoverblik/pull/8) |
| Mutation testing | [#9](https://github.com/itk-dev/koerselsoverblik/issues/9) | [#10](https://github.com/itk-dev/koerselsoverblik/pull/10) |
| Diagram check in CI | [#11](https://github.com/itk-dev/koerselsoverblik/issues/11) | [#12](https://github.com/itk-dev/koerselsoverblik/pull/12) |
| Permission roles and deny by default | [#14](https://github.com/itk-dev/koerselsoverblik/issues/14) | [#15](https://github.com/itk-dev/koerselsoverblik/pull/15) |
| OIDC login and mock service | [#21](https://github.com/itk-dev/koerselsoverblik/issues/21) | [#22](https://github.com/itk-dev/koerselsoverblik/pull/22) |
| Base layout, design system and menu | [#24](https://github.com/itk-dev/koerselsoverblik/issues/24) | [#25](https://github.com/itk-dev/koerselsoverblik/pull/25) |
| Upload a date range, and the "Administration" section | [#26](https://github.com/itk-dev/koerselsoverblik/issues/26) | [#27](https://github.com/itk-dev/koerselsoverblik/pull/27) |
| Mermaid diagrams in the architecture | [#18](https://github.com/itk-dev/koerselsoverblik/issues/18) | [#28](https://github.com/itk-dev/koerselsoverblik/pull/28) |
| Remove the plan and the task list from the repository | [#29](https://github.com/itk-dev/koerselsoverblik/issues/29) | [#30](https://github.com/itk-dev/koerselsoverblik/pull/30) |
| Import mapping | [#31](https://github.com/itk-dev/koerselsoverblik/issues/31) | [#32](https://github.com/itk-dev/koerselsoverblik/pull/32) |
| Fixture extracts and generator | [#33](https://github.com/itk-dev/koerselsoverblik/issues/33) | [#34](https://github.com/itk-dev/koerselsoverblik/pull/34) |
| The project name Kørselsoverblik | [#23](https://github.com/itk-dev/koerselsoverblik/issues/23) | [#35](https://github.com/itk-dev/koerselsoverblik/pull/35) |
| Extract parser | [#36](https://github.com/itk-dev/koerselsoverblik/issues/36) | [#37](https://github.com/itk-dev/koerselsoverblik/pull/37) |
| File limits and XXE | [#38](https://github.com/itk-dev/koerselsoverblik/issues/38) | [#39](https://github.com/itk-dev/koerselsoverblik/pull/39) |
| Validate command | [#40](https://github.com/itk-dev/koerselsoverblik/issues/40) | [#41](https://github.com/itk-dev/koerselsoverblik/pull/41) |
| Infection with 4 threads | [#42](https://github.com/itk-dev/koerselsoverblik/issues/42) | [#43](https://github.com/itk-dev/koerselsoverblik/pull/43) |
| Suppliers, sub-agreements and dated assignments | [#44](https://github.com/itk-dev/koerselsoverblik/issues/44) | [#45](https://github.com/itk-dev/koerselsoverblik/pull/45) |
| All dates and times in one time zone | [#47](https://github.com/itk-dev/koerselsoverblik/issues/47) | [#51](https://github.com/itk-dev/koerselsoverblik/pull/51) |
| One role for the driving data | [#49](https://github.com/itk-dev/koerselsoverblik/issues/49) | [#52](https://github.com/itk-dev/koerselsoverblik/pull/52) |
| Read the planned time from `PlannedDeparture` | [#53](https://github.com/itk-dev/koerselsoverblik/issues/53) | [#54](https://github.com/itk-dev/koerselsoverblik/pull/54) |
| Keep a copy of each imported row | [#55](https://github.com/itk-dev/koerselsoverblik/issues/55) | [#56](https://github.com/itk-dev/koerselsoverblik/pull/56) |
| Replace the stop rows of a date range | [#50](https://github.com/itk-dev/koerselsoverblik/issues/50) | [#62](https://github.com/itk-dev/koerselsoverblik/pull/62) |
| OIDC review follow-up | [#63](https://github.com/itk-dev/koerselsoverblik/issues/63) | [#64](https://github.com/itk-dev/koerselsoverblik/pull/64) |
| Strict types | [#46](https://github.com/itk-dev/koerselsoverblik/issues/46) | [#65](https://github.com/itk-dev/koerselsoverblik/pull/65) |
| Build the route runs, with the first pickup | [#57](https://github.com/itk-dev/koerselsoverblik/issues/57) | [#72](https://github.com/itk-dev/koerselsoverblik/pull/72) |
| Import command | [#58](https://github.com/itk-dev/koerselsoverblik/issues/58) | [#76](https://github.com/itk-dev/koerselsoverblik/pull/76) |
| Calculate the punctuality figures | [#59](https://github.com/itk-dev/koerselsoverblik/issues/59) | [#77](https://github.com/itk-dev/koerselsoverblik/pull/77) |
| The punctuality page | [#60](https://github.com/itk-dev/koerselsoverblik/issues/60) | [#78](https://github.com/itk-dev/koerselsoverblik/pull/78) |
| Upload driving data with a preview | [#79](https://github.com/itk-dev/koerselsoverblik/issues/79) | [#80](https://github.com/itk-dev/koerselsoverblik/pull/80) |
| Give each Infection thread its own test database | [#83](https://github.com/itk-dev/koerselsoverblik/issues/83) | [#84](https://github.com/itk-dev/koerselsoverblik/pull/84) |
| Give each sub-agreement one supplier | [#91](https://github.com/itk-dev/koerselsoverblik/issues/91) | [#93](https://github.com/itk-dev/koerselsoverblik/pull/93) |
| Ignore a sub-agreement in the figures | [#90](https://github.com/itk-dev/koerselsoverblik/issues/90) | [#94](https://github.com/itk-dev/koerselsoverblik/pull/94) |
| Make the development dataset realistic | [#101](https://github.com/itk-dev/koerselsoverblik/issues/101) | [#107](https://github.com/itk-dev/koerselsoverblik/pull/107) |
| Keep the copy of a row in its own entity | [#95](https://github.com/itk-dev/koerselsoverblik/issues/95) | [#124](https://github.com/itk-dev/koerselsoverblik/pull/124) |
| Delete the rows of a range in the repositories, and only their copies | [#126](https://github.com/itk-dev/koerselsoverblik/issues/126) | [#127](https://github.com/itk-dev/koerselsoverblik/pull/127) |
| Show the trips and the citizens on the overview | [#106](https://github.com/itk-dev/koerselsoverblik/issues/106) | [#108](https://github.com/itk-dev/koerselsoverblik/pull/108) |
| Show the punctuality on the overview | [#109](https://github.com/itk-dev/koerselsoverblik/issues/109) | [#111](https://github.com/itk-dev/koerselsoverblik/pull/111) |
| Show the real solo runs on the overview | [#110](https://github.com/itk-dev/koerselsoverblik/issues/110) | [#112](https://github.com/itk-dev/koerselsoverblik/pull/112) |
| Show the suppliers side by side on the overview | [#113](https://github.com/itk-dev/koerselsoverblik/issues/113) | [#114](https://github.com/itk-dev/koerselsoverblik/pull/114) |
| Remove the planning system from the source texts | [#118](https://github.com/itk-dev/koerselsoverblik/issues/118) | [#119](https://github.com/itk-dev/koerselsoverblik/pull/119) |
| Calculate the selected period, the comparison and the 12 months | [#115](https://github.com/itk-dev/koerselsoverblik/issues/115) | [#120](https://github.com/itk-dev/koerselsoverblik/pull/120) |
| Filter the punctuality page and the overview by period and comparison | [#116](https://github.com/itk-dev/koerselsoverblik/issues/116) | [#121](https://github.com/itk-dev/koerselsoverblik/pull/121) |
| Filter the punctuality page and the overview by supplier | [#117](https://github.com/itk-dev/koerselsoverblik/issues/117) | [#123](https://github.com/itk-dev/koerselsoverblik/pull/123) |
| Run the coverage gate only on the release and hotfix branches | [#132](https://github.com/itk-dev/koerselsoverblik/issues/132) | [#133](https://github.com/itk-dev/koerselsoverblik/pull/133) |
| Calculate the 12 months in one query | [#85](https://github.com/itk-dev/koerselsoverblik/issues/85) | [#135](https://github.com/itk-dev/koerselsoverblik/pull/135) |
| Make the overview and the punctuality page fast with more driving data | [#134](https://github.com/itk-dev/koerselsoverblik/issues/134) | [#135](https://github.com/itk-dev/koerselsoverblik/pull/135) |
| Calculate the figures from the totals of each route and day | [#136](https://github.com/itk-dev/koerselsoverblik/issues/136) | [#137](https://github.com/itk-dev/koerselsoverblik/pull/137) |
| Store the citizens of each month | [#138](https://github.com/itk-dev/koerselsoverblik/issues/138) | [#139](https://github.com/itk-dev/koerselsoverblik/pull/139) |
| Decrease the memory use of the test suite, and test the development dataset outside the default run | [#131](https://github.com/itk-dev/koerselsoverblik/issues/131) | [#141](https://github.com/itk-dev/koerselsoverblik/pull/141) |
| Read the location name from the extract | [#75](https://github.com/itk-dev/koerselsoverblik/issues/75) | [#130](https://github.com/itk-dev/koerselsoverblik/pull/130) |
| Show the ten locations with the lowest punctuality | [#87](https://github.com/itk-dev/koerselsoverblik/issues/87) | – |
| Make the late drop-offs clear on the punctuality page | [#86](https://github.com/itk-dev/koerselsoverblik/issues/86) | [#143](https://github.com/itk-dev/koerselsoverblik/pull/143) |
| Rank the worst routes by the number of late runs | [#103](https://github.com/itk-dev/koerselsoverblik/issues/103) | [#144](https://github.com/itk-dev/koerselsoverblik/pull/144) |
| Compare the delays of the months as shares | [#104](https://github.com/itk-dev/koerselsoverblik/issues/104) | [#145](https://github.com/itk-dev/koerselsoverblik/pull/145) |
| Fix the month chooser, the chart labels and the number format | [#105](https://github.com/itk-dev/koerselsoverblik/issues/105) | [#146](https://github.com/itk-dev/koerselsoverblik/pull/146) |
| Show the ignored sub-agreements on the punctuality page | [#99](https://github.com/itk-dev/koerselsoverblik/issues/99) | [#147](https://github.com/itk-dev/koerselsoverblik/pull/147) |
| Show the conclusion on the overview | [#122](https://github.com/itk-dev/koerselsoverblik/issues/122) | [#148](https://github.com/itk-dev/koerselsoverblik/pull/148) |
| Filter the pages by period, comparison and supplier (parent issue) | [#82](https://github.com/itk-dev/koerselsoverblik/issues/82) | – |
| Show the uploaded dates and clear the driving data of a date | [#81](https://github.com/itk-dev/koerselsoverblik/issues/81) | – |
| Upload many extracts with drag and drop | [#153](https://github.com/itk-dev/koerselsoverblik/issues/153) | [#154](https://github.com/itk-dev/koerselsoverblik/pull/154) |
| Show the imported stop rows and rejected rows of a date range | [#96](https://github.com/itk-dev/koerselsoverblik/issues/96) | – |
| Show the driving activity page | [#163](https://github.com/itk-dev/koerselsoverblik/issues/163) | [#164](https://github.com/itk-dev/koerselsoverblik/pull/164) |
| Review follow-up of the driving activity page | [#165](https://github.com/itk-dev/koerselsoverblik/issues/165) | [#166](https://github.com/itk-dev/koerselsoverblik/pull/166) |
| Show the late cancellations on the driving activity page | [#167](https://github.com/itk-dev/koerselsoverblik/issues/167) | [#168](https://github.com/itk-dev/koerselsoverblik/pull/168) |
| Read the stored copies again through a changed mapping | [#61](https://github.com/itk-dev/koerselsoverblik/issues/61) | – |
| Add the cancellation, driver and vehicle columns to the extract | [#177](https://github.com/itk-dev/koerselsoverblik/issues/177) | [#183](https://github.com/itk-dev/koerselsoverblik/pull/183) |
| Keep the vehicle type, driver type and operator columns of the extract | [#181](https://github.com/itk-dev/koerselsoverblik/issues/181) | [#182](https://github.com/itk-dev/koerselsoverblik/pull/182) |
| Calculate the late cancellations with a notice limit from the configuration | [#185](https://github.com/itk-dev/koerselsoverblik/issues/185) | [#191](https://github.com/itk-dev/koerselsoverblik/pull/191) |
| Show who cancels and why on the activity page | [#186](https://github.com/itk-dev/koerselsoverblik/issues/186) | [#192](https://github.com/itk-dev/koerselsoverblik/pull/192) |
| Show the late cancellations of each cancellation cause | [#193](https://github.com/itk-dev/koerselsoverblik/issues/193) | [#194](https://github.com/itk-dev/koerselsoverblik/pull/194) |
| Use the colours of the prototype in the charts and the sparklines | [#195](https://github.com/itk-dev/koerselsoverblik/issues/195) | [#196](https://github.com/itk-dev/koerselsoverblik/pull/196) |
| Show the no-shows on the activity page | [#197](https://github.com/itk-dev/koerselsoverblik/issues/197) | [#198](https://github.com/itk-dev/koerselsoverblik/pull/198) |
| Highlight the selected supplier in the supplier tables, and sort in Danish order | [#200](https://github.com/itk-dev/koerselsoverblik/issues/200) | [#207](https://github.com/itk-dev/koerselsoverblik/pull/207) |
| Show the unknown late cancellations as unknown, and count the trips per run with a citizen | [#201](https://github.com/itk-dev/koerselsoverblik/issues/201) | [#208](https://github.com/itk-dev/koerselsoverblik/pull/208) |
| Mark a month with no data in the chart of the late bands | [#202](https://github.com/itk-dev/koerselsoverblik/issues/202) | [#209](https://github.com/itk-dev/koerselsoverblik/pull/209) |
| Read the warning limit of the punctuality from the configuration | [#203](https://github.com/itk-dev/koerselsoverblik/issues/203) | [#210](https://github.com/itk-dev/koerselsoverblik/pull/210) |
| Leave a measure with no value out of the conclusion, and give the real solo share a tone | [#204](https://github.com/itk-dev/koerselsoverblik/issues/204) | [#211](https://github.com/itk-dev/koerselsoverblik/pull/211) |
| Use one word for the run and one for the route in the user interface | [#205](https://github.com/itk-dev/koerselsoverblik/issues/205) | [#212](https://github.com/itk-dev/koerselsoverblik/pull/212) |
| Explain each figure of the user interface | [#128](https://github.com/itk-dev/koerselsoverblik/issues/128) | [#213](https://github.com/itk-dev/koerselsoverblik/pull/213) |
| Show where and when the cancellations come | [#214](https://github.com/itk-dev/koerselsoverblik/issues/214) | [#215](https://github.com/itk-dev/koerselsoverblik/pull/215) |
| Show the driver changes on the punctuality page | [#216](https://github.com/itk-dev/koerselsoverblik/issues/216) | [#217](https://github.com/itk-dev/koerselsoverblik/pull/217) |
