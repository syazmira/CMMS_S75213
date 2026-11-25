# 07 — Review-driven hardening

| Field | Value |
|---|---|
| Date | 2026-11-26 |
| Tool and model | OpenCode, DeepSeek V4.1 Flash Free; read-only `cmms-reviewer` subagent |
| Task | Review the implementation for real defects and fix only the justified findings without weakening the contract. |

## Prompt excerpt

> Review the scheduling, lifecycle, stock, permission and test code for real defects.
> Report findings by severity with file references; do not edit. Then fix the accepted
> findings and keep every existing test meaningful.

## Review outcome

The reviewer found no defect in the core boundaries, lifecycle or permission matrix, and
reported these actionable issues:

1. A missing calendar baseline was silently treated as "not due" instead of
   `incomplete`. This also left a dual plan's calendar side unflagged when the hours
   side was reached.
2. A stock idempotency key was looked up globally without checking that it belonged to
   the same spare item, work order and quantity, and a concurrent duplicate surfaced a
   raw `QueryException`.
3. A stock correction audit recorded `quantity_before` from the caller's stale model
   rather than the locked row.
4. The running-hour boundary test used whole units, not the ±0.01 values the decimal
   comparison is built for.
5. Coverage gaps: no success-path receipt/correction assertions, no viewer spare-issue
   denial, and no running-hours-only closure test.
6. A MySQL-only `->after('password')` column modifier was harmless but not portable.

## Fixes accepted

- Added `calendarIncomplete` to `MaintenanceDueResult`; a missing calendar baseline now
  yields `Incomplete` and a reason, while a reached hours trigger still takes precedence
  on a dual plan.
- Scoped idempotency to spare item, work order and delta; a mismatched key raises a clear
  domain error; a unique violation is caught, re-read and returned as the same movement.
- Correction captures `quantity_before` from the locked row.
- Added 1449.99 / 1450.00 / 1450.01 hour assertions.
- Added four stock tests and one running-hours closure test; viewer issue denial was
  added to the stock suite.
- Removed the non-portable column modifier.

## Rejected or deferred

- Rejected changing the due rules or lifecycle to satisfy the review; no finding required
  a behavioural reversal.
- Deferred, not dismissed: the suite still runs on SQLite. The reviewer correctly rated
  this MEDIUM-HIGH, but PostgreSQL verification needs Docker, which requires interactive
  sudo on this host. The gap remains explicit in `docs/testing.md`; it is not presented
  as passing PostgreSQL evidence.

## Verification

`php artisan test --compact`: **48 tests, 48 passed, 202 assertions**.
Pint passes with `vendor/bin/pint --dirty --format agent`. Full output:
`docs/evidence/phpunit-2026-11-26.txt`.

## Files

- `app/Data/MaintenanceDueResult.php`
- `app/Services/MaintenanceDueCalculator.php`
- `app/Services/StockService.php`
- `tests/Feature/DueCalculationTest.php`
- `tests/Feature/StockAndMeterTest.php`
- `tests/Feature/WorkOrderWorkflowTest.php`
- `database/migrations/2026_11_25_155602_add_role_to_users_table.php`
