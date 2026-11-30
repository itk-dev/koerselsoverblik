# Calculate the late cancellations with a notice limit from the configuration

**Issue:** [#185](https://github.com/itk-dev/koerselsoverblik/issues/185)

See the [rules for plans](README.md#rules).

## Implementation

- `StopRowDto` calculates the notice in seconds from `cancelledAt` and `plannedTime`, as it
  calculates `delaySeconds` from `actualTime` and `plannedTime`. `plannedTime` already has the
  date, also for a time of 24:00 or more. Store it as `StopRow::$cancellationNoticeSeconds`
  (`?int`), and remove `StopRow::$cancelledInTime`. Seconds keep the same unit as the delay.
- `StopRowRepository::countDayTotals()` gets the limit in seconds, as `$onTimeSeconds`. A
  cancelled pickup is in time when `row.cancellationNoticeSeconds > :noticeSeconds`, too late
  when it is less or equal, and unknown when it is `NULL`.
- `RouteDayTotals` stores the limit next to `toleranceMinutes`. Make `OtherToleranceException`
  and `OtherToleranceListener` cover both settings, or add a second pair. Prefer one exception
  that names the setting.
- One migration: add the notice column to `stop_row` and the limit column to
  `route_day_totals`, and drop `cancelled_in_time`. The application is not live, so the
  migration fills nothing. Run `app:driving-data:read-copies` on the local data after the
  deploy.
- `DevDatasetGenerator` writes `cancelled_at` as a field, not as a kept value. It writes
  `aflysningsvarsel` and `RettidigAflysningsvarsel` with the new rule of the report: the
  notice from the date and the planned time of the pickup, and "yes" for more than 60 minutes.
- `ScenarioLoader` reads a time of the cancellation (`cancelled_at`) in place of `in_time`.
  Change the scenarios in `tests/fixtures/driving_data/`.
- The validate command shows the notice of a row in the preview in place of the code.

## Order

1. Deploy this change.
2. Ask the planning office to remove `RettidigAflysningsvarsel` from `selectcols` of the report.
   The report still needs the column internally, for `rutestartet`, `blokstart`, `blokslut` and
   `passengersaftercancel`. A missing kept column is not an error.
3. Remove `RettidigAflysningsvarsel` from `keep_columns` when the report no longer exports it.

## Open points

- Is a cancellation after the planned time "too late", a no-show, or a group of its own? The
  proposal is "too late", as in the report. See "Cancellation notice" and "No-shows" in
  [Open decisions](../architecture.md#open-decisions).
- Must `aflysningsvarsel` stay in the copy? The report now calculates it correctly, except over
  a change of summer time. The proposal is to keep it, so that the two notices can be compared.
