# 03 — Scheduling boundary correction

| Field | Value |
|---|---|
| Date | 2026-11-26 |
| Tool and model | OpenCode, DeepSeek V4.1 Flash Free |
| Skill | `cmms-schedule-review` |
| Task | Implement calendar, running-hour and dual due logic with correct equality, overdue and missing-data behaviour. |

## Prompt excerpt

> Encode the manual's rule: due at equality, overdue one day/hour later. A dual plan is
> due when either trigger is reached. What should happen when the baseline or meter
> reading is missing?

## Useful output excerpt

> Comparison should be: `today < dueDate` not due, `today == dueDate` due,
> `today > dueDate` overdue. For hours the same with scale 2. A missing reading is not a
> zero and not "not due"; return `incomplete` with a reason. For a dual plan, keep the
> reached calendar status and flag the hours side incomplete.

## Student evaluation

The first framing treated a missing reading as "not due", which would hide a broken
meter and could let a plan run indefinitely. That was rejected. The `incomplete` status
was accepted because it is visible on the dashboard and forces a data correction before
the schedule can be trusted. Using a single OR rule for dual plans also prevents the
double-counting mistake in dashboard totals.

A second correction was made during testing: an initial lifecycle fixture used a future
completion date (5 December 2026) while the form rejects dates after today. The fixture
was moved to a valid past date rather than weakening the validation rule.

## Accepted / rejected

- Accepted: equality is due; scale-2 decimal comparison; `incomplete` for missing
  baseline/reading; dual OR with a single plan count; reasons on the result.
- Rejected: treating missing data as zero or as not due; requiring both dual triggers;
  comparing floats with `==`; using `>` for due.

## File or commit reference

- `app/Services/MaintenanceDueCalculator.php`
- `app/Data/MaintenanceDueResult.php`
- `app/Enums/DueStatus.php`
- `tests/Feature/DueCalculationTest.php`
- `.agents/skills/cmms-schedule-review/SKILL.md`

## Verification

`php artisan test --compact tests/Feature/DueCalculationTest.php` passes all boundary,
dual, incomplete and activation tests. The recorded full run is 38 tests, 165 assertions
(`docs/evidence/phpunit-2026-11-26.txt`).
