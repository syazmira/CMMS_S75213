# AI workflow evidence

## Method

- Tool: OpenCode coding agent with the configured model **DeepSeek V4.1 Flash Free**
  (`opencode/deepseek-v4.1-flash-free`), Code Mode tools and shell.
- Project context: `AGENTS.md`, Laravel Boost MCP (`database-schema`,
  `database-query`, `search-docs`), the `.agents/skills/` library and the custom
  `cmms-schedule-review` skill.
- Human role: the student set the constraints, approved the development plan, and
  accepted or rejected the changes summarised here.
- Records were started as a running log on 2026-11-26 and updated for the
  lecturer-approved Stage 1/Stage 2/Help work and the 2026-12-18–2026-12-19 release
  hardening and documentation pass. Prompt and output excerpts are representative,
  not full transcripts; secrets and long stack traces are omitted.

## Bounded roles

| Role | Definition | Boundary |
|---|---|---|
| Builder | `.opencode/agents/cmms-builder.md` | Edits only `app/`, `database/`, `resources/`, `routes/`, `tests/`; may run focused tests, Pint, `make:*`, plain `migrate`, and `npm run build`; cannot edit `.env`, deploy, push, or change accounts. |
| Reviewer | `.opencode/agents/cmms-reviewer.md` | Read-only: all edit and shell actions denied; reports findings against the scheduling, lifecycle, permission, stock and test contracts. |

## Custom skill

`.agents/skills/cmms-schedule-review/SKILL.md` (mirrored to `.claude/skills/`) encodes
the scheduling contract: equality is due, dual uses OR, missing data is incomplete,
submission does not move the baseline, closure uses actual values once, and how to
review boundary tests.

## Read-only MCP use

Laravel Boost was used for read-only schema and data inspection and for documentation
lookups. No Boost tool used here writes to the database or the filesystem.

The repository contains no automated Playwright test suite. Browser evidence was
collected through manual/interactive browser walkthroughs against isolated scratch
databases, recorded with screenshots and console checks:
`docs/evidence/phase-b-browser-2026-11-26.txt` (Phase B),
`docs/evidence/stage1-storekeeper-2026-12-02.txt` (Stage 1),
`docs/evidence/stage2-supervisor-2026-12-03.txt` (Stage 2) and
`docs/evidence/help-section-2026-12-03.txt` (Help). Playwright/Chromium was installed
for the Phase B walkthrough after the required system dependencies were installed.
These manual browser checks are distinct from the automated PHPUnit feature tests and
from command-line HTTP/header checks; no new browser walkthrough was recorded for the
release-hardening fixes BUG-01–BUG-06, M1 or H2.

## Decision records

1. [Requirements and scope](ai-decisions/01-requirements-and-scope.md)
2. [Database and concurrency](ai-decisions/02-database-and-concurrency.md)
3. [Scheduling boundary correction](ai-decisions/03-scheduling-boundaries.md)
4. [Server-side permission enforcement](ai-decisions/04-server-side-permissions.md)
5. [Docker and PostgreSQL readiness](ai-decisions/05-docker-postgresql.md)
6. [Testing, recovery and a rejected suggestion](ai-decisions/06-testing-and-recovery.md)
7. [Review-driven hardening](ai-decisions/07-review-driven-hardening.md)
8. [Storekeeper role (Stage 1)](ai-decisions/08-storekeeper-stage1.md)
9. [Maintenance Supervisor role (Stage 2)](ai-decisions/09-supervisor-stage2.md)
10. [In-app Help and User Guide](ai-decisions/10-help-user-guide.md)

## Release-hardening evidence (BUG-01–BUG-06 and H2)

- **BUG-01:** `DashboardController` loads recent audit events only for the Chief
  Engineer, and the dashboard renders the Recent activity card only for that role.
  `AuthorizationTest` verifies Chief visibility and non-Chief absence (including
  Technician, Viewer, Storekeeper and Supervisor).
- **BUG-02:** `.env.example` defaults `APP_DEBUG=false`; container/PHP/Nginx security
  hardening and Vite-managed JavaScript (no inline scripts, styles or event handlers)
  were applied. `InlineJavaScriptTest` checks auth/active pages, plan trigger hooks,
  Help search hooks and work-order spare/confirm hooks. Forwarded-header/trusted-proxy
  checks are recorded in `docs/deployment.md`.
- **BUG-03:** `AssetController` records `asset.created` and `asset.updated` audit
  events in the same transaction, including before/after changed fields, and writes
  nothing on validation failure or denied roles. `AssetAuditTest` covers these cases.
- **BUG-04:** work-order creation and assignment accept only active Technicians.
  `StoreWorkOrderRequest`, `WorkOrderWorkflow::open`, `MaintenancePlanController` and
  the plan view enforce/filter the restriction; `WorkOrderCreationAssignmentTest`
  covers valid active-Technician assignment, unassigned creation, inactive/other-role
  rejections and direct workflow guard failures without writes.
- **BUG-05:** `LoginController` requires `is_active = true`; `EnsureAccountIsActive`
  terminates active sessions and remember tokens when an account becomes inactive.
  `InactiveAccountTest` covers all roles, rate limiting, session/remember-token
  termination, no-business-record denials (session invalidated and existing
  remember token rotated) and active-account regression.
- **BUG-06:** `StoreMeterReadingRequest` restricts readings to assets with a
  running-hour meter, and the form lists only metered assets.
  `MeterReadingAssetEligibilityTest` covers Technician/Chief rejections, valid
  metered readings, form filtering, rejected-submission no-change behaviour and
  unchanged role restrictions.
- **H2:** `MaintenancePlanRequest` rejects running-hour/dual plans on meterless assets,
  and `AssetController` locks the asset and blocks removing `has_running_hour_meter`
  while meter readings or running-hour/dual plans exist; calendar-only plans remain
  allowed. `MaintenancePlanMeterEligibilityTest` and `AssetAuditTest` cover these
  rules. No new Playwright browser walkthrough was recorded for these fixes.

## Final verification (2026-12-19)

- PHPUnit 12.5.45 with `phpunit.pgsql.xml` against PostgreSQL `cmms_test`: 131 tests
  passed, 996 assertions, 0 failures, 0 errors in 35.940 seconds.
- Laravel Pint: passed.
- `git diff --check`: passed with no output.
- `docker compose config --quiet`: passed.
- Docker services: `app` and `web` running; PostgreSQL healthy.
- Local application: HTTP 302 redirect to `/dashboard`.
- Cloudflare Quick Tunnel login page: HTTP/2 200; both XSRF and session cookies
  included `Secure`; Cloudflare `CF-Ray` header present.
- These are automated PHPUnit, command-line and HTTP/header checks; no automated
  Playwright test suite was run.

## Honest limits

- Docker/PostgreSQL behaviour was verified after the student installed Docker; the
  results and remaining risks are recorded in decision 05 and `docs/testing.md`.
- Browser evidence comes from manual/interactive Playwright-driven walkthroughs on
  isolated databases, not from an automated Playwright test suite. Chromium system
  dependencies required interactive installation before the Phase B walkthrough.
  Release-hardening fixes were checked with PHPUnit and command-line HTTP/header/config
  checks, not a new browser walkthrough.
- The final full PostgreSQL run is recorded above; historical counts in
  `docs/testing.md`, including the 80-test / 442-assertion 2026-12-03 run, are
  labelled as historical.
- All generated code was reviewed by the student and exercised by the test suite; the
  assistant is not treated as the authority on marks, scope or deployment.
