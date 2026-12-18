# Testing and verification

## Environment

| Item | Value |
|---|---|
| Date of last fully recorded environment run | 2026-12-19 (final post-hardening PostgreSQL run) |
| Application timezone | `Asia/Kuala_Lumpur` |
| PHP | 8.4.23 |
| Laravel | 13.x |
| PHPUnit | 12.5.45 |
| Automated database (release evidence) | PostgreSQL 18.7, database `cmms_test` |
| Quick-run database | in-memory SQLite via `phpunit.xml` |
| Docker | 29.1.3 |
| Docker Compose | 2.40.3 |
| Container host | WSL2 Ubuntu 26.04.1 |

The rules are tested at the service and HTTP layers. The release evidence is a full run
against PostgreSQL `cmms_test` inside the Compose stack, so the PostgreSQL CHECK
constraints and the partial unique index are exercised by the suite. The SQLite
configuration remains available for a quick run without a database container.

## How to run

```bash
# Quick run without a database container (SQLite in memory)
php artisan test --compact

# Release evidence: same suite against PostgreSQL cmms_test inside the stack
docker compose --profile test run --rm test

# Focused runs
php artisan test --compact tests/Feature/DueCalculationTest.php
vendor/bin/pint --dirty --format agent
```

### PostgreSQL test configuration

The default `phpunit.xml` stays on in-memory SQLite so a quick local run does not need a
database container. `phpunit.pgsql.xml` targets `cmms_test`. It can be run in two ways:

```bash
# Preferred: the test image has the dev dependencies and joins the Compose network
docker compose --profile test run --rm test

# Alternative on the host, using the published localhost:5432 port
php artisan test --configuration=phpunit.pgsql.xml --compact
```

The production `app` image is built with `--no-dev`, so it does not contain PHPUnit; the
separate `test` image target adds the dev dependencies. `RefreshDatabase` recreates the
schema in `cmms_test`; it never touches the development `cmms` database. Do not point
this configuration at the development database.

## Summary of the recorded run

- **Final post-hardening PostgreSQL suite — 2026-12-19:** PHPUnit 12.5.45 with
  `phpunit.pgsql.xml` against PostgreSQL `cmms_test`: 131 tests passed, 996
  assertions, 0 failures, 0 errors, 35.940 seconds.
- Historical PostgreSQL runs remain historical: the 2026-12-03 run was 80 tests,
  80 passed, 442 assertions against PostgreSQL 18.7 / `cmms_test`
  (48 tests / 202 assertions before the lecturer-approved role expansions and the
  Help section: Stage 1 Storekeeper added 8 tests, Stage 2 Maintenance Supervisor
  added 14, the in-app Help page added 10; see
  `docs/evidence/stage1-storekeeper-2026-12-02.txt`,
  `docs/evidence/stage2-supervisor-2026-12-03.txt` and
  `docs/evidence/help-section-2026-12-03.txt`). Earlier counts are not the
  current suite total.
- Release-hardening automated coverage for BUG-01–BUG-06 and H2 is listed under
  **Additional automated coverage** below.
- Container evidence: `docs/evidence/phpunit-postgresql-docker-2026-11-26.txt`.
- JUnit XML: `docs/evidence/phpunit-postgresql-2026-11-26.xml`.
- SQLite quick-run evidence: `docs/evidence/phpunit-2026-11-26.txt`.
- Docker/PostgreSQL schema evidence: `docs/evidence/postgresql-schema-2026-11-26.txt`.
- HTTP page and CSV smoke test through Nginx: `docs/evidence/http-smoke-docker-postgresql-2026-11-26.txt`.
- Phase A demo-password hardening and secret scan: `docs/evidence/phase-a-security-2026-11-26.txt`.
- Phase B Playwright role, lifecycle and responsive run:
  `docs/evidence/phase-b-browser-2026-11-26.txt`.
- TC19 literal clean-checkout build, seed, login and full workflow:
  `docs/evidence/tc19-clean-checkout-2026-12-02.txt`.
- TC18 restored-database login and permitted/denied actions:
  `docs/evidence/tc18-restored-workflow-2026-12-02.txt`.
- Phase E pre-push secret review, history purge, password rotation and release
  push: `docs/evidence/phase-e-release-2026-12-02.txt`.
- Stage 1 Storekeeper implementation, migration verification, test runs and
  isolated Playwright walkthrough: `docs/evidence/stage1-storekeeper-2026-12-02.txt`
  (with screenshots `docs/evidence/stage1-storekeeper-*.png`).
- Stage 2 Maintenance Supervisor implementation, migration verification, test runs
  and isolated Playwright walkthrough: `docs/evidence/stage2-supervisor-2026-12-03.txt`
  (with screenshots `docs/evidence/stage2-*.png`).
- In-app Help & User Guide implementation, test runs and isolated Playwright
  walkthrough (all five roles, desktop + mobile, search): 
  `docs/evidence/help-section-2026-12-03.txt`
  (with screenshots `docs/evidence/help-*.png`).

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
| TC09 | Two creation requests for the same plan | Exactly one active order; other handled clearly | Service returns domain error; direct duplicate insert raises a `QueryException` | Pass (PostgreSQL) | `WorkOrderWorkflowTest::test_second_active_order...`, `...database_rejects...` |
| TC10 | Dual 30-day/250-hour plan completed 5 Nov at 1500, approved 7 Nov | Baseline becomes 5 Nov / 1500; next thresholds 5 Dec / 1750; repeat close has no second effect | Baselines updated exactly; calculator returns 2026-12-05 and 1750.00; repeated close errors | Pass | `WorkOrderWorkflowTest::test_dual_plan_closure_advances...`, `...repeated_closure...` |
| TC11 | Viewer sends an update directly | Denied; record unchanged | 403; stock and history unchanged | Pass | `AuthorizationTest::test_viewer_cannot_perform_any_write_action` |
| TC12 | Technician closes a submitted order | Denied; state and baseline unchanged | 403 | Pass | `WorkOrderWorkflowTest::test_viewer_and_unassigned_technician...` |
| TC13 | Chief returns without, then with a reason | Missing reason rejected; valid return preserves reason/history | Field error, then `in_progress` with reason and preserved submission | Pass | `WorkOrderWorkflowTest::test_return_requires_a_reason...` |
| TC14 | Direct Open → Closed | Reject; no baseline change | Validation error; state remains `open`; baseline unchanged | Pass | `WorkOrderWorkflowTest::test_direct_open_to_closed_transition...` |
| TC15 | Submit without required completion details | Reject; previous state preserved | Evidence error; state remains `in_progress`; no submission | Pass | `WorkOrderWorkflowTest::test_submission_without_evidence...` |
| TC16 | Issue 3 units when 2 in stock | Reject; balances and movements consistent | `spare` error; quantity 2.00; no movement | Pass | `StockAndMeterTest::test_insufficient_stock_is_rejected...` |
| TC17 | Save a record, restart services, reload | Record persists with correct values | Stock receipt recorded, services restarted, quantity/movement/audit read back unchanged | Pass | `docs/evidence/restart-persistence-2026-11-26.txt` |
| TC18 | Restore a backup into a separate database | Counts and key values agree, and the restored data is usable | Custom dump restored into `cmms_restore_check` with matching counts, constraints and index; a temporary app instance then logged in as Chief, recorded a stock receipt (SP-001 13.00 → 15.00, movement and audit written) and Viewer writes were refused with 403; scratch database dropped afterwards | Pass | `docs/evidence/backup-restore-2026-11-26.txt`, `docs/evidence/tc18-restored-workflow-2026-12-02.txt` |
| TC19 | Follow README in a clean environment | Build, migrate, seed, login and workflow succeed | Literal clean checkout exported with `git archive` (no vendor, node_modules or .env); images built, migrated and seeded on PostgreSQL; Chief login, work-order create → start → submit → close completed, baseline advanced 300.00 → 850.00 h, and all pages plus five CSV exports returned 200 | Pass | `docs/evidence/tc19-clean-checkout-2026-12-02.txt` |
| TC21 | Storekeeper walkthrough in a browser | Permitted stock actions succeed; denied actions return 403; meter-reading form hidden | Login as `storekeeper@cmms.test` on an isolated database: receipt of 5 units recorded (SP-001 12.00 → 17.00, movement + audit event written by user 4), `/audit` and `/plans/create` returned 403, meter-reading "Record a reading" form absent while still visible for Chief and Technician, Technician/Viewer stock denials unchanged, 0 console errors | Pass | `docs/evidence/stage1-storekeeper-2026-12-02.txt`, `docs/evidence/stage1-storekeeper-*.png` |
| TC22 | Maintenance Supervisor walkthrough in a browser | Assign/return succeed for Supervisor; closure and other writes denied; regressions intact | Login as `supervisor@cmms.test` on an isolated database: WO-1 reassigned to a second active Technician (`work_order.assigned` audit with previous/new assignee), submitted WO-4 returned with a mandatory reason (`work_order.returned` audit, state `in_progress`); `/audit` and `/plans/create` returned 403; issue/close/meter/receipt forms hidden for Supervisor but close visible for Chief and start/issue visible for assigned Technician; 0 console errors | Pass | `docs/evidence/stage2-supervisor-2026-12-03.txt`, `docs/evidence/stage2-*.png` |
| TC23 | In-app Help & User Guide walkthrough in a browser | Help accessible to all five roles with role-aware highlighting; search works; no regressions | On an isolated database: unauthenticated `/help` redirected to `/login`; each of the five roles signed in and saw all nine topics with the correct role badge and highlight counts (Chief 13, Technician 4, Storekeeper 3, Supervisor 2, Viewer 0); Supervisor's close step not highlighted and no sidebar Audit link; search for “403” filtered sections, a no-match query showed the empty message, Escape restored all topics; desktop 1280px and mobile 375px layouts with no horizontal overflow; dashboard/work orders/spares/history/meter readings still rendered; sidebar Help link navigated correctly; 0 console errors | Pass | `docs/evidence/help-section-2026-12-03.txt`, `docs/evidence/help-*.png` |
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
| Demo seeder requires a configured password | `DemoUserSeederTest` |
| Demo seeder hashes the configured password | `DemoUserSeederTest` |
| Dashboard counts a dual plan once | `DueCalculationTest::test_dual_plan_is_counted_once...` |
| Full lifecycle and history count | `WorkOrderWorkflowTest::test_full_lifecycle...` |
| Submission does not move the baseline | `WorkOrderWorkflowTest::test_dual_plan_closure...` (asserts before close) |
| Duplicate active order at DB and service level | `WorkOrderWorkflowTest` |
| Login, logout, rate limit | `AuthenticationTest` |
| Idempotent stock issue | `StockAndMeterTest` |
| CSV content and audit permission | `ReportingTest` |
| Inactive plan cannot receive work | `AuthorizationTest` |
| Storekeeper can receive stock and the audit event names the Storekeeper | `StorekeeperAuthorizationTest` |
| Storekeeper correction requires a reason | `StorekeeperAuthorizationTest` |
| Storekeeper issues against an active order they do not own | `StorekeeperAuthorizationTest` |
| Storekeeper denied the whole work-order lifecycle (403, state unchanged) | `StorekeeperAuthorizationTest` |
| Storekeeper denied plans, assets and meter readings (403) | `StorekeeperAuthorizationTest` |
| Storekeeper denied the audit trail and audit CSV | `StorekeeperAuthorizationTest` |
| Technician and Viewer stock denials unchanged after Stage 1 | `StorekeeperAuthorizationTest` |
| Supervisor assigns an open work order to an active Technician (audit written) | `SupervisorAuthorizationTest` |
| Supervisor reassigns an in-progress work order | `SupervisorAuthorizationTest` |
| Supervisor returns a submitted order; empty reason rejected | `SupervisorAuthorizationTest` |
| Assignment rejected for non-Technicians (viewer, chief, supervisor) | `SupervisorAuthorizationTest` |
| Assignment rejected for an inactive Technician (no write, no audit) | `SupervisorAuthorizationTest` |
| Assignment rejected for an unknown user (validation) | `SupervisorAuthorizationTest` |
| Assignment rejected in `submitted` and `closed` states (403) | `SupervisorAuthorizationTest` |
| Supervisor denied closure (403, service guard also throws, state unchanged) | `SupervisorAuthorizationTest` |
| Supervisor denied create/start/submit, plans, assets, stock, meter readings, audit | `SupervisorAuthorizationTest` |
| Technician, Viewer and Storekeeper denied assign and return (403) | `SupervisorAuthorizationTest` |
| Service layer rejects a Technician actor calling `assign` directly | `SupervisorAuthorizationTest` |
| Chief retains assign, return and close abilities after Stage 2 | `SupervisorAuthorizationTest` |
| Supervisor UI hides issue/return/close/meter forms while showing assign/return | `SupervisorAuthorizationTest` |
| Help page opens for all five roles and shows all nine topics | `HelpPageTest` |
| Unauthenticated `/help` redirects to login; the route is GET-only | `HelpPageTest` |
| Help shows nothing from the Viewer (no hidden topics, no role highlights) | `HelpPageTest` |
| Help role badge matches the signed-in role; highlights only that role's actions | `HelpPageTest` |
| Help page performs no writes and leaks no secrets (app key, DB/demo passwords) | `HelpPageTest` |
| Help link present in navigation for every role | `HelpPageTest` |
| Dashboard recent activity is Chief Engineer only; non-Chief roles see none (BUG-01) | `AuthorizationTest` dashboard activity tests |
| Safe debug default, hardened container config and Vite-only assets with no inline script/style/event handlers (BUG-02) | `InlineJavaScriptTest`; deployment hardening recorded in `docs/deployment.md` |
| Asset creation/update audit events with actor and before/after change summary; no event on denial or validation failure (BUG-03) | `AssetAuditTest` |
| Work-order creation/assignment accepts only active Technicians; inactive and other-role assignees rejected without writes (BUG-04) | `WorkOrderCreationAssignmentTest` |
| Inactive accounts cannot sign in; existing sessions and remember-me cookies are terminated; no business records are written (session invalidated, existing remember token rotated) (BUG-05) | `InactiveAccountTest` |
| Meter readings rejected for assets without a running-hour meter (BUG-06) | `MeterReadingAssetEligibilityTest` |
| Running-hour/dual plans require a metered asset; meter capability cannot be removed while readings or running-hour/dual plans exist; calendar-only assets remain allowed (H2) | `MaintenancePlanMeterEligibilityTest`, `AssetAuditTest` meter-capability cases |
| Meter capability guard rules and exact messages for plan triggers, readings and removal (M1) | `AssetMeterCapabilityTest` |
| Plan and meter-reading writes lock the asset row first in the same transaction and recheck eligibility after locking (M1) | `AssetMeterCapabilityTest`, existing plan/reading feature tests; concurrency relies on asset-first `SELECT ... FOR UPDATE` ordering (no multi-connection concurrency test) |
| Laravel trusts only `X-Forwarded-Proto` and `X-Forwarded-For`; forged Host/Port ignored (M2) | `TrustedProxyHeadersTest` |
| Nginx validates `CF-Connecting-IP` with the `realip` parser, overwrites proto/for, blanks host/port and falls back to `$remote_addr`/`$realip_remote_addr` for missing/malformed/non-Cloudflare headers (M2) | `docker/scripts/test-nginx-forwarded-headers.sh` |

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
`docs/evidence/http-smoke-docker-postgresql-2026-11-26.txt` for the Docker/Nginx stack
(and `docs/evidence/http-smoke-2026-11-26.txt` for the earlier host run).

The repository does not contain an automated Playwright test suite. The browser
evidence listed below consists of manual/interactive browser walkthroughs recorded
with screenshots and console checks (Playwright/Chromium tooling was used for the
2026-11-26 Phase B run); these are separate from the PHPUnit automated tests and
from command-line HTTP/header checks:

- **Phase B — 2026-11-26** (`docs/evidence/phase-b-browser-2026-11-26.txt`):
  Playwright 1.65.1 with Chromium against isolated `cmms_browser` at
  `http://127.0.0.1:8081`. Checked Chief/Technician/Viewer workflow
  (create → start → submit → return → resubmit → close; baseline 300.00 → 812.50 h),
  Viewer 403s, plan validation errors, desktop/tablet/mobile layouts, and console
  output (`phase-b-console-errors.txt`: only three intentional 403 responses).
  A real 390 px dashboard overflow defect was found and fixed with `min-w-0`.
- **Stage 1 Storekeeper — 2026-12-02**
  (`docs/evidence/stage1-storekeeper-2026-12-02.txt` + screenshots): isolated
  browser walkthrough of permitted stock receipt, denied pages/forms, and
  Chief/Technician/Viewer regression checks, with 0 console errors.
- **Stage 2 Maintenance Supervisor — 2026-12-03**
  (`docs/evidence/stage2-supervisor-2026-12-03.txt` + screenshots): isolated
  browser walkthrough of assignment, return, denied closure/audit/plan/meter/spare
  forms, and Chief/Technician/Viewer regression checks, with 0 console errors.
- **Help & User Guide — 2026-12-03**
  (`docs/evidence/help-section-2026-12-03.txt` + screenshots): isolated browser
  walkthrough of all five roles, role highlights, search, desktop/mobile layout,
  navigation and 0 console errors.

Release-hardening fixes (BUG-01–BUG-06, M1 and H2) were verified with automated
PHPUnit feature tests and command-line HTTP/header/config checks; no new Playwright
browser walkthrough or automated Playwright test suite was recorded for those
fixes. The moved inline JavaScript handlers (M3) remain a documented verification
limitation: their markup/Vite integration is covered statically by
`InlineJavaScriptTest`, but the handlers were not exercised in an automated browser
test suite.

## Final verification

Verified on 2026-12-19:

- PHPUnit 12.5.45 with `phpunit.pgsql.xml`: 131 tests passed, 996 assertions,
  0 failures, 0 errors in 35.940 seconds.
- Laravel Pint: passed.
- `git diff --check`: passed with no output.
- `docker compose config --quiet`: passed.
- Docker services: `app` and `web` running; PostgreSQL healthy.
- Local application: HTTP 302 redirect to `/dashboard`.
- Cloudflare Quick Tunnel login page: HTTP/2 200.
- Both XSRF and session cookies included `Secure`.
- Cloudflare `CF-Ray` header present.

These checks are automated PHPUnit, command-line and HTTP/header checks, not an
automated Playwright browser test run.

## Pending verification before submission

1. After the lecturer confirms hosting, run TC20 from a second device.

Docker/PostgreSQL execution, the final PostgreSQL suite, restart persistence,
backup/restore (including a working restored database), the recorded manual browser
walkthroughs and the TC19 clean-checkout reproduction are complete and recorded
above. Final public hostname/HTTPS verification and TC20 remain pending.
