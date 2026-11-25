---
name: cmms-schedule-review
description: Review maintenance scheduling, due-status and work-order baseline logic in the Ship CMMS. Use when changing the due calculator, maintenance plan intervals, meter readings, completion baselines, work-order lifecycle, or their tests. Covers calendar, running-hour and dual triggers, equality/overdue boundaries, missing baselines and readings, closure idempotency, and required focused tests.
---

# CMMS schedule review

Use this skill before changing any scheduling, baseline or lifecycle behaviour. The
business rules below are the contract; a change that looks reasonable but breaks
them is a regression.

## Domain contract

- Timezone is `Asia/Kuala_Lumpur` (`APP_TIMEZONE`). "Today" means the application
  timezone, not UTC.
- A plan has one trigger type: `calendar`, `running_hours`, or `dual`.
- Calendar due date = `last_completed_on` + `interval_days`.
- Running-hours due value = `last_completed_hours` + `interval_hours`.
- A dual plan is due when **either** trigger is reached (logical OR). Never require
  both, and never count a dual plan twice in dashboard totals.
- Equality is due, not "not due". One day or 0.01 hour past the threshold is
  overdue.
- Missing calendar baseline or missing meter reading for a running-hour trigger is
  `incomplete`, not silently zero and not a guessed value. For a dual plan, a
  reached calendar trigger still reports its due/overdue status while flagging the
  hours side as incomplete.
- Submission does **not** move the plan baseline. Only closure applies the actual
  completion date and, when the trigger uses running hours, the actual completed
  hours.
- Repeated closure must not advance the baseline twice or create a second closure
  effect.
- Meter readings are cumulative. A decrease is rejected unless an authorised
  correction path records an explicit reason.

## Review checklist

1. Read `app/Services/MaintenanceDueCalculator.php`,
   `app/Data/MaintenanceDueResult.php`, and `app/Services/WorkOrderWorkflow.php`.
2. Confirm the trigger path handles `calendar`, `running_hours` and `dual`
   explicitly. Check what happens when only one dual baseline exists.
3. Check boundary values exactly:
   - calendar: threshold − 1 day, threshold day, threshold + 1 day;
   - hours: threshold − 0.01, threshold, threshold + 0.01.
4. Check decimal handling. Compare with `bccomp` at scale 2 or use decimal casts;
   do not compare floats with `==`.
5. Confirm closure uses the submission's `completed_on`/`completed_hours`, not
   `now()` and not the planned interval.
6. Confirm the partial unique index on active work orders is still present and
   that the service converts a unique violation into a clear domain error.
7. Confirm authorisation is enforced server-side in policies and middleware, not
   only by hiding buttons.
8. Run the focused tests and read the failure before changing an expectation:

   ```bash
   php artisan test --compact --filter=DueCalculation
   php artisan test --compact --filter=WorkOrderWorkflow
   vendor/bin/pint --dirty --format agent
   ```

9. When a boundary changes, add or update a test in
   `tests/Feature/DueCalculationTest.php` and, for lifecycle effects, in
   `tests/Feature/WorkOrderWorkflowTest.php`. Expected results must be derived
   from the rules above, never adjusted to match a wrong implementation.

## Red flags

- `now()` used as the completion date during closure.
- `last_completed_*` updated on submit or start.
- Dual logic implemented as `&&` or returning early on the first trigger.
- Baseline defaulted to `0` or the current meter reading when missing.
- Due/overdue boundary implemented with `>` for due and `>=` for overdue.
- Tests travelling in time but asserting with `now()` inside the assertion.
- A closure test that only checks the state and not the plan baseline.
