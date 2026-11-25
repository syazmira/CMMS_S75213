# Testing and verification

## Environment

| Item | Value |
|---|---|
| Date of recorded run | 2026-11-26 |
| Application timezone | `Asia/Kuala_Lumpur` |
| PHP | 8.4.23 |
| Laravel | 13.x |
| PHPUnit | 12 |
| Automated database (current run) | in-memory SQLite via `phpunit.xml` |
| Release database | PostgreSQL 18, database `cmms_test` |
| Docker | Not installed on the author's host at recording time |

The rules are tested at the service and HTTP layers. The automated suite currently runs
on SQLite for speed, which means PostgreSQL-only check constraints and the partial
index behaviour are **not** exercised by that run. This is a known gap and the release
gate is to re-run the same suite against `cmms_test` before submission; see "Pending
verification" below.

## How to run

```bash
php artisan test --compact
php artisan test --compact tests/Feature/DueCalculationTest.php
php artisan test --compact --filter=boundaries
vendor/bin/pint --dirty --format agent
```

### Running the suite against PostgreSQL

The default `phpunit.xml` stays on in-memory SQLite so a quick local run does not need a
database container. PostgreSQL evidence uses the separate configuration
`phpunit.pgsql.xml`, which targets `cmms_test` and takes the password from the app
container's environment:

```bash
docker compose exec app php artisan test --configuration=phpunit.pgsql.xml --compact
```

Run it inside the Compose app container so the `db` hostname resolves. `RefreshDatabase`
recreates the schema in `cmms_test`; it never touches the development `cmms` database.
Do not point this configuration at the development database.

## Summary of the recorded run

- 46 tests, 46 passed, 196 assertions.
- Evidence: `docs/evidence/phpunit-2026-11-26.txt`.
- HTTP page and CSV smoke test: `docs/evidence/http-smoke-2026-11-26.txt`.

## TC01–TC20

The manual's twenty cases are a planning menu; every case below maps to a requirement
and to either an automated test or an explicitly documented manual check.

| TC | Scenario | Expected | Observed | Result | Evidence |
|---|---|---|---|---|---|
| TC01 | Calendar baseline 1 Nov 2026, 30-day interval, observed 30 Nov | Not due; due date 1 Dec | 30 Nov → `not_due`; due date 1 Dec | Pass | `DueCalculationTest::test_calendar_plan_boundaries...` |
| TC02 | Same plan observed 1 Dec | Due at equality | 1 Dec → `due` | Pass | same test |
| TC03 | Same plan observed 2 Dec | Overdue by one day | 2 Dec → `overdue` | Pass | same test |
| TC04 | Hours baseline 1200, interval 250; compare 1449/1450/1451 | Not due / due / overdue | 1449 → `not_due`; 1450 → `due`; 1451 → `overdue` | Pass | `DueCalculationTest::test_running_hour_plan_boundaries...` |
| TC05 | Dual plan: date reached, hours below | Due through date | `due`, trigger label `Calendar` | Pass | `DueCalculationTest::test_dual_plan_is_due_when_either_trigger...` |
| TC06 | Dual plan: hours reached, date before | Due through hours | `due`, trigger label `Running hours` | Pass | same test |
| TC07 | Cumulative reading lower than previous | Reject; no silent decrease | Technician request rejected; explained Chief correction accepted | Pass | `StockAndMeterTest::test_running_hour_decrease_is_rejected...`, `...explained_decrease...` |
| TC08 | Activate dual plan with a baseline missing | Reject with field error; no zero substitution | `last_completed_hours` error; plan stays inactive and null | Pass | `DueCalculationTest::test_dual_plan_activation_is_rejected...` |
| TC09 | Two creation requests for the same plan | Exactly one active order; other handled clearly | Service returns domain error; direct duplicate insert raises a `QueryException` | Pass (SQLite) | `WorkOrderWorkflowTest::test_second_active_order...`, `...database_rejects...` |
| TC10 | Dual 30-day/250-hour plan completed 5 Nov at 1500, approved 7 Nov | Baseline becomes 5 Nov / 1500; next thresholds 5 Dec / 1750; repeat close has no second effect | Baselines updated exactly; calculator returns 2026-12-05 and 1750.00; repeated close errors | Pass | `WorkOrderWorkflowTest::test_dual_plan_closure_advances...`, `...repeated_closure...` |
| TC11 | Viewer sends an update directly | Denied; record unchanged | 403; stock and history unchanged | Pass | `AuthorizationTest::test_viewer_cannot_perform_any_write_action` |
| TC12 | Technician closes a submitted order | Denied; state and baseline unchanged | 403 | Pass | `WorkOrderWorkflowTest::test_viewer_and_unassigned_technician...` |
| TC13 | Chief returns without, then with a reason | Missing reason rejected; valid return preserves reason/history | Field error, then `in_progress` with reason and preserved submission | Pass | `WorkOrderWorkflowTest::test_return_requires_a_reason...` |
| TC14 | Direct Open → Closed | Reject; no baseline change | Validation error; state remains `open`; baseline unchanged | Pass | `WorkOrderWorkflowTest::test_direct_open_to_closed_transition...` |
| TC15 | Submit without required completion details | Reject; previous state preserved | Evidence error; state remains `in_progress`; no submission | Pass | `WorkOrderWorkflowTest::test_submission_without_evidence...` |
| TC16 | Issue 3 units when 2 in stock | Reject; balances and movements consistent | `spare` error; quantity 2.00; no movement | Pass | `StockAndMeterTest::test_insufficient_stock_is_rejected...` |
| TC17 | Save a record, restart services, reload | Record persists with correct values | Not yet run against PostgreSQL/Docker; SQLite file persistence observed indirectly | Pending | — |
| TC18 | Restore a backup into a separate database | Counts and key values agree | Scripts prepared; not yet executed | Pending | — |
| TC19 | Follow README in a clean environment | Build, migrate, seed, login and workflow succeed | Local migrate/seed/login and HTTP smoke pass; clean Docker build pending | Partial | `docs/evidence/http-smoke-2026-11-26.txt` |
| TC20 | Final student hostname from a second device | HTTPS release, login and role behaviour correct | Deferred until lecturer confirms hostname/hosting | Pending | — |

## Additional automated coverage

| Area | Test |
|---|---|
| Equality boundaries and overdue | `DueCalculationTest` |
| Missing reading on a dual plan keeps calendar status | `DueCalculationTest` |
| Missing calendar baseline reports `incomplete` | `DueCalculationTest::test_missing_calendar_baseline...` |
| Running-hours-only closure advances only hours | `WorkOrderWorkflowTest::test_running_hour_plan_closure...` |
| Receipt, correction and correction validation | `StockAndMeterTest` |
| Viewer cannot issue spares | `StockAndMeterTest::test_viewer_cannot_issue_spares` |
| Dashboard counts a dual plan once | `DueCalculationTest::test_dual_plan_is_counted_once...` |
| Full lifecycle and history count | `WorkOrderWorkflowTest::test_full_lifecycle...` |
| Submission does not move the baseline | `WorkOrderWorkflowTest::test_dual_plan_closure...` (asserts before close) |
| Duplicate active order at DB and service level | `WorkOrderWorkflowTest` |
| Login, logout, rate limit | `AuthenticationTest` |
| Idempotent stock issue | `StockAndMeterTest` |
| CSV content and audit permission | `ReportingTest` |
| Inactive plan cannot receive work | `AuthorizationTest` |

## Dashboard reconciliation

After a fresh seed, verified through `DashboardMetrics`:

- Plans: 1 due, 4 overdue, 1 incomplete, 2 not due (8 total). Due excludes overdue;
  each plan appears in exactly one bucket.
- Work orders: 2 open, 1 in progress, 1 submitted, 2 closed.
- The dual plan with both triggers reached is counted once.

The dashboard view displayed the overdue plan and omitted a future-dated plan in
`ReportingTest::test_dashboard_reconciles...`.

## Visual and browser verification

HTTP status checks for every role-facing page and every CSV export are recorded in
`docs/evidence/http-smoke-2026-11-26.txt`.

Playwright browser verification is **not yet executed**. The MCP server starts but the
host is missing Chromium system libraries; installing them requires interactive sudo
(`npx playwright install-deps chrome-for-testing`). Once available, the planned checks
are: login as each role; Chief creates and assigns; Technician starts and submits;
Chief returns with a reason; Technician resubmits; Chief closes; dashboard and baseline
update; Viewer direct writes denied; mobile layout and validation feedback.

## Pending verification before submission

1. Install Docker + Compose and run `docker compose up -d --build`, `migrate --seed`.
2. Run the full suite against PostgreSQL `cmms_test` and record the output.
3. Execute TC17 (restart persistence) and TC18 (backup/restore) and record counts.
4. Run TC19 from a clean checkout using only the README.
5. Install Chromium dependencies and perform the Playwright walkthrough; capture
   screenshots under `docs/evidence/`.
6. After the lecturer confirms hosting, run TC20 from a second device.
